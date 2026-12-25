<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * HR access to applicant documents. Routes are scoped (/hr/applicants/{applicant}/documents/{document}),
 * so a document id that does not belong to the applicant in the URL is a 404, and every request is also
 * checked against the document policy. Access is logged (who, what, when) without any file path.
 */
class ApplicantDocumentController extends Controller
{
    public function __construct(private DocumentService $documents, private AuditLogger $audit)
    {
    }

    public function show(Request $request, Applicant $applicant, ApplicantDocument $document): Response
    {
        Gate::authorize('view', $document);
        $this->audit($request, $document, 'preview');

        return $this->documents->respond($document);
    }

    public function download(Request $request, Applicant $applicant, ApplicantDocument $document): Response
    {
        Gate::authorize('download', $document);
        $this->audit($request, $document, 'download');

        return $this->documents->respond($document, download: true);
    }

    /** All of one applicant's documents as a single ZIP, organised by position and document type. */
    public function archive(Request $request, Applicant $applicant): Response
    {
        $applicant->load('documents');

        foreach ($applicant->documents as $document) {
            Gate::authorize('download', $document);
        }

        abort_if($applicant->documents->isEmpty(), 404, 'This applicant has no documents.');

        Log::info('applicant_documents.archive', ['user_id' => $request->user()->id, 'applicant_id' => $applicant->id, 'count' => $applicant->documents->count()]);

        $this->audit->record(
            'document.archived',
            "Archived {$applicant->documents->count()} document(s) for {$applicant->display_name}",
            ['document_count' => $applicant->documents->count()],
            $applicant,
            $applicant->id,
        );

        $name = 'applicant-' . $applicant->id . '-documents.zip';

        return response()->download($this->documents->archive($applicant), $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    private function audit(Request $request, ApplicantDocument $document, string $action): void
    {
        Log::info("applicant_documents.{$action}", [
            'user_id'      => $request->user()->id,
            'document_id'  => $document->id,
            'applicant_id' => $document->applicant_id,
        ]);

        $document->loadMissing('documentType');
        $event = $action === 'download' ? 'document.downloaded' : 'document.previewed';
        $this->audit->record(
            $event,
            ($action === 'download' ? 'Downloaded' : 'Previewed') . " {$document->documentType?->name}: {$document->original_name}",
            $this->audit->documentProperties($document),
            $document,
            $document->applicant_id,
            $document->application_id,
        );
    }
}
