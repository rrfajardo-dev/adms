<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\DocumentType;
use App\Models\JobApplication;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\PrivacyNotice;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DmsPermissionSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\PrivacyNoticeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApplicantDmsTest extends TestCase
{
    use RefreshDatabase;

    private Office $office;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();

        config(['dms.applicant_two_factor.enabled' => false]);

        $this->seed([
            DocumentTypeSeeder::class,
            PrivacyNoticeSeeder::class,
        ]);

        $this->office = Office::create(['name' => 'Regional Headquarters', 'code' => 'RHQ']);
        $this->station = Station::create(['name' => 'Camp Evangelista']);

        foreach ([
            'view user', 'create user', 'edit user', 'delete user',
            ...DmsPermissionSeeder::PERMISSIONS,
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('super admin', 'web')->givePermissionTo(Permission::all());
        Role::findOrCreate('user', 'web');
    }

    public function test_hr_personnel_can_sign_in_and_open_the_dms_dashboard(): void
    {
        $hr = $this->hrUser();

        $this->post('/login', [
            'email' => $hr->email,
            'password' => 'password',
        ])->assertRedirect('home');

        $this->get('/home')
            ->assertOk()
            ->assertSee('Recruitment Dashboard')
            ->assertSee('Registered Applicants');
    }

    public function test_hr_login_lands_on_home_when_the_session_intended_an_applicant_page(): void
    {
        $hr = $this->hrUser();

        $this->get('/applicant/personal-information')
            ->assertRedirect(route('applicant.login'));

        $this->post('/login', [
            'email' => $hr->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->get('/home')->assertOk();
    }

    public function test_hr_login_still_returns_to_the_hr_page_that_required_sign_in(): void
    {
        $hr = $this->hrUser();

        $this->get('/hr/stations')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $hr->email,
            'password' => 'password',
        ])->assertRedirect(url('/hr/stations'));
    }

    public function test_applicant_registration_requires_privacy_consent_and_stores_the_acceptance(): void
    {
        $notice = PrivacyNotice::current();

        $this->post('/applicant/register', [
            'email' => 'ana@example.com',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
            'notice_version' => $notice->version,
        ])->assertSessionHasErrors('consent');

        $this->assertDatabaseMissing('applicants', ['email' => 'ana@example.com']);

        $this->post('/applicant/register', [
            'email' => 'ana@example.com',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
            'consent' => '1',
            'notice_version' => $notice->version,
        ])->assertRedirect(route('applicant.dashboard'));

        $applicant = Applicant::where('email', 'ana@example.com')->first();
        $this->assertNotNull($applicant);
        $this->assertTrue(Hash::check('Password1', $applicant->password));
        $this->assertDatabaseHas('applicant_consents', [
            'applicant_id' => $applicant->id,
            'privacy_notice_id' => $notice->id,
            'notice_version' => $notice->version,
            'notice_hash' => $notice->content_hash,
        ]);
    }

    public function test_applicant_skips_two_factor_when_it_is_temporarily_disabled(): void
    {
        config(['dms.applicant_two_factor.enabled' => false]);

        $applicant = Applicant::create([
            'email' => 'nofa@example.com',
            'password' => 'Password1',
        ]);

        $this->post('/applicant/login', [
            'email' => $applicant->email,
            'password' => 'Password1',
        ])->assertRedirect(route('applicant.dashboard'));

        $this->get('/applicant/dashboard')->assertOk()->assertSee('Welcome');
        $this->get('/applicant/two-factor')->assertRedirect(route('applicant.dashboard'));
        $this->get('/applicant/settings')->assertOk()->assertDontSee('Google Authenticator is on');
    }

    public function test_applicant_must_complete_two_factor_setup_before_the_dashboard(): void
    {
        config(['dms.applicant_two_factor.enabled' => true]);

        $applicant = Applicant::create([
            'email' => 'twofa@example.com',
            'password' => 'Password1',
        ]);

        $this->post('/applicant/login', [
            'email' => $applicant->email,
            'password' => 'Password1',
        ])->assertRedirect(route('applicant.dashboard'));

        $this->get('/applicant/dashboard')->assertRedirect(route('applicant.2fa.intro'));

        $this->get('/applicant/two-factor/setup')->assertOk()->assertSee('Set up Google Authenticator');

        $applicant->refresh();
        $code = (new Google2FA)->getCurrentOtp($applicant->google2fa_secret);

        $this->post('/applicant/two-factor/confirm', ['code' => $code])
            ->assertOk()
            ->assertSee('Save these recovery codes now');

        $this->get('/applicant/dashboard')->assertOk()->assertSee('Welcome');
    }

    public function test_hr_can_publish_a_position_and_an_applicant_can_submit_documents(): void
    {
        Storage::fake(config('dms.documents.disk'));

        $hr = $this->hrUser();
        $letter = DocumentType::where('code', 'application_letter')->first();

        $this->actingAs($hr)->post('/hr/job-positions', [
            'title' => 'Administrative Aide',
            'item_number' => 'ADA-001',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-4',
            'description' => 'Provide administrative support to the office.',
            'qualifications' => 'College graduate.',
            'documents' => [
                $letter->id => ['include' => '1', 'required' => '1'],
            ],
        ])->assertRedirect();

        $position = JobPosition::where('title', 'Administrative Aide')->first();
        $this->assertSame(JobPosition::DRAFT, $position->state);

        $this->actingAs($hr)->post("/hr/job-positions/{$position->id}/state", [
            'state' => JobPosition::PUBLISHED,
        ])->assertRedirect();

        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/applicant/jobs')
            ->assertOk()
            ->assertSee('Administrative Aide');

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/jobs/{$position->id}/apply")
            ->assertRedirect();

        $application = JobApplication::where('applicant_id', $applicant->id)->first();
        $this->assertNotNull($application);

        $this->actingAs($applicant, 'applicant')
            ->put('/applicant/personal-information', [
                'fname' => 'Ana',
                'lname' => 'Reyes',
                'bdate' => '1998-04-12',
                'gender' => 'Female',
                'phone' => '09171234567',
                'email' => $applicant->email,
            ])->assertRedirect();

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/applications/{$application->id}/documents/{$letter->id}", [
                'file' => $this->pdfUpload('application-letter.pdf'),
            ])->assertRedirect();

        $document = ApplicantDocument::where('application_id', $application->id)->first();
        $this->assertNotNull($document);
        Storage::disk(config('dms.documents.disk'))->assertExists($document->path);

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/applications/{$application->id}/submit")
            ->assertRedirect();

        $this->assertNotNull($application->fresh()->submitted_at);

        $this->actingAs($hr)
            ->get("/hr/applicants/{$applicant->id}")
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('application-letter.pdf');

        $this->actingAs($hr)
            ->get("/hr/applicants/{$applicant->id}/documents/{$document->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_applicants_cannot_open_another_applicants_documents_or_hr_pages(): void
    {
        Storage::fake(config('dms.documents.disk'));

        $owner = $this->applicant('owner@example.com');
        $stranger = $this->applicant('stranger@example.com');
        $position = $this->publishedPosition();
        $type = $position->documentTypes()->first();

        $application = JobApplication::create([
            'applicant_id' => $owner->id,
            'job_position_id' => $position->id,
        ]);

        $this->actingAs($owner, 'applicant')->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
            'file' => $this->pdfUpload('owner.pdf'),
        ])->assertRedirect();

        $document = ApplicantDocument::first();

        $this->actingAs($stranger, 'applicant')
            ->get("/applicant/documents/{$document->id}")
            ->assertNotFound();

        $this->actingAs($stranger, 'applicant')
            ->get('/hr/applicants')
            ->assertRedirect(route('login'));

        $this->actingAs($stranger, 'applicant')
            ->get('/home')
            ->assertRedirect(route('login'));
    }

    public function test_an_applicant_can_apply_for_only_one_job_position(): void
    {
        $first = $this->publishedPosition();
        $second = $this->publishedPosition();
        $second->forceFill(['title' => 'Administrative Aide', 'item_number' => 'ADA-002'])->save();

        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/jobs/{$first->id}/apply")
            ->assertRedirect();

        $application = JobApplication::where('applicant_id', $applicant->id)->first();
        $this->assertNotNull($application);
        $this->assertSame($first->id, $application->job_position_id);

        $this->actingAs($applicant, 'applicant')
            ->get("/applicant/jobs/{$second->id}")
            ->assertOk()
            ->assertSee('You can apply for only one job position')
            ->assertDontSee('Apply for this position');

        $this->actingAs($applicant, 'applicant')
            ->from("/applicant/jobs/{$second->id}")
            ->post("/applicant/jobs/{$second->id}/apply")
            ->assertRedirect(route('applicant.applications.show', $application));

        $this->actingAs($applicant, 'applicant')
            ->get(route('applicant.applications.show', $application))
            ->assertOk()
            ->assertSee('You can apply for only one job position');

        $this->assertSame(1, JobApplication::where('applicant_id', $applicant->id)->count());

        $this->actingAs($applicant, 'applicant')
            ->delete("/applicant/applications/{$application->id}")
            ->assertRedirect(route('applicant.jobs.index'));

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/jobs/{$second->id}/apply")
            ->assertRedirect();

        $this->assertSame(1, JobApplication::where('applicant_id', $applicant->id)->count());
        $this->assertSame($second->id, JobApplication::where('applicant_id', $applicant->id)->value('job_position_id'));
    }

    public function test_closed_positions_are_hidden_and_cannot_receive_applications(): void
    {
        $position = $this->publishedPosition();
        $position->forceFill(['state' => JobPosition::CLOSED, 'closed_at' => now()])->save();

        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/applicant/jobs')
            ->assertOk()
            ->assertDontSee($position->title);

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/jobs/{$position->id}/apply")
            ->assertNotFound();
    }

    public function test_non_pdf_uploads_are_rejected(): void
    {
        $applicant = $this->applicant();
        $position = $this->publishedPosition();
        $type = $position->documentTypes()->first();
        $application = JobApplication::create([
            'applicant_id' => $applicant->id,
            'job_position_id' => $position->id,
        ]);

        $this->actingAs($applicant, 'applicant')
            ->from("/applicant/applications/{$application->id}")
            ->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
                'file' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('applicant_documents', 0);
    }

    public function test_hr_can_disable_and_reenable_an_applicant_account(): void
    {
        $hr = $this->hrUser();
        $applicant = $this->applicant('locked@example.com');

        $this->actingAs($hr)
            ->get('/hr/applicants')
            ->assertOk()
            ->assertSee('js-applicant-active', false)
            ->assertSee('Active');

        $this->actingAs($hr)
            ->put("/hr/applicants/{$applicant->id}/status", ['is_active' => '0'])
            ->assertRedirect();

        $this->assertFalse($applicant->fresh()->is_active);

        $this->post('/applicant/login', [
            'email' => $applicant->email,
            'password' => 'Password1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('applicant');

        $this->actingAs($applicant->fresh(), 'applicant')
            ->get('/applicant/dashboard')
            ->assertRedirect(route('applicant.login'));

        $this->assertGuest('applicant');

        $this->actingAs($hr)
            ->put("/hr/applicants/{$applicant->id}/status", ['is_active' => '1'])
            ->assertRedirect();

        $this->assertTrue($applicant->fresh()->is_active);

        $this->post('/applicant/login', [
            'email' => $applicant->email,
            'password' => 'Password1',
        ])->assertRedirect(route('applicant.dashboard'));
    }

    public function test_hr_without_disable_permission_cannot_change_applicant_account_status(): void
    {
        $viewer = User::factory()->create(['email' => 'viewer@example.com', 'password' => 'password']);
        $viewer->givePermissionTo('view applicants');
        $applicant = $this->applicant('viewer-target@example.com');

        $this->actingAs($viewer)
            ->get('/hr/applicants')
            ->assertOk()
            ->assertDontSee('js-applicant-active', false);

        $this->actingAs($viewer)
            ->put("/hr/applicants/{$applicant->id}/status", ['is_active' => '0'])
            ->assertForbidden();

        $this->assertTrue($applicant->fresh()->is_active);
    }

    private function hrUser(): User
    {
        $user = User::factory()->create([
            'email' => 'hr@example.com',
            'password' => 'password',
        ]);
        $user->assignRole('super admin');

        return $user;
    }

    private function applicant(string $email = 'applicant@example.com'): Applicant
    {
        $applicant = Applicant::create([
            'email' => $email,
            'password' => 'Password1',
            'is_active' => true,
        ]);
        $applicant->profile()->create(['email' => $email]);

        return $applicant;
    }

    private function publishedPosition(): JobPosition
    {
        $hr = User::factory()->create();
        $type = DocumentType::where('code', 'application_letter')->first();

        $position = JobPosition::create([
            'title' => 'Records Officer',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-11',
            'description' => 'Maintain official records.',
            'qualifications' => 'Relevant experience.',
            'created_by' => $hr->id,
        ]);
        $position->forceFill([
            'state' => JobPosition::PUBLISHED,
            'published_at' => now(),
        ])->save();
        $position->documentTypes()->sync([$type->id => ['is_required' => true]]);

        return $position->fresh('documentTypes');
    }

    private function pdfUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($path, "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<<>>\n%%EOF\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }
}
