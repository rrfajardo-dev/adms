<?php
// app/Http/Middleware/EnsureTwoFactorVerified.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next)
    {
        // Global .env kill switch — when false, 2FA is skipped entirely.
        if (!config('google2fa.enabled')) {
            return $next($request);
        }

        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Not enrolled yet — force them to the setup page. This is the mandatory part.
        if (!$user->google2fa_enabled) {
            return redirect()->route('2fa/setup');
        }

        // Enrolled, but hasn't verified this session yet — send to challenge screen.
        if (!session('google2fa_verified')) {
            return redirect()->route('2fa/verify');
        }

        return $next($request);
    }
}