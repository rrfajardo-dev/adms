@extends('applicant.auth.frame')
@section('heading', 'Create an Applicant Account')
@section('subheading', 'Register to apply for available positions')
@section('body')
    @if (! $notice)
        <div class="alert alert-warning">Registration is temporarily unavailable. Please try again later.</div>
    @else
        <form action="{{ route('applicant.register.store') }}" method="POST" novalidate>
            @csrf
            <div class="form-login">
                <label for="email">Email</label>
                <div class="form-addons">
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" required autofocus autocomplete="email">
                    <img src="{{ asset('assets/img/icons/mail.svg') }}" alt="">
                </div>
                @error('email') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-login">
                <label for="password">Password</label>
                <div class="pass-group">
                    <input id="password" type="password" class="pass-input" name="password" placeholder="At least 8 characters, with letters and numbers" required autocomplete="new-password">
                    <span class="fas toggle-password fa-eye-slash"></span>
                </div>
                @error('password') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-login">
                <label for="password_confirmation">Confirm Password</label>
                <div class="pass-group">
                    <input id="password_confirmation" type="password" class="pass-input" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password">
                    <span class="fas toggle-password fa-eye-slash"></span>
                </div>
            </div>

            <div class="form-login">
                <label>{{ $notice->title }} <small class="dms-muted">(version {{ $notice->version }})</small></label>
                <div class="dms-privacy-box dms-prewrap" tabindex="0" aria-label="Privacy notice">{{ $notice->content }}</div>
                <input type="hidden" name="notice_version" value="{{ $notice->version }}">
            </div>
            <div class="form-login">
                <label class="dms-consent-toggle" for="consent">
                    <input class="dms-consent-input" type="checkbox" name="consent" id="consent" value="1" required @checked(old('consent'))>
                    <span class="dms-consent-box" aria-hidden="true"></span>
                    <span class="dms-consent-text">I have read and understood the Privacy Notice, and I consent to the processing of my personal information as described in it.</span>
                </label>
                @error('consent') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
            </div>

            <div class="form-login">
                <button type="submit" class="btn btn-login">Register</button>
            </div>
        </form>
    @endif
    <div class="signinform text-center">
        <h4>Already have an account? <a href="{{ route('applicant.login') }}" class="hover-a">Sign In</a></h4>
    </div>
@endsection
