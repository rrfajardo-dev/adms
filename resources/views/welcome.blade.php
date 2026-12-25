@extends('layouts.app')
@section('content')
    <div class="login-wrapper dms-auth-wide">
        <div class="login-img">
            <img src="{{ asset('assets/img/login.jpg') }}?v={{ filemtime(public_path('assets/img/login.jpg')) }}" alt="Applicant Document Management System">
        </div>
        <div class="login-content">
            <div class="login-userset">
                <div class="login-logo">
                    <img src="{{ asset('assets/img/logo.png') }}?v={{ filemtime(public_path('assets/img/logo.png')) }}" alt="Applicant Document Management System">
                </div>
                <div class="login-userheading">
                    <h3>Welcome</h3>
                    <h4>{{ config('app.name') }}</h4>
                </div>

                <div class="dms-doc-card">
                    <h5 class="mb-1"><i class="fas fa-user-plus me-2"></i>Job applicants</h5>
                    <p class="dms-muted mb-3">Create an account, choose a position and upload your application documents.</p>
                    <a href="{{ route('applicant.login') }}" class="btn btn-login mb-2">Applicant Sign In</a>
                    <a href="{{ route('applicant.register') }}" class="btn btn-outline-primary w-100">Create an Applicant Account</a>
                </div>

                <div class="dms-doc-card">
                    <h5 class="mb-1"><i class="fas fa-user-shield me-2"></i>HR personnel</h5>
                    <p class="dms-muted mb-3">Manage job positions, applicants and their documents.</p>
                    <a href="{{ route('login') }}" class="btn btn-login">HR Sign In</a>
                </div>
            </div>
        </div>
    </div>
@endsection
