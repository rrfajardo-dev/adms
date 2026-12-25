{{-- resources/views/auth/2fa-setup.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="login-wrapper">
    <div class="login-img">
        <img src="{{ asset('assets/img/login.jpg') }}?v={{ filemtime(public_path('assets/img/login.jpg')) }}" alt="Applicant Document Management System">
    </div>
    <div class="login-content">
        <div class="login-userset">
            <div class="login-logo">
                <img src="{{ asset('assets/img/logo.png') }}?v={{ filemtime(public_path('assets/img/logo.png')) }}" alt="Applicant Document Management System">
            </div>
            <div class="login-userheading">
                <h3>Set Up Two-Factor Authentication</h3>
                <h4>Scan the QR code with Google Authenticator</h4>
            </div>

            <div class="text-center mb-4">
                {!! $qrSvg !!}
            </div>

            <p class="text-muted mb-1 text-center">Can't scan? Enter this code manually:</p>
            <p class="fw-bold mb-4 text-center">{{ $secret }}</p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first('one_time_password') }}
                </div>
            @endif

            <form action="{{ route('2fa/enable') }}" method="POST">
                @csrf
                <div class="form-login">
                    <label>Verification Code</label>
                    <div class="form-addons">
                        <input type="text"
                               name="one_time_password"
                               placeholder="Enter 6-digit code"
                               maxlength="6"
                               autocomplete="one-time-code"
                               required
                               autofocus>
                    </div>
                </div>
                <div class="form-login">
                    <button type="submit" class="btn btn-login">Verify &amp; Enable</button>
                </div>
            </form>

        </div>
    </div>
</div>
@endsection