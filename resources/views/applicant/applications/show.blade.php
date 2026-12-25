@extends('layouts.master')
@section('title', 'My Application')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $position->title }}</h4>
                <h6>
                    @if ($application->isSubmitted())
                        Submitted {{ $application->submitted_at->format('M d, Y h:i A') }}
                    @else
                        Not yet submitted
                    @endif
                    @if ($position->station || $position->office)
                        &middot; {{ $position->station?->name }} · {{ $position->office?->name }}
                    @endif
                    @unless ($position->isOpen()) &middot; <span class="text-danger">This position is closed; changes are no longer accepted</span> @endunless
                </h6>
            </div>
            <div class="page-btn d-flex gap-2">
                <a href="{{ route('applicant.applications.index') }}" class="btn btn-cancel">Back</a>
                @if (! $application->isSubmitted())
                    <form method="POST" action="{{ route('applicant.applications.destroy', $application) }}"
                          onsubmit="return confirm('Remove this application and delete the documents you uploaded for it?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger" type="submit"><i class="fas fa-trash-alt me-1"></i>Remove application</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-4 order-lg-2">
                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Checklist</h5>
                    <ul class="list-unstyled mb-3">
                        <li class="mb-2">
                            <i class="fas {{ $profile->isComplete() ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }} me-1"></i>
                            <a href="{{ route('applicant.profile') }}">Personal information</a>
                            @unless ($profile->isComplete())<br><small class="dms-muted">Missing: {{ implode(', ', $profile->missingFields()) }}</small>@endunless
                        </li>
                        @foreach ($position->documentTypes as $type)
                            @php($has = $documents->has($type->id))
                            <li class="mb-1">
                                <i class="fas {{ $has ? 'fa-check-circle text-success' : ($type->pivot->is_required ? 'fa-times-circle text-danger' : 'fa-minus-circle text-muted') }} me-1"></i>
                                {{ $type->name }} @unless ($type->pivot->is_required)<small class="dms-muted">(if any)</small>@endunless
                            </li>
                        @endforeach
                    </ul>

                    @if ($canEdit)
                        <form method="POST" action="{{ route('applicant.applications.submit', $application) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100" @disabled(! $profile->isComplete() || $missing->isNotEmpty())>
                                <i class="fas fa-paper-plane me-1"></i>{{ $application->isSubmitted() ? 'Re-confirm submission' : 'Submit application' }}
                            </button>
                        </form>
                        @if (! $profile->isComplete() || $missing->isNotEmpty())
                            <small class="dms-muted d-block mt-2">Complete the required items above to enable submission.</small>
                        @endif
                    @endif
                </div></div>
            </div>

            <div class="col-lg-8 order-lg-1">
                <div class="card"><div class="card-body">
                    <h5 class="mb-1">Documents</h5>
                    <p class="dms-muted small">PDF files only, up to {{ round(config('dms.documents.max_upload_kb') / 1024, 1) }} MB each. Scripts or embedded content are not allowed.</p>

                    @foreach ($position->documentTypes as $type)
                        @php($files = $documents->get($type->id, collect()))
                        <div class="dms-doc-card">
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <h6 class="mb-0 me-auto">{{ $type->name }}</h6>
                                <span class="dms-pill {{ $type->pivot->is_required ? 'warn' : 'draft' }}">{{ $type->pivot->is_required ? 'Required' : 'If any' }}</span>
                                @if ($type->allows_multiple)<span class="small dms-muted">{{ $files->count() }}/{{ $type->fileLimit() }} files</span>@endif
                            </div>
                            @if ($type->description)<small class="dms-muted d-block mb-2">{{ $type->description }}</small>@endif

                            @foreach ($files as $file)
                                <div class="dms-doc-file">
                                    <i class="fas fa-file-pdf text-danger"></i>
                                    <div class="name">{{ $file->original_name }}<br><small class="dms-muted">{{ $file->size_for_humans }} &middot; {{ $file->updated_at->format('M d, Y h:i A') }}</small></div>
                                    <a href="{{ route('applicant.documents.show', $file) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1"></i>View</a>
                                    <a href="{{ route('applicant.documents.download', $file) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a>
                                    @if ($canEdit)
                                        <form method="POST" action="{{ route('applicant.documents.replace', $file) }}" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="target" value="doc-{{ $file->id }}">
                                            <input type="file" name="file" accept="application/pdf,.pdf" class="form-control form-control-sm" required style="max-width:200px">
                                            <button class="btn btn-sm btn-outline-primary" type="submit" title="Replace this file"><i class="fas fa-sync-alt"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('applicant.documents.destroy', $file) }}" onsubmit="return confirm('Delete this document?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    @endif
                                </div>
                                @if (old('target') === "doc-{$file->id}" && $errors->has('file'))
                                    <small class="text-danger d-block">{{ $errors->first('file') }}</small>
                                @endif
                            @endforeach

                            @if ($canEdit && $files->count() < $type->fileLimit())
                                <form method="POST" action="{{ route('applicant.documents.store', [$application, $type->id]) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center mt-2">
                                    @csrf
                                    <input type="hidden" name="target" value="type-{{ $type->id }}">
                                    <input type="file" name="file" accept="application/pdf,.pdf" class="form-control form-control-sm" required style="max-width:320px">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-upload me-1"></i>{{ $files->isEmpty() ? 'Upload' : 'Add another' }}</button>
                                </form>
                            @elseif ($canEdit && $type->allows_multiple)
                                <small class="dms-muted d-block mt-2">Limit reached. Delete a file to upload another.</small>
                            @endif

                            @if (old('target') === "type-{$type->id}" && $errors->has('file'))
                                <small class="text-danger d-block mt-1">{{ $errors->first('file') }}</small>
                            @endif
                        </div>
                    @endforeach
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection
