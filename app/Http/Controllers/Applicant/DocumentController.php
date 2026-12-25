<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\UploadDocumentRequest;
use App\Models\ApplicantDocument;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents, private AuditLogger $audit)
    {
    }

    /** "My Uploaded Documents": everything the applicant has uploaded, grouped by application. */
    public function index(Request $request): View
    {
        return view('applicant.documents.index', [
            'applications' => $request->user('applicant')->applications()
                ->with(['jobPosition', 'documents.documentType'])
                ->latest()
                ->get(),
        ]);
    }

    public function store(UploadDocumentRequest $request, int $application, int $type): RedirectResponse
    {
        $applicant = $request->user('applicant');
        $application = $applicant->applications()->with('jobPosition.documentTypes')->findOrFail($application);
        $this->authorizeFor($applicant, 'update', $application);

        // The type must be one this position actually asks for.
        $documentType = $application->jobPosition->documentTypes->firstWhere('id', $type);
        abort_unless($documentType, 404);

        if ($documentType->allows_multiple) {
            $count = $application->documents()->where('document_type_id', $documentType->id)->count();
            if ($count >= $documentType->fileLimit()) {
                return back()->withErrors(['file' => "You can upload up to {$documentType->fileLimit()} files for {$documentType->name}. Delete one first."])
                    ->withInput(['target' => "type-{$documentType->id}"]);
            }
        }

        $this->documents->store($application, $documentType, $request->file('file'));

        return back()->with('success', "{$documentType->name} uploaded.");
    }

    public function replace(UploadDocumentRequest $request, int $document): RedirectResponse
    {
        $document = $this->findOwned($request, $document);
        $this->authorizeFor($request->user('applicant'), 'update', $document);

        $this->documents->replace($document, $request->file('file'));

        return back()->with('success', 'The document was replaced.');
    }

    public function destroy(Request $request, int $document): RedirectResponse
    {
        $document = $this->findOwned($request, $document);
        $this->authorizeFor($request->user('applicant'), 'delete', $document);

        $this->documents->delete($document);

        return back()->with('success', 'The document was deleted.');
    }

    public function show(Request $request, int $document): Response
    {
        $document = $this->findOwned($request, $document);
        $this->authorizeFor($request->user('applicant'), 'view', $document);

        $document->loadMissing('documentType');
        $this->audit->record(
            'document.previewed',
            "Previewed {$document->documentType?->name}: {$document->original_name}",
            $this->audit->documentProperties($document),
            $document,
            $document->applicant_id,
            $document->application_id,
        );

        return $this->documents->respond($document);
    }

    public function download(Request $request, int $document): Response
    {
        $document = $this->findOwned($request, $document);
        $this->authorizeFor($request->user('applicant'), 'download', $document);

        $document->loadMissing('documentType');
        $this->audit->record(
            'document.downloaded',
            "Downloaded {$document->documentType?->name}: {$document->original_name}",
            $this->audit->documentProperties($document),
            $document,
            $document->applicant_id,
            $document->application_id,
        );

        return $this->documents->respond($document, download: true);
    }

    private function findOwned(Request $request, int $id): ApplicantDocument
    {
        return $request->user('applicant')->documents()->with('application.jobPosition')->findOrFail($id);
    }
}
