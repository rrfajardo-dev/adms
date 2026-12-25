<?php

namespace App\Support;

/**
 * HR and applicant accounts share one browser session, including Laravel's url.intended value.
 * An applicant page saved there must not become the landing page after an HR sign-in.
 */
class HrLoginRedirect
{
    public static function target(): string
    {
        $intended = session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return route('home');
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: '';

        if ($path === '/applicant' || str_starts_with($path, '/applicant/')) {
            return route('home');
        }

        return $intended;
    }
}
