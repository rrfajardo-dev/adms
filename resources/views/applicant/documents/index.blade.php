@extends('layouts.master')
@section('title', 'My Documents')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>My Uploaded Documents</h4>
                <h6>Everything you have uploaded, grouped by application</h6>
            </div>
        </div>

        @forelse ($applications as $application)
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <h5 class="mb-0 me-auto">{{ $application->jobPosition->title }}</h5>
                        <a href="{{ route('applicant.applications.show', $application) }}" class="btn btn-sm btn-primary">Manage documents</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Document</th><th>File</th><th>Size</th><th>Uploaded</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                            @forelse ($application->documents->sortBy('document_type_id') as $document)
                                <tr>
                                    <td>{{ $document->documentType->name }}</td>
                                    <td>{{ $document->original_name }}</td>
                                    <td>{{ $document->size_for_humans }}</td>
                                    <td>{{ $document->updated_at->format('M d, Y h:i A') }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('applicant.documents.show', $document) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1"></i>View</a>
                                        <a href="{{ route('applicant.documents.download', $document) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center dms-muted py-3">No documents uploaded yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><div class="card-body text-center dms-muted py-5">
                <i class="fas fa-folder-open fa-2x mb-2"></i>
                <p>Select a position first, then upload the documents it asks for.</p>
                <a href="{{ route('applicant.jobs.index') }}" class="btn btn-primary">Browse available positions</a>
            </div></div>
        @endforelse
    </div>
</div>
@endsection
