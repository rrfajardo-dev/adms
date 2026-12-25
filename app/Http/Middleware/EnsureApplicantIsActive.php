<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out an applicant whose account HR has disabled, including an already open session. */
class EnsureApplicantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $applicant = $request->user('applicant');

        if ($applicant && ! $applicant->is_active) {
            Auth::guard('applicant')->logout();
            $request->session()->forget(EnsureApplicantTwoFactor::SESSION_KEY);
            $request->session()->regenerateToken();

            return redirect()->route('applicant.login')
                ->withErrors(['email' => 'This account has been disabled. Contact the hiring office if you need access.']);
        }

        return $next($request);
    }
}
