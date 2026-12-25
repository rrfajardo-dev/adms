<?php

namespace App\Http\Controllers\Applicant\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\RegisterApplicantRequest;
use App\Models\Applicant;
use App\Models\PrivacyNotice;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('applicant.auth.register', ['notice' => PrivacyNotice::current()]);
    }

    public function store(RegisterApplicantRequest $request): RedirectResponse
    {
        $notice = PrivacyNotice::current();

        $applicant = DB::transaction(function () use ($request, $notice) {
            $applicant = Applicant::create([
                'email'    => $request->validated('email'),
                'password' => $request->validated('password'),
            ]);

            $applicant->profile()->create(['email' => $applicant->email]);

            // The acceptance record: who, when, which version, and a hash of the exact text shown.
            $applicant->consents()->create([
                'privacy_notice_id' => $notice->id,
                'notice_version'    => $notice->version,
                'notice_hash'       => PrivacyNotice::hashFor($notice->content),
                'accepted_at'       => now(),
                'ip_address'        => $request->ip(),
                'user_agent'        => mb_substr((string) $request->userAgent(), 0, 255),
            ]);

            return $applicant;
        });

        Auth::guard('applicant')->login($applicant);
        $request->session()->regenerate();
        $applicant->forceFill(['last_login_at' => now()])->save();

        $audit = app(AuditLogger::class);
        $audit->record(
            'applicant.registered',
            "Applicant {$applicant->email} registered",
            ['email' => $applicant->email],
            $applicant,
            $applicant->id,
            actor: $applicant,
        );
        $audit->record(
            'privacy.consent_accepted',
            "Accepted privacy notice version {$notice->version}",
            ['notice_version' => $notice->version, 'privacy_notice_id' => $notice->id],
            $applicant,
            $applicant->id,
            actor: $applicant,
        );

        return redirect()->route(
            config('dms.applicant_two_factor.enabled') ? 'applicant.2fa.intro' : 'applicant.dashboard'
        );
    }

    /** Public, read-only copy of the current Privacy Notice. */
    public function privacy(Request $request): View
    {
        return view('applicant.auth.privacy', ['notice' => PrivacyNotice::current()]);
    }
}
