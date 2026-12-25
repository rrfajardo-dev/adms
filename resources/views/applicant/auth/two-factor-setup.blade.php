@extends('applicant.auth.frame')
@section('heading', 'Set up Google Authenticator')
@section('subheading', 'Scan the QR code, then enter the code it shows')
@section('body')
    <div class="text-center mb-3">
        <div class="d-inline-block p-2 bg-white border rounded">{!! $qrSvg !!}</div>
    </div>

    <p class="text-center mb-1 dms-muted">Can't scan the code? In the app choose <em>Enter a setup key</em> and type:</p>
    <p class="text-center mb-3"><code class="fs-5 user-select-all" style="letter-spacing:1px">{{ $manualKey }}</code></p>
    <p class="text-center small dms-muted">Account: {{ auth('applicant')->user()->email }} &middot; Type of key: time-based</p>

    <form action="{{ route('applicant.2fa.confirm') }}" method="POST" autocomplete="off">
        @csrf
        <div class="form-login">
            <label for="code">Verification code</label>
            <div class="form-addons">
                <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="6-digit code" required autofocus>
            </div>
            @error('code') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Verify &amp; Turn On</button>
        </div>
    </form>
@endsection
