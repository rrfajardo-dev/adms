<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\JobPositionDocumentsRequest;
use App\Http\Requests\Hr\JobPositionRequest;
use App\Models\DocumentType;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\Station;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobPositionController extends Controller
{
    /** Allowed publication-state changes: current state => states it may move to. */
    private const TRANSITIONS = [
        JobPosition::DRAFT     => [JobPosition::PUBLISHED, JobPosition::ARCHIVED],
        JobPosition::PUBLISHED => [JobPosition::CLOSED, JobPosition::ARCHIVED],
        JobPosition::CLOSED    => [JobPosition::PUBLISHED, JobPosition::ARCHIVED],
        JobPosition::ARCHIVED  => [JobPosition::DRAFT],
    ];

    public function index(Request $request): View
    {
        $state = $request->query('state');
        $search = trim((string) $request->query('q'));

        $positions = JobPosition::query()
            ->with(['station', 'office'])
            ->withCount([
                'applications',
                'applications as submitted_applications_count' => fn ($q) => $q->whereNotNull('submitted_at'),
            ])
            ->when(in_array($state, JobPosition::STATES, true), fn ($q) => $q->where('state', $state))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('item_number', 'like', "%{$search}%")
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('office', fn ($office) => $office->where('name', 'like', "%{$search}%"))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('hr.positions.index', [
            'positions'   => $positions,
            'state'       => $state,
            'search'      => $search,
            'states'      => JobPosition::STATES,
            'transitions' => self::TRANSITIONS,
        ]);
    }

    public function create(): View
    {
        $documentIds = DocumentType::active()->ordered()->pluck('id');

        return view('hr.positions.form', $this->formData(new JobPosition()) + [
            'selected'    => $documentIds->mapWithKeys(fn ($id) => [$id => true])->all(),
            'requiredIds' => $documentIds->all(),
        ]);
    }

    public function store(JobPositionRequest $request): RedirectResponse
    {
        $position = DB::transaction(function () use ($request) {
            $position = JobPosition::create($request->safe()->only([
                'title', 'item_number', 'station_id', 'office_id', 'salary_grade', 'salary',
                'training', 'experience', 'eligibility', 'competency',
                'description', 'qualifications', 'closing_date',
            ]) + [
                'created_by' => $request->user()->id,
            ]);
            $position->documentTypes()->sync($request->selectedDocuments());

            return $position;
        });

        app(AuditLogger::class)->record(
            'job_position.created',
            "Created job position {$position->title}",
            ['title' => $position->title, 'item_number' => $position->item_number],
            $position,
        );
        $this->auditDocumentChecklist($position, []);

        return redirect()->route('hr.positions.show', $position)
            ->with('success', 'The job position was created as a draft. Publish it when it is ready for applicants.');
    }

    public function show(JobPosition $jobPosition): View
    {
        $jobPosition->load(['documentTypes', 'creator', 'station', 'office'])->loadCount([
            'applications',
            'applications as submitted_applications_count' => fn ($q) => $q->whereNotNull('submitted_at'),
        ]);

        return view('hr.positions.show', [
            'position'      => $jobPosition,
            'transitions'   => self::TRANSITIONS[$jobPosition->state] ?? [],
            'documentTypes' => DocumentType::active()->ordered()->get(),
            'selected'      => $jobPosition->documentTypes->mapWithKeys(fn ($type) => [$type->id => true])->all(),
            'requiredIds'   => $jobPosition->documentTypes->filter(fn ($type) => $type->pivot->is_required)->pluck('id')->all(),
        ]);
    }

    public function edit(JobPosition $jobPosition): View
    {
        $jobPosition->load('documentTypes');

        return view('hr.positions.form', $this->formData($jobPosition) + [
            'selected'    => $jobPosition->documentTypes->mapWithKeys(fn ($type) => [$type->id => true])->all(),
            'requiredIds' => $jobPosition->documentTypes->filter(fn ($type) => $type->pivot->is_required)->pluck('id')->all(),
        ]);
    }

    public function update(JobPositionRequest $request, JobPosition $jobPosition): RedirectResponse
    {
        $previousDocuments = $this->documentChecklist($jobPosition);

        DB::transaction(function () use ($request, $jobPosition) {
            $jobPosition->update($request->safe()->only([
                'title', 'item_number', 'station_id', 'office_id', 'salary_grade', 'salary',
                'training', 'experience', 'eligibility', 'competency',
                'description', 'qualifications', 'closing_date',
            ]));
            $jobPosition->documentTypes()->sync($request->selectedDocuments());
        });

        app(AuditLogger::class)->record(
            'job_position.updated',
            "Updated job position {$jobPosition->title}",
            ['title' => $jobPosition->title, 'item_number' => $jobPosition->item_number],
            $jobPosition,
        );
        $this->auditDocumentChecklist($jobPosition->fresh('documentTypes'), $previousDocuments);

        return redirect()->route('hr.positions.show', $jobPosition)->with('success', 'The job position was updated.');
    }

    /** Change which documents applicants must submit, including after the position was created. */
    public function updateDocuments(JobPositionDocumentsRequest $request, JobPosition $jobPosition): RedirectResponse
    {
        $previousDocuments = $this->documentChecklist($jobPosition);
        $jobPosition->documentTypes()->sync($request->selectedDocuments());
        $this->auditDocumentChecklist($jobPosition->fresh('documentTypes'), $previousDocuments);

        return redirect()->route('hr.positions.show', $jobPosition)
            ->with('success', 'The required documents were updated.');
    }

    /** Publish, close, archive, reopen or restore a position. */
    public function transition(Request $request, JobPosition $jobPosition): RedirectResponse
    {
        $validated = $request->validate(['state' => ['required', Rule::in(JobPosition::STATES)]]);
        $target = $validated['state'];

        if (! in_array($target, self::TRANSITIONS[$jobPosition->state] ?? [], true)) {
            return back()->with('error', "A {$jobPosition->state} position cannot be changed to {$target}.");
        }

        if ($target === JobPosition::PUBLISHED) {
            if ($jobPosition->closing_date && $jobPosition->closing_date->endOfDay()->isPast()) {
                return back()->with('error', 'The closing date has already passed. Edit the position and set a new closing date before publishing.');
            }
            if ($jobPosition->documentTypes()->doesntExist()) {
                return back()->with('error', 'Select at least one required document before publishing.');
            }
        }

        $previousState = $jobPosition->state;

        $jobPosition->forceFill([
            'state'        => $target,
            'published_at' => $target === JobPosition::PUBLISHED ? ($jobPosition->published_at ?? now()) : $jobPosition->published_at,
            'closed_at'    => in_array($target, [JobPosition::CLOSED, JobPosition::ARCHIVED], true) ? now() : null,
        ])->save();

        $event = $target === JobPosition::PUBLISHED ? 'job_position.published' : 'job_position.unpublished';
        app(AuditLogger::class)->record(
            $event,
            "Changed job position {$jobPosition->title} from {$previousState} to {$target}",
            ['title' => $jobPosition->title, 'old_state' => $previousState, 'new_state' => $target],
            $jobPosition,
        );

        $message = match ($target) {
            JobPosition::PUBLISHED => 'The position is now published and open to applicants.',
            JobPosition::CLOSED    => 'The position is closed. Applicants can no longer apply or change documents.',
            JobPosition::ARCHIVED  => 'The position was archived.',
            default                => 'The position was moved back to draft.',
        };

        return back()->with('success', $message);
    }

    /** Shared create/edit form data. Dropdowns come from the stations and offices tables. */
    private function formData(JobPosition $position): array
    {
        $stations = Station::query()->orderBy('name')->get(['id', 'name']);
        $offices = Office::query()
            ->where(function ($query) use ($position) {
                $query->where('is_active', true);
                if ($position->office_id) {
                    $query->orWhere('id', $position->office_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($position->office_id && $offices->doesntContain('id', $position->office_id)) {
            $current = Office::withTrashed()->find($position->office_id);
            if ($current) {
                $offices->push($current);
                $offices = $offices->sortBy('name')->values();
            }
        }

        return [
            'position'      => $position,
            'documentTypes' => DocumentType::active()->ordered()->get(),
            'stations'      => $stations,
            'offices'       => $offices,
        ];
    }

    /** @return array<int, array{name: string, required: bool}> */
    private function documentChecklist(JobPosition $position): array
    {
        $position->loadMissing('documentTypes');

        return $position->documentTypes
            ->mapWithKeys(fn ($type) => [$type->id => [
                'name'     => $type->name,
                'required' => (bool) $type->pivot->is_required,
            ]])
            ->all();
    }

    /** @param  array<int, array{name: string, required: bool}>  $previous */
    private function auditDocumentChecklist(JobPosition $position, array $previous): void
    {
        $current = $this->documentChecklist($position);

        if ($current === $previous) {
            return;
        }

        app(AuditLogger::class)->record(
            'job_position.documents_changed',
            "Changed required documents for {$position->title}",
            [
                'title'    => $position->title,
                'previous' => array_values($previous),
                'current'  => array_values($current),
            ],
            $position,
        );
    }
}
