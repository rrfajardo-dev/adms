@extends('layouts.master')
@section('title', $position->title)
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $position->title }}</h4>
                <h6>
                    {{ $position->item_number ? 'Item No. ' . $position->item_number . ' · ' : '' }}
                    {{ $position->station?->name }} · {{ $position->office?->name }}
                    · {{ $position->closing_date ? 'Apply until ' . $position->closing_date->format('M d, Y') : 'Open until filled' }}
                </h6>
            </div>
            <div class="page-btn">
                <a href="{{ route('applicant.jobs.index') }}" class="btn btn-cancel">Back to positions</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card"><div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-4">Station</dt><dd class="col-sm-8">{{ $position->station?->name ?: '—' }}</dd>
                        <dt class="col-sm-4">Office</dt><dd class="col-sm-8">{{ $position->office?->name ?: '—' }}</dd>
                        <dt class="col-sm-4">Salary Grade</dt><dd class="col-sm-8">{{ $position->salary_grade ?: '—' }}</dd>
                        @if ($position->salary !== null)
                            <dt class="col-sm-4">Annual Salary</dt><dd class="col-sm-8">{{ number_format((float) $position->salary, 2) }}</dd>
                        @endif
                    </dl>
                    <h5>Job description</h5>
                    <div class="dms-prewrap mb-4">{{ $position->description }}</div>
                    <h5>Qualifications</h5>
                    <div class="dms-prewrap mb-4">{{ $position->qualifications }}</div>
                    @foreach (['eligibility' => 'Eligibility', 'training' => 'Training', 'experience' => 'Experience', 'competency' => 'Competency'] as $field => $label)
                        @if ($position->{$field})
                            <h5>{{ $label }}</h5>
                            <div class="dms-prewrap mb-4">{{ $position->{$field} }}</div>
                        @endif
                    @endforeach
                </div></div>
            </div>
            <div class="col-lg-4">
                <div class="card"><div class="card-body">
                    <h5>Documents you will upload</h5>
                    <ul class="list-unstyled mb-3">
                        @foreach ($position->documentTypes as $type)
                            <li class="mb-2">
                                <i class="fas fa-file-pdf text-danger me-1"></i> {{ $type->name }}
                                <span class="dms-pill {{ $type->pivot->is_required ? 'warn' : 'draft' }} ms-1">{{ $type->pivot->is_required ? 'Required' : 'If any' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="small dms-muted">Documents must be PDF files of up to {{ round(config('dms.documents.max_upload_kb') / 1024, 1) }} MB each.</p>

                    @if ($application)
                        <a href="{{ route('applicant.applications.show', $application) }}" class="btn btn-primary w-100">Go to my application</a>
                    @elseif ($currentApplication)
                        <div class="alert alert-info mb-3">
                            You already applied for <strong>{{ $currentApplication->jobPosition?->title }}</strong>.
                            You can apply for only one job position.
                            @if ($currentApplication->isSubmitted())
                                This application has already been submitted.
                            @else
                                Remove that application first if you want to apply here instead.
                            @endif
                        </div>
                        <a href="{{ route('applicant.applications.show', $currentApplication) }}" class="btn btn-primary w-100">Go to my application</a>
                    @else
                        <form method="POST" action="{{ route('applicant.jobs.apply', $position) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane me-1"></i>Apply for this position</button>
                        </form>
                    @endif
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection
