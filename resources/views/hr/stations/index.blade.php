@extends('layouts.master')
@section('title', 'Stations')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Stations</h4>
                <h6>Maintain the station list used when posting job positions</h6>
            </div>
            @can('create stations')
                <div class="page-btn">
                    <a href="{{ route('hr.stations.create') }}" class="btn btn-added">
                        <img src="{{ asset('assets/img/icons/plus.svg') }}" alt="" class="me-2">New Station
                    </a>
                </div>
            @endcan
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5 col-lg-4">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search by station name">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Search</button>
                @if ($search !== '')
                    <a href="{{ route('hr.stations.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th>Job positions</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($stations as $station)
                            <tr>
                                <td>{{ $station->name }}</td>
                                <td>{{ $station->job_positions_count }}</td>
                                <td class="text-end text-nowrap">
                                    @can('edit stations')
                                        <a href="{{ route('hr.stations.edit', $station) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endcan
                                    @can('delete stations')
                                        <form method="POST" action="{{ route('hr.stations.destroy', $station) }}" class="d-inline"
                                              onsubmit="return confirm('Delete this station?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center dms-muted py-4">No stations match this search.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 dms-pagination">{{ $stations->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
