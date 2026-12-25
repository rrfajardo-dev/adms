<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\JobApplication;
use App\Models\JobPosition;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobPositionController extends Controller
{
    public function index(Request $request): View
    {
        $applicant = $request->user('applicant');
        $search = trim((string) $request->query('q'));

        $positions = JobPosition::open()
            ->with(['station', 'office'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('item_number', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('office', fn ($office) => $office->where('name', 'like', "%{$search}%"))))
            ->orderByRaw('closing_date is null')
            ->orderBy('closing_date')
            ->orderBy('title')
            ->paginate(9)
            ->withQueryString();

        return view('applicant.jobs.index', [
            'positions'           => $positions,
            'search'              => $search,
            'appliedIds'          => $applicant->applications()->pluck('id', 'job_position_id'),
            'currentApplication'  => $this->currentApplication($applicant),
        ]);
    }

    public function show(Request $request, int $position): View
    {
        // Only open positions are visible to applicants; anything else is a 404.
        $position = JobPosition::open()->with(['documentTypes', 'station', 'office'])->findOrFail($position);

        $applicant = $request->user('applicant');

        return view('applicant.jobs.show', [
            'position'            => $position,
            'application'         => $applicant->applications()->where('job_position_id', $position->id)->first(),
            'currentApplication'  => $this->currentApplication($applicant),
        ]);
    }

    /** An applicant may hold only one application. A different position requires removing the current one first. */
    public function apply(Request $request, int $position): RedirectResponse
    {
        $position = JobPosition::open()->findOrFail($position);
        $applicant = $request->user('applicant');
        $existing = $this->currentApplication($applicant);

        if ($existing) {
            return $this->redirectToExistingApplication($existing, $position);
        }

        try {
            $application = JobApplication::create([
                'applicant_id'    => $applicant->id,
                'job_position_id' => $position->id,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->currentApplication($applicant);

            if ($existing) {
                return $this->redirectToExistingApplication($existing, $position);
            }

            throw $exception;
        }

        app(AuditLogger::class)->record(
            'application.created',
            "Applied for {$position->title}",
            ['job_position_id' => $position->id, 'job_position_title' => $position->title],
            $application,
            $applicant->id,
            $application->id,
            actor: $applicant,
        );

        return redirect()->route('applicant.applications.show', $application)
            ->with('success', 'You selected this position. Complete your personal information, upload your documents, then submit.');
    }

    private function currentApplication(Applicant $applicant): ?JobApplication
    {
        return $applicant->applications()->with('jobPosition')->latest('id')->first();
    }

    private function redirectToExistingApplication(JobApplication $existing, JobPosition $position): RedirectResponse
    {
        if ((int) $existing->job_position_id === (int) $position->id) {
            return redirect()->route('applicant.applications.show', $existing)
                ->with('info', 'You already have an application for this position.');
        }

        $title = $existing->jobPosition?->title ?: 'your current position';

        return redirect()->route('applicant.applications.show', $existing)
            ->with('error', 'You can apply for only one job position. Remove your current application for '.$title.' before choosing another position.');
    }
}
