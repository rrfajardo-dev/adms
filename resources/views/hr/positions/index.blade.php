@extends('layouts.master')
@section('title', 'Job Positions')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Job Positions</h4>
                <h6>Create, publish, close and archive openings for applicants</h6>
            </div>
            @can('create job positions')
                <div class="page-btn">
                    <a href="{{ route('hr.positions.create') }}" class="btn btn-added">
                        <img src="{{ asset('assets/img/icons/plus.svg') }}" alt="" class="me-2">New Position
                    </a>
                </div>
            @endcan
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5 col-lg-4">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search by title, item number, station or office">
            </div>
            <div class="col-md-3 col-lg-2">
                <select name="state" class="form-select">
                    <option value="">All publication states</option>
                    @foreach ($states as $option)
                        <option value="{{ $option }}" @selected($state === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Filter</button>
                @if ($search !== '' || $state)
                    <a href="{{ route('hr.positions.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Item No.</th>
                                <th>Station</th>
                                <th>Office</th>
                                <th>Publication</th>
                                <th>Closing date</th>
                                <th>Applications</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($positions as $position)
                            <tr>
                                <td><a href="{{ route('hr.positions.show', $position) }}">{{ $position->title }}</a></td>
                                <td>{{ $position->item_number ?: '—' }}</td>
                                <td>{{ $position->station?->name ?: '—' }}</td>
                                <td>{{ $position->office?->name ?: '—' }}</td>
                                <td><span class="dms-pill {{ $position->isOpen() ? 'published' : ($position->state === 'published' ? 'expired' : $position->state) }}">{{ $position->state_label }}</span></td>
                                <td>{{ $position->closing_date?->format('M d, Y') ?? 'Open until filled' }}</td>
                                <td>{{ $position->applications_count }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('hr.positions.show', $position) }}" class="btn btn-sm btn-outline-primary">View</a>
                                    @can('edit job positions')
                                        <a href="{{ route('hr.positions.edit', $position) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center dms-muted py-4">No job positions match this filter.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 dms-pagination">{{ $positions->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
