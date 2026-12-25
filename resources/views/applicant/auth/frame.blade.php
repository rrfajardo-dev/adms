{{-- Shared card for the applicant sign-in / registration / 2FA pages. Children fill: heading, subheading, body. --}}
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
                    <h3>@yield('heading')</h3>
                    <h4>@yield('subheading')</h4>
                </div>
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if (session('warning'))
                    <div class="alert alert-warning">{{ session('warning') }}</div>
                @endif
                @yield('body')
            </div>
        </div>
    </div>
@endsection
