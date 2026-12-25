@extends('applicant.auth.frame')
@section('heading', 'Forgot your password?')
@section('subheading', 'We will email you a link to reset it')
@section('body')
    <form action="{{ route('applicant.password.email') }}" method="POST">
        @csrf
        <div class="form-login">
            <label for="email">Email</label>
            <div class="form-addons">
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" required autofocus>
                <img src="{{ asset('assets/img/icons/mail.svg') }}" alt="">
            </div>
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Send Reset Link</button>
        </div>
    </form>
    <div class="signinform text-center">
        <h4><a href="{{ route('applicant.login') }}" class="hover-a">Back to sign in</a></h4>
    </div>
@endsection
