@extends('layouts.master')
@section('title', 'Audit Logs')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Audit Logs</h4>
                <h6>Search the append-only history of applicant and HR actions</h6>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-6 col-md-4 col-xl-2">
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control" aria-label="From date">
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control" aria-label="To date">
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <input type="search" name="actor" value="{{ $filters['actor'] ?? '' }}" class="form-control" placeholder="Actor">
            </div>
            <div class="col-6 col-md-4 col-xl-3">
                <select name="event" class="form-select">
                    <option value="">All events</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <input type="search" name="applicant" value="{{ $filters['applicant'] ?? '' }}" class="form-control" placeholder="Applicant">
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <input type="search" name="document" value="{{ $filters['document'] ?? '' }}" class="form-control" placeholder="Document">
            </div>
            <div class="col-12 col-md-auto">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('hr.audit-logs.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Actor</th>
                                <th>Event</th>
                                <th class="d-none d-xl-table-cell">Applicant</th>
                                <th>Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at?->format('M d, Y h:i A') }}</td>
                                <td>
                                    {{ $log->actor_name }}
                                    <div class="small dms-muted">{{ $log->actor_type }}</div>
                                </td>
                                <td><code>{{ $log->event }}</code></td>
                                <td class="d-none d-xl-table-cell">
                                    @if ($log->applicant)
                                        <a href="{{ route('hr.applicants.show', $log->applicant) }}">{{ $log->applicant->display_name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td style="min-width: 12rem; white-space: normal;">
                                    <a href="{{ route('hr.audit-logs.show', $log) }}">{{ $log->description }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center dms-muted py-4">No audit events match this filter.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 dms-pagination">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
