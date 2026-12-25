@extends('layouts.master')

@section('content')
    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">
                <div class="page-title">
                    <h4>User Details</h4>
                    <h6>View user information2</h6>
                </div>
                <div class="page-btn">
                    <a href="{{ route('user/list') }}" class="btn btn-cancel me-2">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
                    </a>
                    <a href="{{ route('user/edit', $user) }}" class="btn btn-added">
                        <i class="fa fa-pen me-1"></i> Edit User
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">

                    {{-- Header strip: name + status --}}
                    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                        <h5 class="mb-0">{{ $user->name }}</h5>
                        @if (strtolower($user->status) === 'active')
                            <span class="badge bg-success px-3 py-2">Active</span>
                        @else
                            <span class="badge bg-secondary px-3 py-2">{{ $user->status ?: 'Inactive' }}</span>
                        @endif
                    </div>

                    {{-- Field list --}}
                    <table class="table table-borderless mb-0 record-table">
                        <tbody>
                            <tr>
                                <th>Account Number</th>
                                <td>{{ $user->acct_nr }}</td>
                            </tr>
                            <tr>
                                <th>Full Name</th>
                                <td>{{ $user->name }}</td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td>{{ $user->phone ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Rank</th>
                                <td>{{ $user->rank_code ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Office</th>
                                <td>{{ $user->office?->name ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Badge</th>
                                <td>{{ $user->badge ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Qualification</th>
                                <td>{{ $user->display_qual ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td>{{ $user->gender ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th>Birth Date</th>
                                <td>{{ $user->bdate?->format('M d, Y') ?: '—' }}</td>
                            </tr>
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
<style>
    .record-table th {
        width: 220px;
        padding: 12px 24px;
        font-size: 13px;
        font-weight: 600;
        color: #8f9bb3;
        text-transform: uppercase;
        letter-spacing: .03em;
        vertical-align: top;
        border-top: 1px solid #f1f1f1;
    }
    .record-table td {
        padding: 12px 24px;
        font-size: 14px;
        color: #2c3e50;
        border-top: 1px solid #f1f1f1;
    }
    .record-table tr:first-child th,
    .record-table tr:first-child td {
        border-top: none;
    }
</style>
@endpush