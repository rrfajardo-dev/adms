<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps applicants out of the portal until they have set up Google Authenticator, and (on later
 * logins) until they have passed the one-time-password challenge. Independent from the HR "2fa" middleware.
 */
class EnsureApplicantTwoFactor
{
    public const SESSION_KEY = 'applicant_two_factor_verified';

    public function handle(Request $request, Closure $next): Response
    {
        $applicant = $request->user('applicant');

        if (! $applicant) {
            return redirect()->route('applicant.login');
        }

        if (! config('dms.applicant_two_factor.enabled')) {
            return $next($request);
        }

        if (! $applicant->hasTwoFactorEnabled()) {
            return redirect()->route('applicant.2fa.intro');
        }

        // The session flag is bound to the applicant id so it cannot be reused by another account.
        if ($request->session()->get(self::SESSION_KEY) !== $applicant->id) {
            return redirect()->route('applicant.2fa.challenge');
        }

        return $next($request);
    }
}
