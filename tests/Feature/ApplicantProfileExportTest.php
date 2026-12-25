<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Barangay;
use App\Models\City;
use App\Models\JobApplication;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\Region;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DmsPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class ApplicantProfileExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'view user', 'create user', 'edit user', 'delete user',
            ...DmsPermissionSeeder::PERMISSIONS,
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('super admin', 'web')->givePermissionTo(Permission::all());
        Role::findOrCreate('user', 'web');
    }

    public function test_hr_can_export_every_applicant_profile_to_excel(): void
    {
        $region = Region::create(['code' => '1000000000', 'name' => 'Region X (Northern Mindanao)']);
        $city = City::create(['region_id' => $region->id, 'code' => '1043050000', 'name' => 'City of Cagayan De Oro']);
        $barangay = Barangay::create(['city_id' => $city->id, 'code' => '1043050001', 'name' => 'Carmen']);

        $complete = Applicant::create(['email' => 'ana@example.com', 'password' => 'Password1']);
        $complete->profile()->create([
            'fname' => 'Ana',
            'mname' => 'Lopez',
            'lname' => 'Reyes',
            'qual' => 'Jr.',
            'bdate' => '1998-04-12',
            'gender' => 'Female',
            'phone' => '09171234567',
            'email' => 'ana.contact@example.com',
            'address' => 'Zone 4',
            'region_id' => $region->id,
            'city_id' => $city->id,
            'barangay_id' => $barangay->id,
            'muni' => 'City of Cagayan De Oro',
            'educ' => 'College graduate',
            'eligibility' => 'Career Service Professional',
        ]);

        $incomplete = Applicant::create(['email' => 'ben@example.com', 'password' => 'Password1']);
        $incomplete->profile()->create(['email' => 'ben@example.com']);

        $hr = User::factory()->create(['email' => 'hr@example.com', 'password' => 'password']);
        $office = Office::query()->first() ?? Office::create(['name' => 'Export Office', 'code' => 'EXP']);
        $station = Station::create(['name' => 'Camp Evangelista']);
        $position = JobPosition::create([
            'title' => 'Records Officer',
            'item_number' => 'ITEM-104',
            'station_id' => $station->id,
            'office_id' => $office->id,
            'salary_grade' => 'SG-11',
            'description' => 'Maintain official records.',
            'qualifications' => 'Relevant experience.',
            'created_by' => $hr->id,
        ]);
        JobApplication::create([
            'applicant_id' => $complete->id,
            'job_position_id' => $position->id,
        ]);

        $hr->assignRole('super admin');

        $this->actingAs($hr)
            ->get('/hr/applicants')
            ->assertOk()
            ->assertSee('Export to Excel');

        $response = $this->actingAs($hr)->get('/hr/applicants/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('applicant-profiles-', $response->headers->get('content-disposition'));

        $path = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('First Name', $sheet);
        $this->assertStringContainsString('Barangay', $sheet);
        $this->assertStringContainsString('Ana', $sheet);
        $this->assertStringContainsString('Reyes', $sheet);
        $this->assertStringContainsString('Region X (Northern Mindanao)', $sheet);
        $this->assertStringContainsString('City of Cagayan De Oro', $sheet);
        $this->assertStringContainsString('Carmen', $sheet);
        $this->assertStringContainsString('Career Service Professional', $sheet);
        $this->assertStringContainsString('Job Position', $sheet);
        $this->assertStringContainsString('Item Number', $sheet);
        $this->assertStringContainsString('Records Officer', $sheet);
        $this->assertStringContainsString('ITEM-104', $sheet);
        $this->assertStringContainsString('ben@example.com', $sheet);
    }

    public function test_users_without_applicant_access_cannot_export_profiles(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)
            ->get('/hr/applicants/export')
            ->assertForbidden();
    }
}
