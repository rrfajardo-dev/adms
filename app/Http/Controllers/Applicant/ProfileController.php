<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\UpdateProfileRequest;
use App\Models\ApplicantProfile;
use App\Models\Barangay;
use App\Models\Region;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $applicant = $request->user('applicant');
        $profile = $applicant->profileOrNew();
        $barangayId = old('barangay_id', $profile->barangay_id);

        return view('applicant.profile', [
            'applicant' => $applicant,
            'profile'   => $profile,
            'genders'   => ApplicantProfile::GENDERS,
            'regions'   => Region::orderBy('name')->get(['id', 'name']),
            'location'  => [
                'region_id'           => old('region_id', $profile->region_id),
                'province_area'       => old('province_area', $profile->provinceAreaValue()),
                'locality'            => old('locality', $profile->localityValue()),
                'sub_municipality_id' => old('sub_municipality_id', $profile->sub_municipality_id),
                'barangay_id'         => $barangayId,
                'barangay_name'       => $barangayId ? Barangay::whereKey($barangayId)->value('name') : null,
            ],
        ]);
    }

    /** Always writes to the signed-in applicant's own profile; no id is accepted from the request. */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $applicant = $request->user('applicant');
        $applicant->profile()->updateOrCreate([], $request->profileAttributes());

        app(AuditLogger::class)->record(
            'profile.updated',
            "Updated personal information for {$applicant->email}",
            ['email' => $applicant->email],
            $applicant,
            $applicant->id,
            actor: $applicant,
        );

        return redirect()->route('applicant.profile')->with('success', 'Your personal information has been saved.');
    }
}
