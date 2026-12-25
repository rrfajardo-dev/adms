@extends('applicant.auth.frame')
@section('heading', 'Enter your verification code')
@section('subheading', 'Open Google Authenticator and type the 6-digit code')
@section('body')
    <form action="{{ route('applicant.2fa.verify') }}" method="POST" autocomplete="off">
        @csrf
        <div class="form-login">
            <label for="code">Verification code</label>
            <div class="form-addons">
                <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="6-digit code" required autofocus>
            </div>
            @error('code') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Verify</button>
        </div>
    </form>

    <details class="mt-3" @if ($errors->has('recovery_code')) open @endif>
        <summary class="hover-a" style="cursor:pointer">Lost your phone? Use a recovery code</summary>
        <form action="{{ route('applicant.2fa.verify') }}" method="POST" autocomplete="off" class="mt-2">
            @csrf
            <div class="form-login">
                <label for="recovery_code">Recovery code</label>
                <div class="form-addons">
                    <input id="recovery_code" type="text" name="recovery_code" placeholder="XXXXX-XXXXX" maxlength="11" required>
                </div>
                @error('recovery_code') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-login">
                <button type="submit" class="btn btn-login">Use Recovery Code</button>
            </div>
        </form>
    </details>

    <form action="{{ route('applicant.logout') }}" method="POST" class="text-center mt-2">
        @csrf
        <button type="submit" class="btn btn-link hover-a">Sign out</button>
    </form>
@endsection
