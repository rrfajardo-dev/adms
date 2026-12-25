{{-- resources/views/auth/2fa-verify.blade.php --}}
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
                <h3>Enter Verification Code</h3>
                <h4>Open Google Authenticator to get your code</h4>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first('one_time_password') }}
                </div>
            @endif

            <form action="{{ route('2fa/verify.post') }}" method="POST">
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
                    <button type="submit" class="btn btn-login">Verify</button>
                </div>
            </form>

        </div>
    </div>
</div>
@endsection