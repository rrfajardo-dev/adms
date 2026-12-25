@extends('layouts.master')
@section('title', 'Dashboard')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Welcome, {{ $applicant->display_name }}</h4>
                <h6>Apply for a position and keep your application documents in one place</h6>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('applicant.profile') }}" class="text-reset">
                    <div class="dms-stat">
                        <div class="icon {{ $profile->isComplete() ? 'bg-dms-green' : 'bg-dms-orange' }}"><i class="fas fa-id-card"></i></div>
                        <div>
                            <h3>{{ $profile->isComplete() ? 'Complete' : 'Incomplete' }}</h3>
                            <span class="label">Personal Information</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('applicant.jobs.index') }}" class="text-reset">
                    <div class="dms-stat">
                        <div class="icon bg-dms-blue"><i class="fas fa-briefcase"></i></div>
                        <div><h3>{{ $openPositions }}</h3><span class="label">Available Positions</span></div>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('applicant.applications.index') }}" class="text-reset">
                    <div class="dms-stat">
                        <div class="icon bg-dms-purple"><i class="fas fa-file-signature"></i></div>
                        <div><h3>{{ $applications->count() }}</h3><span class="label">My Application(s)</span></div>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('applicant.documents.index') }}" class="text-reset">
                    <div class="dms-stat">
                        <div class="icon bg-dms-orange"><i class="fas fa-folder-open"></i></div>
                        <div><h3>{{ $documentCount }}</h3><span class="label">Uploaded Documents</span></div>
                    </div>
                </a>
            </div>
        </div>

        @unless ($profile->isComplete())
            <div class="alert alert-warning d-flex align-items-center flex-wrap gap-2">
                <span><i class="fas fa-exclamation-circle me-1"></i> Please complete your personal information ({{ implode(', ', $profile->missingFields()) }}) before you submit an application.</span>
                <a href="{{ route('applicant.profile') }}" class="btn btn-sm btn-primary ms-auto">Complete now</a>
            </div>
        @endunless

        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">My Application</h5>
                @forelse ($applications as $application)
                    @php($missing = $application->missingRequiredDocumentTypes())
                    <div class="dms-doc-card d-flex flex-wrap align-items-center gap-3">
                        <div class="me-auto">
                            <h6 class="mb-1">{{ $application->jobPosition->title }}</h6>
                            <span class="dms-muted small d-block">{{ $application->jobPosition->station?->name }} · {{ $application->jobPosition->office?->name }}</span>
                            <span class="dms-muted small">
                                @if ($application->isSubmitted())
                                    Submitted {{ $application->submitted_at->format('M d, Y h:i A') }}
                                @else
                                    Not yet submitted &middot; {{ $missing->count() }} required document(s) missing
                                @endif
                            </span>
                        </div>
                        <a href="{{ route('applicant.applications.show', $application) }}" class="btn btn-sm btn-primary">
                            {{ $application->isSubmitted() ? 'View' : 'Continue' }}
                        </a>
                    </div>
                @empty
                    <p class="dms-muted mb-3">You have not selected a position yet.</p>
                    <a href="{{ route('applicant.jobs.index') }}" class="btn btn-primary"><i class="fas fa-briefcase me-1"></i>Browse available positions</a>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
