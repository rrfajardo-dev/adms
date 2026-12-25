@extends('layouts.master')
@section('title', 'Audit Log #' . $log->id)
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Audit Log #{{ $log->id }}</h4>
                <h6>{{ $log->event }} &middot; {{ $log->created_at?->format('M d, Y h:i A') }}</h6>
            </div>
            <div class="page-btn">
                <a href="{{ route('hr.audit-logs.index') }}" class="btn btn-cancel">Back</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">When</dt><dd class="col-sm-9">{{ $log->created_at?->format('M d, Y h:i:s A') }}</dd>
                    <dt class="col-sm-3">Actor</dt><dd class="col-sm-9">{{ $log->actor_name }} <span class="dms-muted">({{ $log->actor_type }}{{ $log->actor_id ? ' #' . $log->actor_id : '' }})</span></dd>
                    <dt class="col-sm-3">Event</dt><dd class="col-sm-9"><code>{{ $log->event }}</code></dd>
                    <dt class="col-sm-3">Summary</dt><dd class="col-sm-9">{{ $log->description }}</dd>
                    <dt class="col-sm-3">Applicant</dt>
                    <dd class="col-sm-9">
                        @if ($log->applicant)
                            <a href="{{ route('hr.applicants.show', $log->applicant) }}">{{ $log->applicant->display_name }}</a>
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-3">Application</dt><dd class="col-sm-9">{{ $log->application_id ?: '—' }}</dd>
                    <dt class="col-sm-3">Record</dt><dd class="col-sm-9">{{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}</dd>
                    <dt class="col-sm-3">IP address</dt><dd class="col-sm-9">{{ $log->ip_address ?: '—' }}</dd>
                    <dt class="col-sm-3">User agent</dt><dd class="col-sm-9">{{ $log->user_agent ?: '—' }}</dd>
                    <dt class="col-sm-3">Properties</dt>
                    <dd class="col-sm-9">
                        @if ($log->properties)
                            <pre class="dms-privacy-box mb-0">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        @else
                            —
                        @endif
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
