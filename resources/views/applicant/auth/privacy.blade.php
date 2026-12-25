@extends('applicant.auth.frame')
@section('heading', $notice?->title ?? 'Privacy Notice')
@section('subheading', $notice ? 'Version ' . $notice->version : '')
@section('body')
    @if ($notice)
        <div class="dms-prewrap mb-3">{{ $notice->content }}</div>
    @else
        <p class="dms-muted">No Privacy Notice has been published yet.</p>
    @endif
    <a href="{{ url()->previous() === url()->current() ? route('applicant.register') : url()->previous() }}" class="btn btn-login">Back</a>
@endsection
