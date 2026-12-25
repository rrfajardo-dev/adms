<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\AuditLogIndexRequest;
use App\Models\Applicant;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request): View
    {
        $filters = $request->validated();

        $logs = AuditLog::query()
            ->with('applicant.profile')
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($filters['actor'] ?? null, function ($q, $actor) {
                $like = '%' . addcslashes($actor, '%_\\') . '%';
                $q->where(fn ($q) => $q->where('actor_name', 'like', $like)->orWhere('actor_type', 'like', $like));
            })
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['applicant'] ?? null, function ($q, $applicant) {
                $like = '%' . addcslashes($applicant, '%_\\') . '%';
                $q->where(function ($q) use ($applicant, $like) {
                    if (ctype_digit((string) $applicant)) {
                        $q->where('applicant_id', (int) $applicant);
                    }
                    $q->orWhereHas('applicant', fn ($applicantQuery) => $applicantQuery
                        ->where('email', 'like', $like)
                        ->orWhereHas('profile', fn ($profile) => $profile
                            ->where('fname', 'like', $like)
                            ->orWhere('lname', 'like', $like)
                            ->orWhereRaw("concat_ws(' ', fname, lname) like ?", [$like])));
                });
            })
            ->when($filters['document'] ?? null, function ($q, $document) {
                $like = '%' . addcslashes($document, '%_\\') . '%';
                $q->where(function ($q) use ($document, $like) {
                    if (ctype_digit((string) $document)) {
                        $q->where('properties->document_id', (int) $document);
                    }
                    $q->orWhere('description', 'like', $like)
                        ->orWhere('properties->original_name', 'like', $like)
                        ->orWhere('properties->document_type', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('hr.audit-logs.index', [
            'logs'       => $logs,
            'filters'    => $filters,
            'events'     => AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event'),
            'applicants' => Applicant::query()->with('profile')->latest()->limit(200)->get(),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('applicant.profile');

        return view('hr.audit-logs.show', ['log' => $auditLog]);
    }
}
