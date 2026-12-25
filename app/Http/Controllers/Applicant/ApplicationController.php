<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        return view('applicant.applications.index', [
            'applications' => $request->user('applicant')->applications()
                ->with(['jobPosition.documentTypes', 'jobPosition.station', 'jobPosition.office', 'documents'])
                ->latest()
                ->get(),
        ]);
    }

    public function show(Request $request, int $application): View
    {
        $application = $this->findOwned($request, $application);
        $application->load(['jobPosition.documentTypes', 'jobPosition.station', 'jobPosition.office', 'documents.documentType']);

        $profile = $request->user('applicant')->profileOrNew();

        return view('applicant.applications.show', [
            'application' => $application,
            'position'    => $application->jobPosition,
            'profile'     => $profile,
            'documents'   => $application->documents->groupBy('document_type_id'),
            'missing'     => $application->missingRequiredDocumentTypes(),
            'canEdit'     => $this->allowsFor($request->user('applicant'), 'update', $application),
        ]);
    }

    /** Submits the application once the profile and every required document are in place. */
    public function submit(Request $request, int $application): RedirectResponse
    {
        $application = $this->findOwned($request, $application);
        $this->authorizeFor($request->user('applicant'), 'update', $application);

        $profile = $request->user('applicant')->profileOrNew();

        if (! $profile->isComplete()) {
            return back()->with('error', 'Complete your personal information first: ' . implode(', ', $profile->missingFields()) . '.');
        }

        $missing = $application->missingRequiredDocumentTypes();
        if ($missing->isNotEmpty()) {
            return back()->with('error', 'Upload the required documents first: ' . $missing->pluck('name')->implode(', ') . '.');
        }

        $alreadySubmitted = $application->submitted_at !== null;
        $application->update(['submitted_at' => $application->submitted_at ?? now()]);

        if (! $alreadySubmitted) {
            $application->loadMissing('jobPosition');
            app(AuditLogger::class)->record(
                'application.submitted',
                "Submitted application for {$application->jobPosition?->title}",
                ['job_position_title' => $application->jobPosition?->title],
                $application,
                $application->applicant_id,
                $application->id,
            );
        }

        return back()->with('success', 'Your application has been submitted.');
    }

    /** Withdraws an application that has not been submitted yet, deleting its uploaded files. */
    public function destroy(Request $request, int $application, DocumentService $documents): RedirectResponse
    {
        $application = $this->findOwned($request, $application);
        $this->authorizeFor($request->user('applicant'), 'delete', $application);

        $application->loadMissing('jobPosition');
        $title = $application->jobPosition?->title;
        $applicantId = $application->applicant_id;
        $applicationId = $application->id;

        $documents->deleteAllFor($application);
        $application->delete();

        app(AuditLogger::class)->record(
            'application.deleted',
            "Removed application for {$title}",
            ['job_position_title' => $title, 'application_id' => $applicationId],
            null,
            $applicantId,
            $applicationId,
        );

        return redirect()->route('applicant.jobs.index')->with('success', 'The application was removed. You can now choose another job position.');
    }

    /** Scoped lookup: another applicant's id simply does not exist for this applicant (404, not 403). */
    private function findOwned(Request $request, int $id): JobApplication
    {
        return $request->user('applicant')->applications()->findOrFail($id);
    }
}
