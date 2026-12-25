<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Which audience the current request belongs to: the HR back office or the applicant portal.
 * Applicant URLs all start with /applicant; everything else is HR. This one place decides, so the
 * layout, the sidebar and the theme switcher can never disagree.
 */
class Portal
{
    public const HR = 'hr';
    public const APPLICANT = 'applicant';

    public static function current(): string
    {
        return request()->is('applicant', 'applicant/*') ? self::APPLICANT : self::HR;
    }

    public static function guard(?string $portal = null): string
    {
        return ($portal ?? self::current()) === self::APPLICANT ? 'applicant' : 'web';
    }

    public static function actor(?string $portal = null): ?Authenticatable
    {
        return auth()->guard(self::guard($portal))->user();
    }
}
