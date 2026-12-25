@extends('applicant.auth.frame')
@section('heading', 'Applicant Sign In')
@section('subheading', 'Sign in to apply and manage your documents')
@section('body')
    <form action="{{ route('applicant.login.store') }}" method="POST">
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
                <input id="password" type="password" class="pass-input" name="password" placeholder="Enter your password" required autocomplete="current-password">
                <span class="fas toggle-password fa-eye-slash"></span>
            </div>
            @error('password') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <div class="alreadyuser">
                <h4><a href="{{ route('applicant.password.request') }}" class="hover-a">Forgot Password?</a></h4>
            </div>
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Sign In</button>
        </div>
    </form>
    <div class="signinform text-center">
        <h4>New applicant? <a href="{{ route('applicant.register') }}" class="hover-a">Create an account</a></h4>
        <h4 class="mt-2"><a href="{{ route('login') }}" class="hover-a">HR personnel sign in</a></h4>
    </div>
@endsection
