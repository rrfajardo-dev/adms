@extends('applicant.auth.frame')
@section('heading', 'Reset your password')
@section('subheading', 'Choose a new password for your applicant account')
@section('body')
    <form action="{{ route('applicant.password.update') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-login">
            <label for="email">Email</label>
            <div class="form-addons">
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                <img src="{{ asset('assets/img/icons/mail.svg') }}" alt="">
            </div>
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <label for="password">New Password</label>
            <div class="pass-group">
                <input id="password" type="password" class="pass-input" name="password" required autocomplete="new-password">
                <span class="fas toggle-password fa-eye-slash"></span>
            </div>
            @error('password') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <label for="password_confirmation">Confirm New Password</label>
            <div class="pass-group">
                <input id="password_confirmation" type="password" class="pass-input" name="password_confirmation" required autocomplete="new-password">
                <span class="fas toggle-password fa-eye-slash"></span>
            </div>
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Reset Password</button>
        </div>
    </form>
@endsection
