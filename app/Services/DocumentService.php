<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\DocumentType;
use App\Models\JobApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Everything that touches applicant files: storing, replacing, deleting and serving them.
 * Files live on a private disk under applicants/{applicant_id}/applications/{application_id}/ with a
 * random name; the original name is kept only as database metadata. Nothing here ever exposes a path.
 */
class DocumentService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    private function disk()
    {
        return Storage::disk(config('dms.documents.disk'));
    }

    /**
     * Stores an uploaded PDF. For single-file types an existing file is replaced, for multi-file types
     * the new file is added (callers check the limit first).
     */
    public function store(JobApplication $application, DocumentType $type, UploadedFile $file): ApplicantDocument
    {
        $stored = $this->putFile($application, $file);

        $replaced = collect();

        try {
            $document = DB::transaction(function () use ($application, $type, $stored, &$replaced) {
                if (! $type->allows_multiple) {
                    $replaced = $application->documents()->where('document_type_id', $type->id)->get();
                    $application->documents()->where('document_type_id', $type->id)->delete();
                }

                return $application->documents()->create($stored + [
                    'applicant_id'     => $application->applicant_id,
                    'document_type_id' => $type->id,
                ]);
            });
        } catch (\Throwable $e) {
            $this->disk()->delete($stored['path']);
            throw $e;
        }

        $replaced->each(fn (ApplicantDocument $old) => $this->disk()->delete($old->path));

        $document->loadMissing('documentType');
        $event = $replaced->isNotEmpty() ? 'document.replaced' : 'document.uploaded';
        $this->audit->record(
            $event,
            ($event === 'document.replaced' ? 'Replaced' : 'Uploaded') . " {$document->documentType?->name}: {$document->original_name}",
            $this->audit->documentProperties($document),
            $document,
            $document->applicant_id,
            $document->application_id,
        );

        return $document;
    }

    /** Swaps the file of an existing document record, keeping its type and application. */
    public function replace(ApplicantDocument $document, UploadedFile $file): ApplicantDocument
    {
        $oldPath = $document->path;
        $stored = $this->putFile($document->application, $file);

        try {
            $document->update($stored);
        } catch (\Throwable $e) {
            $this->disk()->delete($stored['path']);
            throw $e;
        }

        $this->disk()->delete($oldPath);

        $document = $document->refresh()->loadMissing('documentType');
        $this->audit->record(
            'document.replaced',
            "Replaced {$document->documentType?->name}: {$document->original_name}",
            $this->audit->documentProperties($document),
            $document,
            $document->applicant_id,
            $document->application_id,
        );

        return $document;
    }

    public function delete(ApplicantDocument $document): void
    {
        $document->loadMissing('documentType');
        $properties = $this->audit->documentProperties($document);
        $applicantId = $document->applicant_id;
        $applicationId = $document->application_id;
        $description = "Deleted {$document->documentType?->name}: {$document->original_name}";
        $documentId = $document->id;

        $path = $document->path;
        $document->delete();
        $this->disk()->delete($path);

        $this->audit->record(
            'document.deleted',
            $description,
            $properties + ['document_id' => $documentId],
            null,
            $applicantId,
            $applicationId,
        );
    }

    /** Removes the files of every document of an application (used when an application is withdrawn). */
    public function deleteAllFor(JobApplication $application): void
    {
        $application->loadMissing('documents.documentType');

        foreach ($application->documents as $document) {
            $this->audit->record(
                'document.deleted',
                "Deleted {$document->documentType?->name}: {$document->original_name}",
                $this->audit->documentProperties($document),
                $document,
                $document->applicant_id,
                $document->application_id,
            );
        }

        $paths = $application->documents()->pluck('path');
        $application->documents()->delete();
        $paths->each(fn ($path) => $this->disk()->delete($path));

        $this->disk()->deleteDirectory($this->directoryFor($application));
    }

    /** Streams the PDF to the browser: inline for preview, attachment for download. */
    public function respond(ApplicantDocument $document, bool $download = false): Response
    {
        abort_unless($this->disk()->exists($document->path), 404, 'The file could not be found.');

        $headers = [
            'Content-Type'           => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store, max-age=0',
        ];

        $name = $this->downloadName($document);

        return $download
            ? $this->disk()->download($document->path, $name, $headers)
            : $this->disk()->response($document->path, $name, $headers, 'inline');
    }

    /**
     * Builds a ZIP of all of an applicant's documents (position / document type / file) in a temp file
     * and returns its path. The caller deletes it after sending. Requires a local-path disk.
     */
    public function archive(Applicant $applicant): string
    {
        $applicant->loadMissing('documents.documentType', 'documents.application.jobPosition');

        $tmp = tempnam(sys_get_temp_dir(), 'adms');
        $zip = new \ZipArchive();
        abort_unless($zip->open($tmp, \ZipArchive::OVERWRITE) === true, 500, 'The archive could not be created.');

        $used = [];
        foreach ($applicant->documents as $document) {
            if (! $this->disk()->exists($document->path)) {
                continue;
            }

            $entry = implode('/', [
                $this->zipSegment($document->application->jobPosition->title),
                $this->zipSegment($document->documentType->name),
                $this->zipSegment($document->original_name),
            ]);

            // Keep names unique inside the archive.
            if (isset($used[$entry])) {
                $entry = preg_replace('/(\.pdf)?$/i', ' (' . $document->id . ')$0', $entry, 1);
            }
            $used[$entry] = true;

            $zip->addFile($this->disk()->path($document->path), $entry);
        }

        $zip->close();

        return $tmp;
    }

    private function zipSegment(string $value): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/u', '', $value);

        return Str::limit(trim($value, ". \t") ?: 'file', 100, '');
    }

    private function putFile(JobApplication $application, UploadedFile $file): array
    {
        $storedName = Str::uuid()->toString() . '.pdf';
        $directory = $this->directoryFor($application);

        $path = $this->disk()->putFileAs($directory, $file, $storedName);
        abort_unless($path, 500, 'The file could not be saved.');

        return [
            'original_name' => $this->cleanOriginalName($file->getClientOriginalName()),
            'stored_name'   => $storedName,
            'path'          => $path,
            'mime_type'     => 'application/pdf',
            'size'          => $file->getSize(),
            'checksum'      => hash_file('sha256', $file->getRealPath()),
        ];
    }

    private function directoryFor(JobApplication $application): string
    {
        return config('dms.documents.directory') . "/{$application->applicant_id}/applications/{$application->id}";
    }

    private function cleanOriginalName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\\\\\/]+/u', '', basename($name));

        return Str::limit(trim($name) ?: 'document.pdf', 250, '');
    }

    private function downloadName(ApplicantDocument $document): string
    {
        $name = $document->original_name;

        return Str::lower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf' ? $name : $name . '.pdf';
    }
}
