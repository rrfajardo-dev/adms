<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\JobPosition;
use App\Services\AuditLogger;
use App\Support\ApplicantProfileExcelExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApplicantController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $positionId = $request->integer('position') ?: null;

        $applicants = Applicant::query()
            ->with(['profile', 'applications.jobPosition'])
            ->withCount(['documents', 'applications'])
            ->when($positionId, fn ($q) => $q->whereHas('applications', fn ($q) => $q->where('job_position_id', $positionId)))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';

                $q->where(fn ($q) => $q
                    ->where('email', 'like', $like)
                    ->orWhereHas('profile', fn ($q) => $q
                        ->where('fname', 'like', $like)
                        ->orWhere('mname', 'like', $like)
                        ->orWhere('lname', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('muni', 'like', $like)
                        ->orWhere('province', 'like', $like)
                        ->orWhereHas('region', fn ($q) => $q->where('name', 'like', $like))
                        ->orWhereHas('barangay', fn ($q) => $q->where('name', 'like', $like))
                        ->orWhere('educ', 'like', $like)
                        ->orWhere('eligibility', 'like', $like)
                        ->orWhereRaw("concat_ws(' ', fname, mname, lname) like ?", [$like])
                        ->orWhereRaw("concat_ws(' ', fname, lname) like ?", [$like])));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('hr.applicants.index', [
            'applicants' => $applicants,
            'search'     => $search,
            'positionId' => $positionId,
            'positions'  => JobPosition::orderBy('title')->get(['id', 'title', 'state']),
        ]);
    }

    /** Downloads every applicant profile as an Excel workbook, including applicants with an empty profile. */
    public function export(ApplicantProfileExcelExport $export): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'adms-xlsx-');
        $export->writeTo($path);

        app(AuditLogger::class)->record(
            'applicant.exported',
            'Exported applicant profiles to Excel',
            ['filename' => $export->filename()],
        );

        return response()
            ->download($path, $export->filename(), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /** Enable or disable an applicant account. Disabled applicants cannot sign in. */
    public function updateStatus(Request $request, Applicant $applicant): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');

        $wasActive = (bool) $applicant->is_active;

        $applicant->forceFill([
            'is_active'      => $active,
            'remember_token' => $active ? $applicant->remember_token : null,
        ])->save();

        $name = $applicant->display_name;

        app(AuditLogger::class)->record(
            $active ? 'applicant.enabled' : 'applicant.disabled',
            $active ? "Enabled applicant account {$name}" : "Disabled applicant account {$name}",
            ['old_status' => $wasActive ? 'active' : 'disabled', 'new_status' => $active ? 'active' : 'disabled'],
            $applicant,
            $applicant->id,
        );

        return back()->with('success', $active
            ? "{$name} can sign in again."
            : "{$name} can no longer sign in.");
    }

    public function show(Request $request, Applicant $applicant): View
    {
        $applicant->load([
            'profile.region',
            'profile.provinceRecord',
            'profile.specialArea',
            'profile.municipality',
            'profile.city',
            'profile.subMunicipality',
            'profile.barangay',
            'consents.privacyNotice',
            'applications' => fn ($q) => $q->with(['jobPosition.documentTypes', 'jobPosition.station', 'jobPosition.office', 'documents.documentType'])->latest(),
        ]);

        $selected = $applicant->applications->firstWhere('id', $request->integer('application')) ?? $applicant->applications->first();
        $profile = $applicant->profileOrNew();
        $profile->load(['region', 'provinceRecord', 'specialArea', 'municipality', 'city', 'subMunicipality', 'barangay']);

        app(AuditLogger::class)->record(
            'applicant.previewed',
            "Opened applicant profile {$applicant->display_name}",
            ['email' => $applicant->email],
            $applicant,
            $applicant->id,
            $selected?->id,
        );

        $canAudit = config('dms.audit_logs.enabled') && $request->user()->can('view audit logs');
        $auditLogs = $canAudit
            ? \App\Models\AuditLog::query()->where('applicant_id', $applicant->id)->latest('id')->limit(10)->get()
            : collect();

        return view('hr.applicants.show', [
            'applicant'   => $applicant,
            'profile'     => $profile,
            'selected'    => $selected,
            'previewId'   => $request->integer('preview') ?: null,
            'canViewDocs' => (bool) $request->user()->can('view applicant documents'),
            'canDownload' => (bool) $request->user()->can('download applicant documents'),
            'canConsent'  => (bool) $request->user()->can('view applicant consents'),
            'auditLogs'   => $auditLogs,
            'canAudit'    => $canAudit,
        ]);
    }
}
