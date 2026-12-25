@extends('layouts.master')
@section('title', 'Available Positions')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Available Positions</h4>
                <h6>Choose the position you want to apply for</h6>
            </div>
        </div>

        @if ($currentApplication)
            <div class="alert alert-info">
                You already applied for <strong>{{ $currentApplication->jobPosition?->title }}</strong>.
                You can apply for only one job position.
                @if ($currentApplication->isSubmitted())
                    This application has already been submitted.
                @else
                    To choose a different position, remove the current application first.
                @endif
                <a href="{{ route('applicant.applications.show', $currentApplication) }}" class="alert-link">Open my application</a>
            </div>
        @endif

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-6 col-lg-4">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search by title, item number, station, office or description">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Search</button>
                @if ($search !== '') <a href="{{ route('applicant.jobs.index') }}" class="btn btn-light">Clear</a> @endif
            </div>
        </form>

        <div class="row g-3">
            @forelse ($positions as $position)
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 mb-0">
                        <div class="card-body d-flex flex-column">
                            <h5 class="mb-1">{{ $position->title }}</h5>
                            @if ($position->item_number)<small class="dms-muted">Item No. {{ $position->item_number }}</small>@endif
                            <small class="dms-muted mb-2 d-block">{{ $position->station?->name }} · {{ $position->office?->name }}</small>
                            <p class="dms-muted">{{ \Illuminate\Support\Str::limit($position->description, 140) }}</p>
                            <div class="mt-auto">
                                <small class="d-block mb-2 dms-muted">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    {{ $position->closing_date ? 'Apply until ' . $position->closing_date->format('M d, Y') : 'Open until filled' }}
                                </small>
                                <a href="{{ route('applicant.jobs.show', $position) }}" class="btn btn-sm btn-primary">View details</a>
                                @if ($appliedIds->has($position->id))
                                    <a href="{{ route('applicant.applications.show', $appliedIds[$position->id]) }}" class="btn btn-sm btn-outline-primary">My application</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card"><div class="card-body text-center dms-muted py-5">
                        <i class="fas fa-briefcase fa-2x mb-2"></i>
                        <p class="mb-0">{{ $search !== '' ? 'No open positions match your search.' : 'There are no open positions at the moment. Please check back later.' }}</p>
                    </div></div>
                </div>
            @endforelse
        </div>

        <div class="mt-3 dms-pagination">{{ $positions->links() }}</div>
    </div>
</div>
@endsection
