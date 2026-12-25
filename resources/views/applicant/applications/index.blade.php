@extends('layouts.master')
@section('title', 'My Application')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>My Application</h4>
                <h6>You can apply for only one job position. To change it, remove the current application first.</h6>
            </div>
            <div class="page-btn">
                @if ($applications->isEmpty())
                    <a href="{{ route('applicant.jobs.index') }}" class="btn btn-added"><img src="{{ asset('assets/img/icons/plus.svg') }}" alt="" class="me-2">Apply for a position</a>
                @else
                    <a href="{{ route('applicant.applications.show', $applications->first()) }}" class="btn btn-added">Open my application</a>
                @endif
            </div>
        </div>

        <div class="card"><div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Position</th><th>Documents</th><th>Submitted</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse ($applications as $application)
                        @php($required = $application->jobPosition->requiredDocumentTypes())
                        <tr>
                            <td>
                                <a href="{{ route('applicant.applications.show', $application) }}">{{ $application->jobPosition->title }}</a>
                                @unless ($application->jobPosition->isOpen()) <span class="dms-pill closed ms-1">Position closed</span> @endunless
                            </td>
                            <td>{{ $required->count() - $application->missingRequiredDocumentTypes()->count() }} of {{ $required->count() }} required &middot; {{ $application->documents->count() }} file(s)</td>
                            <td>{{ $application->submitted_at?->format('M d, Y h:i A') ?? 'Not yet submitted' }}</td>
                            <td class="text-end"><a href="{{ route('applicant.applications.show', $application) }}" class="btn btn-sm btn-primary">{{ $application->isSubmitted() ? 'View' : 'Continue' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center dms-muted py-4">You have not applied for a position yet. <a href="{{ route('applicant.jobs.index') }}">Browse available positions</a>.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
