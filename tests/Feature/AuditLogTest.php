<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\AuditLog;
use App\Models\DocumentType;
use App\Models\JobApplication;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DmsPermissionSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private Office $office;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();

        config(['dms.applicant_two_factor.enabled' => false]);

        $this->seed(DocumentTypeSeeder::class);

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

    public function test_applicant_upload_creates_document_uploaded_audit_row(): void
    {
        Storage::fake(config('dms.documents.disk'));

        [$applicant, $application, $type] = $this->readyApplication();

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
                'file' => $this->pdfUpload('application-letter.pdf'),
            ])
            ->assertRedirect();

        $document = ApplicantDocument::first();
        $this->assertNotNull($document);

        $log = AuditLog::where('event', 'document.uploaded')->first();
        $this->assertNotNull($log);
        $this->assertSame('applicant', $log->actor_type);
        $this->assertSame($applicant->id, $log->actor_id);
        $this->assertSame($applicant->id, $log->applicant_id);
        $this->assertSame($document->id, $log->properties['document_id']);
        $this->assertSame('application-letter.pdf', $log->properties['original_name']);
        $this->assertSafeProperties($log);
    }

    public function test_rejected_upload_does_not_create_a_success_audit_row(): void
    {
        Storage::fake(config('dms.documents.disk'));

        [$applicant, $application, $type] = $this->readyApplication();

        $this->actingAs($applicant, 'applicant')
            ->from("/applicant/applications/{$application->id}")
            ->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
                'file' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('audit_logs', ['event' => 'document.uploaded']);
        $this->assertDatabaseCount('applicant_documents', 0);
    }

    public function test_hr_preview_and_download_create_audit_rows(): void
    {
        Storage::fake(config('dms.documents.disk'));

        [$applicant, $application, $type] = $this->readyApplication();
        $hr = $this->hrUser();

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
                'file' => $this->pdfUpload('application-letter.pdf'),
            ])
            ->assertRedirect();

        $document = ApplicantDocument::first();

        $this->actingAs($hr, 'web')
            ->get("/hr/applicants/{$applicant->id}/documents/{$document->id}")
            ->assertOk();

        $preview = AuditLog::where('event', 'document.previewed')->first();
        $this->assertNotNull($preview);
        $this->assertSame('user', $preview->actor_type);
        $this->assertSame($hr->id, $preview->actor_id);
        $this->assertSafeProperties($preview);

        $this->actingAs($hr, 'web')
            ->get("/hr/applicants/{$applicant->id}/documents/{$document->id}/download")
            ->assertOk();

        $download = AuditLog::where('event', 'document.downloaded')->first();
        $this->assertNotNull($download);
        $this->assertSame($hr->id, $download->actor_id);
        $this->assertSafeProperties($download);
    }

    public function test_applicant_cannot_open_hr_audit_logs(): void
    {
        $applicant = $this->applicant();

        $this->actingAs($applicant, 'applicant')
            ->get('/hr/audit-logs')
            ->assertRedirect(route('login'));
    }

    public function test_staff_without_view_audit_logs_gets_403(): void
    {
        $staff = User::factory()->create([
            'email' => 'staff@example.com',
            'password' => 'password',
        ]);
        $staff->assignRole('user');
        $staff->givePermissionTo('view applicants');

        $this->actingAs($staff)
            ->get('/hr/audit-logs')
            ->assertForbidden();
    }

    public function test_audit_logs_can_be_disabled_with_the_environment_switch(): void
    {
        config(['dms.audit_logs.enabled' => false]);

        Storage::fake(config('dms.documents.disk'));

        [$applicant, $application, $type] = $this->readyApplication();
        $hr = $this->hrUser();

        $this->actingAs($applicant, 'applicant')
            ->post("/applicant/applications/{$application->id}/documents/{$type->id}", [
                'file' => $this->pdfUpload('application-letter.pdf'),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('audit_logs', 0);

        $this->actingAs($hr, 'web')
            ->get('/hr/audit-logs')
            ->assertNotFound();

        $this->actingAs($hr, 'web')
            ->get("/hr/applicants/{$applicant->id}")
            ->assertOk()
            ->assertDontSee('Recent audit events');
    }

    public function test_super_admin_can_search_audit_logs(): void
    {
        $hr = $this->hrUser();

        AuditLog::create([
            'actor_type'  => 'user',
            'actor_id'    => $hr->id,
            'actor_name'  => $hr->email,
            'event'       => 'document.previewed',
            'description' => 'Previewed Application Letter',
            'properties'  => ['original_name' => 'letter.pdf'],
        ]);

        $this->actingAs($hr)
            ->get('/hr/audit-logs?event=document.previewed')
            ->assertOk()
            ->assertSee('document.previewed')
            ->assertSee('Previewed Application Letter');
    }

    private function assertSafeProperties(AuditLog $log): void
    {
        $encoded = json_encode($log->properties ?? []);

        foreach (['path', 'stored_name', 'password', 'checksum'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $encoded);
            $this->assertArrayNotHasKey($forbidden, $log->properties ?? []);
        }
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

    /** @return array{0: Applicant, 1: JobApplication, 2: DocumentType} */
    private function readyApplication(): array
    {
        $applicant = $this->applicant();
        $type = DocumentType::where('code', 'application_letter')->first();
        $hr = User::factory()->create();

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

        $application = JobApplication::create([
            'applicant_id' => $applicant->id,
            'job_position_id' => $position->id,
        ]);

        return [$applicant, $application, $type];
    }

    private function pdfUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($path, "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<<>>\n%%EOF\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }
}
