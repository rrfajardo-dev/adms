<?php

namespace App\Http\Controllers\Applicant\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureApplicantTwoFactor;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    /** Page 1 after the first login: what 2FA is and how to install Google Authenticator. */
    public function intro(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWhenDisabled()) {
            return $redirect;
        }

        if ($request->user('applicant')->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.dashboard');
        }

        return view('applicant.auth.two-factor-intro');
    }

    /** Page 2: QR code, manual key and the verification form. */
    public function setup(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWhenDisabled()) {
            return $redirect;
        }

        $applicant = $request->user('applicant');

        if ($applicant->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.dashboard');
        }

        $secret = $this->twoFactor->beginSetup($applicant);

        return view('applicant.auth.two-factor-setup', [
            'qrSvg'     => $this->twoFactor->qrCodeSvg($applicant, $secret),
            'manualKey' => $this->twoFactor->formatSecret($secret),
        ]);
    }

    /** Activates 2FA once a valid code from the app has been entered, then shows the recovery codes once. */
    public function confirm(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWhenDisabled()) {
            return $redirect;
        }

        $applicant = $request->user('applicant');

        if ($applicant->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.dashboard');
        }

        $request->validate(['code' => ['required', 'string']]);

        if (! $this->twoFactor->verify($applicant, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is not valid. Check the code in Google Authenticator and try again.']);
        }

        $this->twoFactor->enable($applicant);
        $codes = $this->twoFactor->generateRecoveryCodes($applicant);

        $request->session()->put(EnsureApplicantTwoFactor::SESSION_KEY, $applicant->id);
        $request->session()->regenerate();

        // Rendered directly (not flashed to the session) so the codes are not stored anywhere readable.
        return view('applicant.auth.recovery-codes', ['codes' => $codes, 'context' => 'setup']);
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWhenDisabled()) {
            return $redirect;
        }

        $applicant = $request->user('applicant');

        if (! $applicant->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.2fa.intro');
        }

        if ($request->session()->get(EnsureApplicantTwoFactor::SESSION_KEY) === $applicant->id) {
            return redirect()->route('applicant.dashboard');
        }

        return view('applicant.auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectWhenDisabled()) {
            return $redirect;
        }

        $applicant = $request->user('applicant');

        if (! $applicant->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.2fa.intro');
        }

        $request->validate([
            'code'          => ['nullable', 'string', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'required_without:code'],
        ]);

        if ($request->filled('recovery_code')) {
            if (! $this->twoFactor->consumeRecoveryCode($applicant, $request->input('recovery_code'))) {
                return back()->withErrors(['recovery_code' => 'That recovery code is not valid or was already used.']);
            }

            $remaining = $this->twoFactor->remainingRecoveryCodes($applicant);
            $request->session()->flash('warning', "Recovery code accepted. You have {$remaining} recovery code(s) left; you can create new ones in Account Settings.");
        } elseif (! $this->twoFactor->verify($applicant, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is not valid or has expired.']);
        }

        $request->session()->put(EnsureApplicantTwoFactor::SESSION_KEY, $applicant->id);
        $request->session()->regenerate();

        return redirect()->route('applicant.dashboard');
    }

    private function redirectWhenDisabled(): ?RedirectResponse
    {
        if (config('dms.applicant_two_factor.enabled')) {
            return null;
        }

        return redirect()->route('applicant.dashboard');
    }
}
