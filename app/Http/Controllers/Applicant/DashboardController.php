<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\JobPosition;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $applicant = $request->user('applicant');
        $profile = $applicant->profileOrNew();

        $applications = $applicant->applications()
            ->with(['jobPosition.documentTypes', 'jobPosition.station', 'jobPosition.office', 'documents'])
            ->latest()
            ->get();

        return view('applicant.dashboard', [
            'applicant'       => $applicant,
            'profile'         => $profile,
            'applications'    => $applications,
            'documentCount'   => $applicant->documents()->count(),
            'openPositions'   => JobPosition::open()->count(),
        ]);
    }
}
