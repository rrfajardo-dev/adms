@extends('applicant.auth.frame')
@section('heading', 'Secure your account')
@section('subheading', 'Two-factor authentication is required before you can continue')
@section('body')
    <p>Your account holds personal information and confidential documents. Two-factor authentication (2FA) protects them by asking for a
        short code from your phone in addition to your password, so a stolen password alone cannot open your account.</p>

    <h5 class="mt-3">How to set it up</h5>
    <ol class="dms-steps">
        <li>
            <strong>Install Google Authenticator</strong> on your phone.
            <div class="mt-1">
                <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary me-1"><i class="fab fa-android me-1"></i>Android (Google Play)</a>
                <a href="https://apps.apple.com/app/google-authenticator/id388497605" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fab fa-apple me-1"></i>iPhone / iPad (App Store)</a>
            </div>
        </li>
        <li><strong>Scan the QR code</strong> we show you next (or type the setup key by hand).</li>
        <li><strong>Enter the 6-digit code</strong> the app displays to confirm. You will then receive one-time recovery codes: keep them somewhere safe.</li>
    </ol>

    <div class="form-login mt-3">
        <a href="{{ route('applicant.2fa.setup') }}" class="btn btn-login">Set up Google Authenticator</a>
    </div>
    <form action="{{ route('applicant.logout') }}" method="POST" class="text-center">
        @csrf
        <button type="submit" class="btn btn-link hover-a">Sign out</button>
    </form>
@endsection
