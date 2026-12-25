<?php

namespace Tests\Feature;

use App\Models\DocumentType;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DmsPermissionSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StationAndJobPositionTest extends TestCase
{
    use RefreshDatabase;

    private Office $office;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DocumentTypeSeeder::class);

        foreach ([
            'view user', 'create user', 'edit user', 'delete user',
            ...DmsPermissionSeeder::PERMISSIONS,
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('super admin', 'web')->givePermissionTo(Permission::all());
        Role::findOrCreate('user', 'web');

        $this->office = Office::create(['name' => 'Regional Headquarters', 'code' => 'RHQ']);
        $this->station = Station::create(['name' => 'Camp Evangelista']);
    }

    public function test_hr_can_manage_stations_and_cannot_delete_a_station_in_use(): void
    {
        $hr = $this->hrUser();

        $this->actingAs($hr)
            ->get('/hr/stations')
            ->assertOk()
            ->assertSee('Camp Evangelista');

        $this->actingAs($hr)
            ->post('/hr/stations', ['name' => 'Cagayan de Oro CPS'])
            ->assertRedirect(route('hr.stations.index'));

        $created = Station::where('name', 'Cagayan de Oro CPS')->first();
        $this->assertNotNull($created);

        $this->actingAs($hr)
            ->put("/hr/stations/{$created->id}", ['name' => 'CDO City Police Station'])
            ->assertRedirect(route('hr.stations.index'));

        $this->assertDatabaseHas('stations', ['id' => $created->id, 'name' => 'CDO City Police Station']);

        $this->actingAs($hr)
            ->delete("/hr/stations/{$created->id}")
            ->assertRedirect(route('hr.stations.index'));

        $this->assertDatabaseMissing('stations', ['id' => $created->id]);

        $position = $this->makePosition();

        $this->actingAs($hr)
            ->from('/hr/stations')
            ->delete("/hr/stations/{$this->station->id}")
            ->assertRedirect('/hr/stations');

        $this->actingAs($hr)
            ->get('/hr/stations')
            ->assertOk()
            ->assertSee('This station is assigned to a job position and cannot be deleted.');

        $this->assertDatabaseHas('stations', ['id' => $this->station->id]);
        $this->assertDatabaseHas('job_positions', ['id' => $position->id, 'station_id' => $this->station->id]);
    }

    public function test_applicants_cannot_open_station_management(): void
    {
        $applicant = \App\Models\Applicant::create([
            'email' => 'applicant@example.com',
            'password' => 'Password1',
        ]);

        $this->actingAs($applicant, 'applicant')
            ->get('/hr/stations')
            ->assertRedirect(route('login'));
    }

    public function test_job_position_requires_station_office_and_salary_grade_and_keeps_them_on_edit(): void
    {
        $hr = $this->hrUser();
        $letter = DocumentType::where('code', 'application_letter')->first();

        $this->actingAs($hr)->post('/hr/job-positions', [
            'title' => 'Administrative Aide',
            'description' => 'Provide administrative support.',
            'qualifications' => 'College graduate.',
            'documents' => [$letter->id => ['include' => '1', 'required' => '1']],
        ])->assertSessionHasErrors(['station_id', 'office_id', 'salary_grade']);

        $this->actingAs($hr)->post('/hr/job-positions', [
            'title' => 'Administrative Aide',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-4',
            'salary' => '250000.50',
            'training' => 'Relevant seminars',
            'experience' => 'One year',
            'eligibility' => 'Career Service',
            'competency' => 'Office software',
            'description' => 'Provide administrative support.',
            'qualifications' => 'College graduate.',
            'documents' => [$letter->id => ['include' => '1', 'required' => '1']],
        ])->assertRedirect();

        $position = JobPosition::where('title', 'Administrative Aide')->first();
        $this->assertSame($this->station->id, $position->station_id);
        $this->assertSame($this->office->id, $position->office_id);
        $this->assertSame('SG-4', $position->salary_grade);

        $this->actingAs($hr)
            ->get("/hr/job-positions/{$position->id}")
            ->assertOk()
            ->assertSee('Camp Evangelista')
            ->assertSee('Regional Headquarters')
            ->assertSee('SG-4');

        $this->actingAs($hr)
            ->get("/hr/job-positions/{$position->id}/edit")
            ->assertOk()
            ->assertSee('Camp Evangelista')
            ->assertSee('Regional Headquarters')
            ->assertSee('js-station-search', false)
            ->assertSee('Search or select a station');

        $this->actingAs($hr)->put("/hr/job-positions/{$position->id}", [
            'title' => 'Administrative Aide II',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-6',
            'description' => 'Provide administrative support.',
            'qualifications' => 'College graduate.',
            'documents' => [$letter->id => ['include' => '1', 'required' => '1']],
        ])->assertRedirect();

        $position->refresh();
        $this->assertSame('Administrative Aide II', $position->title);
        $this->assertSame('SG-6', $position->salary_grade);
        $this->assertSame($this->station->id, $position->station_id);
        $this->assertSame($this->office->id, $position->office_id);
    }

    public function test_hr_can_change_required_documents_after_the_position_is_created(): void
    {
        $hr = $this->hrUser();
        $letter = DocumentType::where('code', 'application_letter')->first();
        $pds = DocumentType::where('code', 'pds')->first() ?? DocumentType::where('id', '!=', $letter->id)->first();

        $this->actingAs($hr)->post('/hr/job-positions', [
            'title' => 'Administrative Aide',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-4',
            'description' => 'Provide administrative support.',
            'qualifications' => 'College graduate.',
            'documents' => [
                $letter->id => ['include' => '1', 'required' => '1'],
                $pds->id => ['include' => '1', 'required' => '1'],
            ],
        ])->assertRedirect();

        $position = JobPosition::where('title', 'Administrative Aide')->first();
        $this->assertEqualsCanonicalizing([$letter->id, $pds->id], $position->documentTypes()->pluck('document_types.id')->all());

        $this->actingAs($hr)
            ->get("/hr/job-positions/{$position->id}")
            ->assertOk()
            ->assertSee('Save required documents')
            ->assertSee('Unselect all');

        $this->actingAs($hr)->put("/hr/job-positions/{$position->id}/documents", [
            'documents' => [
                $pds->id => ['include' => '1', 'required' => '1'],
                $letter->id => ['required' => '1'],
            ],
        ])->assertRedirect(route('hr.positions.show', $position));

        $position->refresh()->load('documentTypes');
        $this->assertSame([$pds->id], $position->documentTypes->pluck('id')->all());
        $this->assertTrue((bool) $position->documentTypes->first()->pivot->is_required);

        $this->actingAs($hr)->put("/hr/job-positions/{$position->id}", [
            'title' => 'Administrative Aide',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-4',
            'description' => 'Provide administrative support.',
            'qualifications' => 'College graduate.',
            'documents' => [
                $letter->id => ['include' => '1'],
                $pds->id => ['include' => '1', 'required' => '1'],
            ],
        ])->assertRedirect();

        $position->refresh()->load('documentTypes');
        $this->assertEqualsCanonicalizing([$letter->id, $pds->id], $position->documentTypes->pluck('id')->all());
        $this->assertFalse((bool) $position->documentTypes->firstWhere('id', $letter->id)->pivot->is_required);
        $this->assertTrue((bool) $position->documentTypes->firstWhere('id', $pds->id)->pivot->is_required);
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

    private function makePosition(): JobPosition
    {
        return JobPosition::create([
            'title' => 'Records Officer',
            'station_id' => $this->station->id,
            'office_id' => $this->office->id,
            'salary_grade' => 'SG-11',
            'description' => 'Maintain official records.',
            'qualifications' => 'Relevant experience.',
        ]);
    }
}
