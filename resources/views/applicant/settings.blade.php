@extends('layouts.master')
@section('title', 'Account Settings')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Account Settings</h4>
                <h6>{{ $twoFactorOn ? 'Theme, password and two-factor authentication' : 'Theme and password' }}</h6>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Account</h5>
                    <div class="form-group"><label>Sign-in email</label><input type="text" value="{{ $applicant->email }}" readonly tabindex="-1"></div>

                    <form method="POST" action="{{ route('applicant.theme') }}">
                        @csrf
                        <div class="form-group">
                            <label for="theme">Theme</label>
                            <select id="theme" name="theme" class="form-control">
                                @foreach ($themes as $theme)
                                    <option value="{{ $theme }}" @selected($applicant->theme_preference === $theme)>{{ $theme === 'dark' ? 'Dark Mode' : 'Light Mode' }}</option>
                                @endforeach
                            </select>
                            @error('theme') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                        <button class="btn btn-submit" type="submit">Save theme</button>
                    </form>
                </div></div>

                <div class="card"><div class="card-body">
                    <h5 class="mb-3">Change password</h5>
                    <form method="POST" action="{{ route('applicant.settings.password') }}" autocomplete="off">
                        @csrf @method('PUT')
                        <input type="hidden" name="_form" value="password">
                        <div class="form-group"><label for="current_password">Current password</label>
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                            @if (old('_form') === 'password') @error('current_password') <small class="text-danger">{{ $message }}</small> @enderror @endif</div>
                        <div class="form-group"><label for="password">New password</label>
                            <input id="password" type="password" name="password" autocomplete="new-password" required>
                            @if (old('_form') === 'password') @error('password') <small class="text-danger">{{ $message }}</small> @enderror @endif</div>
                        <div class="form-group"><label for="password_confirmation">Confirm new password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
                        <button class="btn btn-submit" type="submit">Change password</button>
                    </form>
                </div></div>
            </div>

            @if ($twoFactorOn)
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h5 class="mb-1">Two-factor authentication</h5>
                    <p class="mb-3">
                        <span class="dms-pill ok"><i class="fas fa-shield-alt me-1"></i>Google Authenticator is on</span>
                        <span class="small dms-muted ms-2">since {{ $applicant->google2fa_confirmed_at?->format('M d, Y') }}</span>
                    </p>

                    <h6>Recovery codes</h6>
                    <p class="small dms-muted">You have <strong>{{ $recoveryLeft }}</strong> unused recovery code(s). Creating new codes invalidates the old ones.</p>
                    <form method="POST" action="{{ route('applicant.settings.recovery-codes') }}" class="mb-4">
                        @csrf
                        <input type="hidden" name="_form" value="codes">
                        <div class="form-group"><label for="rc_password">Confirm your password</label>
                            <input id="rc_password" type="password" name="current_password" required autocomplete="current-password">
                            @if (old('_form') === 'codes') @error('current_password') <small class="text-danger">{{ $message }}</small> @enderror @endif</div>
                        <button class="btn btn-outline-primary" type="submit"><i class="fas fa-key me-1"></i>Generate new recovery codes</button>
                    </form>

                    <h6 class="pt-3 border-top">Use a new phone</h6>
                    <p class="small dms-muted">Enter your password and a current code from the old authenticator to set up a new one.</p>
                    <form method="POST" action="{{ route('applicant.settings.reset-authenticator') }}" autocomplete="off">
                        @csrf
                        <input type="hidden" name="_form" value="reset">
                        <div class="form-group"><label for="ra_password">Password</label>
                            <input id="ra_password" type="password" name="current_password" required autocomplete="current-password">
                            @if (old('_form') === 'reset') @error('current_password') <small class="text-danger">{{ $message }}</small> @enderror @endif</div>
                        <div class="form-group"><label for="ra_code">Current authenticator code</label>
                            <input id="ra_code" type="text" name="code" inputmode="numeric" maxlength="7" required>
                            @if (old('_form') === 'reset') @error('code') <small class="text-danger">{{ $message }}</small> @enderror @endif</div>
                        <button class="btn btn-outline-danger" type="submit"><i class="fas fa-mobile-alt me-1"></i>Reset authenticator</button>
                    </form>
                </div></div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
