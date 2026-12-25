@extends('layouts.master')
@section('title', $position->title)
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $position->title }}</h4>
                <h6>
                    <span class="dms-pill {{ $position->isOpen() ? 'published' : ($position->state === 'published' ? 'expired' : $position->state) }}">{{ $position->state_label }}</span>
                    @if ($position->item_number) &middot; Item No. {{ $position->item_number }} @endif
                    @if ($position->station) &middot; {{ $position->station->name }} @endif
                    @if ($position->office) &middot; {{ $position->office->name }} @endif
                    @if ($position->closing_date) &middot; Closes {{ $position->closing_date->format('M d, Y') }} @endif
                </h6>
            </div>
            <div class="page-btn d-flex flex-wrap gap-2">
                <a href="{{ route('hr.positions.index') }}" class="btn btn-cancel">Back</a>
                @can('edit job positions')
                    <a href="{{ route('hr.positions.edit', $position) }}" class="btn btn-primary">Edit</a>
                @endcan
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card"><div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-4">Station</dt><dd class="col-sm-8">{{ $position->station?->name ?: '—' }}</dd>
                        <dt class="col-sm-4">Office</dt><dd class="col-sm-8">{{ $position->office?->name ?: '—' }}</dd>
                        <dt class="col-sm-4">Salary Grade</dt><dd class="col-sm-8">{{ $position->salary_grade ?: '—' }}</dd>
                        <dt class="col-sm-4">Annual Salary</dt><dd class="col-sm-8">{{ $position->salary !== null ? number_format((float) $position->salary, 2) : '—' }}</dd>
                    </dl>
                    <h5>Job description</h5>
                    <div class="dms-prewrap mb-4">{{ $position->description }}</div>
                    <h5>Education</h5>
                    <div class="dms-prewrap mb-4">{{ $position->qualifications }}</div>
                    @foreach (['eligibility' => 'Eligibility', 'training' => 'Training', 'experience' => 'Experience', 'competency' => 'Competency'] as $field => $label)
                        @if ($position->{$field})
                            <h5>{{ $label }}</h5>
                            <div class="dms-prewrap mb-4">{{ $position->{$field} }}</div>
                        @endif
                    @endforeach
                </div></div>

                <div class="card" id="required-documents"><div class="card-body">
                    @can('edit job positions')
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('hr.positions.documents', $position) }}">
                            @csrf
                            @method('PUT')
                            @include('hr.positions._document-checklist', [
                                'checklistHeading' => 'Documents requested',
                                'checklistHelp' => 'These documents were selected when the position was created. Uncheck Include to remove one or more documents, or tick a document to add it, then save.',
                            ])
                            @if ($position->applications_count)
                                <p class="dms-muted small">Applicants who already applied will see this updated list the next time they open the application.</p>
                            @endif
                            <button type="submit" class="btn btn-submit">Save required documents</button>
                        </form>
                    @else
                        <h5 class="mb-3">Documents requested</h5>
                        <ul class="list-unstyled mb-0">
                            @forelse ($position->documentTypes as $type)
                                <li class="mb-2">
                                    <i class="fas fa-file-pdf text-danger me-1"></i> {{ $type->name }}
                                    <span class="dms-pill {{ $type->pivot->is_required ? 'warn' : 'draft' }}">{{ $type->pivot->is_required ? 'Required' : 'If any' }}</span>
                                </li>
                            @empty
                                <li class="dms-muted">No documents have been selected yet.</li>
                            @endforelse
                        </ul>
                    @endcan
                </div></div>
            </div>

            <div class="col-lg-4">
                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Publication</h5>
                    <p class="mb-2"><strong>Applications:</strong> {{ $position->applications_count }}</p>
                    <p class="mb-2"><strong>Submitted:</strong> {{ $position->submitted_applications_count }}</p>
                    <p class="mb-2"><strong>Created by:</strong> {{ $position->creator?->name ?? '—' }}</p>
                    <p class="mb-3"><strong>Published:</strong> {{ $position->published_at?->format('M d, Y h:i A') ?? 'Not published' }}</p>

                    @can('publish job positions')
                        @foreach ($transitions as $target)
                            <form method="POST" action="{{ route('hr.positions.state', $position) }}" class="mb-2"
                                  onsubmit="return confirm('Change this position to {{ $target }}?');">
                                @csrf
                                <input type="hidden" name="state" value="{{ $target }}">
                                <button type="submit" class="btn w-100 {{ $target === 'published' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    {{ match ($target) {
                                        'published' => $position->state === 'closed' ? 'Reopen and publish' : 'Publish',
                                        'closed' => 'Close to new applications',
                                        'archived' => 'Archive',
                                        default => 'Move back to draft',
                                    } }}
                                </button>
                            </form>
                        @endforeach
                    @endcan

                    @can('view applicants')
                        <a href="{{ route('hr.applicants.index', ['position' => $position->id]) }}" class="btn btn-outline-primary w-100 mt-2">View applicants</a>
                    @endcan
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@if (auth()->user()?->can('edit job positions'))
    @include('hr.positions._document-checklist-script')
@endif
@endsection
