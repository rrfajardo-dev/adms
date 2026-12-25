<?php

namespace App\View\Composers;

use App\Support\Portal;
use Illuminate\View\View;

/**
 * Feeds layouts.master with everything that differs between the HR back office and the applicant portal
 * (signed-in person, header links, logout, theme endpoint), so the layout itself has no guard logic.
 */
class PortalComposer
{
    public function compose(View $view): void
    {
        $portal = Portal::current();
        $actor = Portal::actor($portal);

        $data = $portal === Portal::APPLICANT
            ? [
                'homeUrl'      => route('applicant.dashboard'),
                'profileUrl'   => route('applicant.profile'),
                'profileLabel' => 'Personal Information',
                'settingsUrl'  => route('applicant.settings'),
                'logoutUrl'    => route('applicant.logout'),
                'logoutIsPost' => true,
                'themeUrl'     => route('applicant.theme'),
                'avatarUrl'    => asset('assets/img/profiles/Default.png'),
                'displayName'  => $actor?->display_name ?? 'Applicant',
                'roleLabel'    => 'Applicant',
            ]
            : [
                'homeUrl'      => route('home'),
                'profileUrl'   => route('profile'),
                'profileLabel' => 'My Profile',
                'settingsUrl'  => route('profile'),
                'logoutUrl'    => route('logout'),
                'logoutIsPost' => false,
                'themeUrl'     => route('profile/theme'),
                'avatarUrl'    => $actor?->avatar_url ?? asset('assets/img/profiles/Default.png'),
                'displayName'  => $actor?->display_name ?? 'Guest',
                'roleLabel'    => $actor?->role_label ?? '',
            ];

        $view->with($data + ['portal' => $portal, 'actor' => $actor]);
    }
}
