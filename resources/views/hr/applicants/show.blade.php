@extends('layouts.master')
@section('title', $applicant->display_name)
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $applicant->display_name }}</h4>
                <h6>{{ $applicant->email }} &middot; Registered {{ $applicant->created_at->format('M d, Y h:i A') }}</h6>
            </div>
            <div class="page-btn d-flex flex-wrap gap-2">
                <a href="{{ route('hr.applicants.index') }}" class="btn btn-cancel">Back</a>
                @if ($canDownload && $applicant->documents()->exists())
                    <a href="{{ route('hr.applicants.documents.archive', $applicant) }}" class="btn btn-primary">
                        <i class="fas fa-file-archive me-1"></i>Download all documents
                    </a>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Personal information</h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">First Name</dt><dd class="col-sm-7">{{ $profile->fname ?: '—' }}</dd>
                        <dt class="col-sm-5">Middle Name</dt><dd class="col-sm-7">{{ $profile->mname ?: '—' }}</dd>
                        <dt class="col-sm-5">Last Name</dt><dd class="col-sm-7">{{ $profile->lname ?: '—' }}</dd>
                        <dt class="col-sm-5">Qlfr</dt><dd class="col-sm-7">{{ $profile->qual ?: '—' }}</dd>
                        <dt class="col-sm-5">Birth Date</dt><dd class="col-sm-7">{{ $profile->bdate?->format('M d, Y') ?: '—' }}</dd>
                        <dt class="col-sm-5">Gender</dt><dd class="col-sm-7">{{ $profile->gender ?: '—' }}</dd>
                        <dt class="col-sm-5">Phone</dt><dd class="col-sm-7">{{ $profile->phone ?: '—' }}</dd>
                        <dt class="col-sm-5">Email</dt><dd class="col-sm-7">{{ $profile->email ?: $applicant->email }}</dd>
                        <dt class="col-sm-5">Address</dt><dd class="col-sm-7">{{ $profile->address ?: '—' }}</dd>
                        <dt class="col-sm-5">Region</dt><dd class="col-sm-7">{{ $profile->region?->name ?: '—' }}</dd>
                        <dt class="col-sm-5">Province</dt><dd class="col-sm-7">{{ $profile->provinceRecord?->name ?: ($profile->specialArea?->name ?: ($profile->province ?: '—')) }}</dd>
                        <dt class="col-sm-5">City / Municipality</dt><dd class="col-sm-7">{{ $profile->city?->name ?: ($profile->municipality?->name ?: ($profile->muni ?: '—')) }}</dd>
                        @if ($profile->subMunicipality)
                            <dt class="col-sm-5">District</dt><dd class="col-sm-7">{{ $profile->subMunicipality->name }}</dd>
                        @endif
                        <dt class="col-sm-5">Barangay</dt><dd class="col-sm-7">{{ $profile->barangay?->name ?: '—' }}</dd>
                        <dt class="col-sm-5">Education</dt><dd class="col-sm-7">{{ $profile->educ ?: '—' }}</dd>
                        <dt class="col-sm-5">Eligibility</dt><dd class="col-sm-7">{{ $profile->eligibility ?: '—' }}</dd>
                    </dl>
                </div></div>

                @if ($canAudit)
                    <div class="card"><div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Recent audit events</h5>
                            <a href="{{ route('hr.audit-logs.index', ['applicant' => $applicant->id]) }}" class="btn btn-sm btn-outline-primary">View all</a>
                        </div>
                        @forelse ($auditLogs as $log)
                            <div class="dms-doc-card">
                                <div><strong>{{ $log->description }}</strong></div>
                                <div class="small dms-muted">{{ $log->created_at?->format('M d, Y h:i A') }} &middot; {{ $log->actor_name }} &middot; <code>{{ $log->event }}</code></div>
                                <a href="{{ route('hr.audit-logs.show', $log) }}" class="small">Open audit record</a>
                            </div>
                        @empty
                            <p class="dms-muted mb-0">No audit events have been recorded for this applicant yet.</p>
                        @endforelse
                    </div></div>
                @endif

                @if ($canConsent)
                    <div class="card"><div class="card-body">
                        <h5 class="mb-3">Privacy consent</h5>
                        @forelse ($applicant->consents as $consent)
                            <div class="dms-doc-card">
                                <div><strong>{{ $consent->privacyNotice?->title ?? 'Privacy Notice' }}</strong></div>
                                <div class="small dms-muted">Version {{ $consent->notice_version }} &middot; {{ $consent->accepted_at->format('M d, Y h:i A') }}</div>
                                <div class="small">Recorded hash: <code>{{ $consent->notice_hash }}</code></div>
                                <div class="mt-1">
                                    @if ($consent->isVerified())
                                        <span class="dms-pill ok">Verified against stored notice</span>
                                    @else
                                        <span class="dms-pill warn">Notice text no longer matches the recorded hash</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="dms-muted mb-0">No consent record is stored for this applicant.</p>
                        @endforelse
                    </div></div>
                @endif
            </div>

            <div class="col-lg-7">
                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Applications</h5>
                    @forelse ($applicant->applications as $application)
                        <a href="{{ route('hr.applicants.show', ['applicant' => $applicant, 'application' => $application->id]) }}"
                           class="dms-doc-card d-block text-reset {{ $selected?->id === $application->id ? 'border-primary' : '' }}">
                            <strong>{{ $application->jobPosition->title }}</strong>
                            <div class="small dms-muted">{{ $application->jobPosition->station?->name }} · {{ $application->jobPosition->office?->name }}</div>
                            <div class="small dms-muted">
                                Filed {{ $application->created_at->format('M d, Y h:i A') }}
                                @if ($application->submitted_at) &middot; Submitted {{ $application->submitted_at->format('M d, Y h:i A') }} @endif
                                &middot; {{ $application->documents->count() }} document(s)
                            </div>
                        </a>
                    @empty
                        <p class="dms-muted mb-0">This applicant has not selected a job position yet.</p>
                    @endforelse
                </div></div>

                @if ($selected)
                    <div class="card"><div class="card-body">
                        <h5 class="mb-3">Documents for {{ $selected->jobPosition->title }}</h5>
                        @php
                            $grouped = $selected->documents->groupBy('document_type_id');
                            $preview = $previewId ? $selected->documents->firstWhere('id', $previewId) : null;
                        @endphp

                        @if ($canViewDocs && $preview)
                            <div class="mb-3">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <strong class="me-auto">{{ $preview->documentType->name }}: {{ $preview->original_name }}</strong>
                                    @if ($canDownload)
                                        <a href="{{ route('hr.applicants.documents.download', [$applicant, $preview]) }}" class="btn btn-sm btn-outline-secondary">Download</a>
                                    @endif
                                    <a href="{{ route('hr.applicants.documents.show', [$applicant, $preview]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Open in new tab</a>
                                </div>
                                <iframe class="dms-pdf-frame" src="{{ route('hr.applicants.documents.show', [$applicant, $preview]) }}" title="PDF preview"></iframe>
                            </div>
                        @endif

                        @foreach ($selected->jobPosition->documentTypes as $type)
                            @php($files = $grouped->get($type->id, collect()))
                            <div class="dms-doc-card">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <h6 class="mb-0 me-auto">{{ $type->name }}</h6>
                                    <span class="dms-pill {{ $type->pivot->is_required ? 'warn' : 'draft' }}">{{ $type->pivot->is_required ? 'Required' : 'If any' }}</span>
                                </div>
                                @forelse ($files as $file)
                                    <div class="dms-doc-file">
                                        <i class="fas fa-file-pdf text-danger"></i>
                                        <div class="name">{{ $file->original_name }}<br><small class="dms-muted">{{ $file->size_for_humans }} &middot; {{ $file->updated_at->format('M d, Y h:i A') }}</small></div>
                                        @if ($canViewDocs)
                                            <a href="{{ route('hr.applicants.show', ['applicant' => $applicant, 'application' => $selected->id, 'preview' => $file->id]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1"></i>Preview</a>
                                            <a href="{{ route('hr.applicants.documents.show', [$applicant, $file]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Open</a>
                                        @endif
                                        @if ($canDownload)
                                            <a href="{{ route('hr.applicants.documents.download', [$applicant, $file]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="small dms-muted">Not uploaded.</div>
                                @endforelse
                            </div>
                        @endforeach
                    </div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
