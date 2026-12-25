@extends('layouts.master')
@section('title', 'Dashboard')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Recruitment Dashboard</h4>
                <h6>Applicants, job positions and submitted documents</h6>
            </div>
            @if ($canViewPositions)
                <div class="page-btn">
                    @can('create job positions')
                        <a href="{{ route('hr.positions.create') }}" class="btn btn-added">
                            <img src="{{ asset('assets/img/icons/plus.svg') }}" alt="" class="me-2">New Position
                        </a>
                    @endcan
                </div>
            @endif
        </div>

        <div class="row g-3 mb-4">
            @if ($applicantCount !== null)
                <div class="col-xl-3 col-sm-6">
                    <a href="{{ route('hr.applicants.index') }}" class="text-reset">
                        <div class="dms-stat">
                            <div class="icon bg-dms-blue"><i class="fas fa-user-friends"></i></div>
                            <div><h3>{{ $applicantCount }}</h3><span class="label">Registered Applicants</span></div>
                        </div>
                    </a>
                </div>
            @endif
            @if ($openPositionCount !== null)
                <div class="col-xl-3 col-sm-6">
                    <a href="{{ route('hr.positions.index') }}" class="text-reset">
                        <div class="dms-stat">
                            <div class="icon bg-dms-green"><i class="fas fa-briefcase"></i></div>
                            <div><h3>{{ $openPositionCount }}</h3><span class="label">Open Job Positions</span></div>
                        </div>
                    </a>
                </div>
            @endif
            @if ($applicationCount !== null)
                <div class="col-xl-3 col-sm-6">
                    <a href="{{ route('hr.applicants.index') }}" class="text-reset">
                        <div class="dms-stat">
                            <div class="icon bg-dms-purple"><i class="fas fa-file-signature"></i></div>
                            <div><h3>{{ $applicationCount }}</h3><span class="label">Submitted Applications</span></div>
                        </div>
                    </a>
                </div>
            @endif
            @if ($documentCount !== null)
                <div class="col-xl-3 col-sm-6">
                    <div class="dms-stat">
                        <div class="icon bg-dms-orange"><i class="fas fa-folder-open"></i></div>
                        <div><h3>{{ $documentCount }}</h3><span class="label">Uploaded Documents</span></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="row g-3">
            @if ($canViewPositions)
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <h5 class="mb-0 me-auto">Applicants per Position</h5>
                                <a href="{{ route('hr.positions.index') }}" class="small">All positions</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead><tr><th>Position</th><th>Publication</th><th class="text-end">Applications</th></tr></thead>
                                    <tbody>
                                    @forelse ($perPosition as $position)
                                        <tr>
                                            <td><a href="{{ route('hr.positions.show', $position) }}">{{ $position->title }}</a></td>
                                            <td><span class="dms-pill {{ $position->state }}">{{ $position->state_label }}</span></td>
                                            <td class="text-end">{{ $position->applications_count }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center dms-muted py-4">No job positions yet.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canViewApplicants)
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <h5 class="mb-0 me-auto">Recent Applicant Registrations</h5>
                                <a href="{{ route('hr.applicants.index') }}" class="small">All applicants</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead><tr><th>Applicant</th><th>Email</th><th>Registered</th></tr></thead>
                                    <tbody>
                                    @forelse ($recentApplicants as $applicant)
                                        <tr>
                                            <td><a href="{{ route('hr.applicants.show', $applicant) }}">{{ $applicant->display_name }}</a></td>
                                            <td>{{ $applicant->email }}</td>
                                            <td>{{ $applicant->created_at->format('M d, Y') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center dms-muted py-4">No applicants have registered yet.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="mb-3">Recently Submitted Applications</h5>
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead><tr><th>Applicant</th><th>Position</th><th>Documents</th><th>Filed</th><th class="text-end">Action</th></tr></thead>
                                    <tbody>
                                    @forelse ($recentApplications as $application)
                                        <tr>
                                            <td><a href="{{ route('hr.applicants.show', ['applicant' => $application->applicant, 'application' => $application->id]) }}">{{ $application->applicant->display_name }}</a></td>
                                            <td>{{ $application->jobPosition->title }}</td>
                                            <td>{{ $application->documents()->count() }}</td>
                                            <td>{{ ($application->submitted_at ?? $application->created_at)->format('M d, Y h:i A') }}</td>
                                            <td class="text-end"><a href="{{ route('hr.applicants.show', ['applicant' => $application->applicant, 'application' => $application->id]) }}" class="btn btn-sm btn-primary">Open</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center dms-muted py-4">No applications have been filed yet.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
