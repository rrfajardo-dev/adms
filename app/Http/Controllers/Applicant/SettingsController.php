<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureApplicantTwoFactor;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function edit(Request $request): View
    {
        $applicant = $request->user('applicant');

        return view('applicant.settings', [
            'applicant'      => $applicant,
            'themes'         => config('dms.themes'),
            'recoveryLeft'   => $this->twoFactor->remainingRecoveryCodes($applicant),
            'twoFactorOn'    => (bool) config('dms.applicant_two_factor.enabled'),
        ]);
    }

    /** Saved from the settings page and from the header theme switcher (background request). */
    public function updateTheme(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['theme' => ['required', Rule::in(config('dms.themes'))]]);

        $request->user('applicant')->update(['theme_preference' => $validated['theme']]);

        return $request->expectsJson()
            ? response()->json(['theme' => $validated['theme']])
            : back()->with('success', 'Theme updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:applicant'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        $request->user('applicant')->update(['password' => $validated['password']]);

        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }

    /** New recovery codes (the old ones stop working). Requires the password and shows the codes once. */
    public function regenerateRecoveryCodes(Request $request): View|RedirectResponse
    {
        if (! config('dms.applicant_two_factor.enabled')) {
            return redirect()->route('applicant.settings')->with('error', 'Two-factor authentication is temporarily disabled.');
        }

        $request->validate(['current_password' => ['required', 'current_password:applicant']]);

        return view('applicant.auth.recovery-codes', [
            'codes'   => $this->twoFactor->generateRecoveryCodes($request->user('applicant')),
            'context' => 'regenerated',
        ]);
    }

    /** Switches to a new phone/authenticator: needs the password and a valid current code, then re-enrols. */
    public function resetAuthenticator(Request $request): RedirectResponse
    {
        if (! config('dms.applicant_two_factor.enabled')) {
            return redirect()->route('applicant.settings')->with('error', 'Two-factor authentication is temporarily disabled.');
        }

        $applicant = $request->user('applicant');

        $request->validate([
            'current_password' => ['required', 'current_password:applicant'],
            'code'             => ['required', 'string'],
        ]);

        if (! $this->twoFactor->verify($applicant, $request->input('code'))) {
            return back()->withInput($request->only('_form'))->withErrors(['code' => 'That code is not valid or has expired.']);
        }

        $this->twoFactor->reset($applicant);
        $request->session()->forget(EnsureApplicantTwoFactor::SESSION_KEY);

        return redirect()->route('applicant.2fa.setup');
    }
}
