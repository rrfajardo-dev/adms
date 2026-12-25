@extends('layouts.master')
@section('title', 'Applicants')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Applicants77</h4>
                <h6>Search registered applicants and open their profiles and documents</h6>
            </div>
            @can('export applicants')
                <div class="page-btn">
                    <a href="{{ route('hr.applicants.export') }}" class="btn btn-added">
                        <img src="{{ asset('assets/img/icons/excel.svg') }}" alt="" class="me-2">Export to Excel
                    </a>
                </div>
            @endcan
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5 col-lg-4">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search by name, email, phone, municipality or eligibility">
            </div>
            <div class="col-md-4 col-lg-3">
                <select name="position" class="form-select">
                    <option value="">All job positions</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}" @selected((int) $positionId === $position->id)>{{ $position->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Search</button>
                @if ($search !== '' || $positionId)
                    <a href="{{ route('hr.applicants.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Position(s)</th>
                                <th>Documents</th>
                                <th>Registered</th>
                                <th>Account</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($applicants as $applicant)
                            <tr>
                                <td><a href="{{ route('hr.applicants.show', $applicant) }}">{{ $applicant->display_name }}</a></td>
                                <td>{{ $applicant->email }}</td>
                                <td>{{ $applicant->profile?->phone ?: '—' }}</td>
                                <td>
                                    @forelse ($applicant->applications as $application)
                                        <div>{{ $application->jobPosition?->title }}</div>
                                    @empty
                                        <span class="dms-muted">None yet</span>
                                    @endforelse
                                </td>
                                <td>{{ $applicant->documents_count }}</td>
                                <td>{{ $applicant->created_at->format('M d, Y') }}</td>
                                <td>
                                    <span class="dms-pill {{ $applicant->is_active ? 'ok' : 'expired' }}">{{ $applicant->is_active ? 'Active' : 'Disabled' }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('disable applicant accounts')
                                        <form method="POST" action="{{ route('hr.applicants.status', $applicant) }}" class="dms-account-toggle d-inline-flex align-items-center gap-2 me-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="is_active" value="{{ $applicant->is_active ? 1 : 0 }}">
                                            <div class="status-toggle">
                                                <input type="checkbox" class="check js-applicant-active" id="applicant-active-{{ $applicant->id }}" @checked($applicant->is_active) aria-label="{{ $applicant->is_active ? 'Disable' : 'Enable' }} {{ $applicant->display_name }}">
                                                <label for="applicant-active-{{ $applicant->id }}" class="checktoggle">checkbox</label>
                                            </div>
                                        </form>
                                    @endcan
                                    <a href="{{ route('hr.applicants.show', $applicant) }}" class="btn btn-sm btn-primary">Open profile</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center dms-muted py-4">No applicants match this search.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 dms-pagination">{{ $applicants->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@if (auth()->user()?->can('disable applicant accounts'))
<script>
    $(function () {
        $('.js-applicant-active').on('change', function () {
            var enabling = this.checked;
            var message = enabling
                ? 'Enable this applicant account so they can sign in again?'
                : 'Disable this applicant account? They will not be able to sign in.';

            if (! confirm(message)) {
                this.checked = ! enabling;
                return;
            }

            this.form.querySelector('input[name="is_active"]').value = enabling ? '1' : '0';
            this.form.submit();
        });
    });
</script>
@endif
@endsection
