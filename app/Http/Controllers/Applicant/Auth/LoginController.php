<?php

namespace App\Http\Controllers\Applicant\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureApplicantTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\Applicant;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('applicant.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        // Throttling is applied by the "applicant-login" rate limiter on the route.
        if (! Auth::guard('applicant')->attempt($credentials, $request->boolean('remember'))) {
            $failed = Applicant::where('email', $credentials['email'])->first();
            app(AuditLogger::class)->record(
                'applicant.login_failed',
                'Applicant sign-in failed',
                ['email' => $credentials['email']],
                $failed,
                $failed?->id,
                actorType: 'applicant',
                actorName: $credentials['email'],
                actorId: $failed?->id,
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        // New session id (prevents fixation) but keeps any HR session data intact.
        $request->session()->regenerate();
        $request->session()->forget(EnsureApplicantTwoFactor::SESSION_KEY);

        $applicant = Auth::guard('applicant')->user();

        if (! $applicant->is_active) {
            Auth::guard('applicant')->logout();
            $request->session()->forget(EnsureApplicantTwoFactor::SESSION_KEY);

            app(AuditLogger::class)->record(
                'applicant.login_failed',
                'Applicant sign-in failed because the account is disabled',
                ['email' => $applicant->email, 'reason' => 'disabled'],
                $applicant,
                $applicant->id,
                actor: $applicant,
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account has been disabled. Contact the hiring office if you need access.']);
        }

        $applicant->forceFill(['last_login_at' => now()])->save();

        app(AuditLogger::class)->record(
            'applicant.login',
            "Applicant {$applicant->email} signed in",
            ['email' => $applicant->email],
            $applicant,
            $applicant->id,
            actor: $applicant,
        );

        return redirect()->route('applicant.dashboard');
    }

    /**
     * Only the applicant guard is logged out, so an HR session open in the same browser survives
     * and, likewise, an HR logout does not end this one.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $applicant = Auth::guard('applicant')->user();

        if ($applicant) {
            app(AuditLogger::class)->record(
                'applicant.logout',
                "Applicant {$applicant->email} signed out",
                ['email' => $applicant->email],
                $applicant,
                $applicant->id,
                actor: $applicant,
            );
        }

        Auth::guard('applicant')->logout();

        $request->session()->forget(EnsureApplicantTwoFactor::SESSION_KEY);
        $request->session()->regenerateToken();

        return redirect()->route('applicant.login')->with('success', 'You have been signed out.');
    }
}
