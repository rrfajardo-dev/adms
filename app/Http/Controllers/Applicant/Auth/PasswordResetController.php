<?php

namespace App\Http\Controllers\Applicant\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/** Applicant password reset. Uses the dedicated "applicants" broker and token table. */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('applicant.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::broker('applicants')->sendResetLink(['email' => mb_strtolower(trim($request->input('email')))]);

        // Same answer whether or not the address exists, so the form cannot be used to find accounts.
        return back()->with('success', 'If that email address is registered, a password reset link has been sent.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('applicant.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker('applicants')->reset(
            [
                'email'                 => mb_strtolower(trim($request->input('email'))),
                'password'              => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token'                 => $request->input('token'),
            ],
            function ($applicant, string $password) {
                $applicant->forceFill([
                    'password'       => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($applicant));
            }
        );

        // A reset never skips two-factor authentication: signing in still requires the code.
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('applicant.login')->with('success', 'Your password has been reset. Please sign in.')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
