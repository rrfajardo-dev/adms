<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Office;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DmsPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleCapabilityTest extends TestCase
{
    use RefreshDatabase;

    private JobPosition $position;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['view user', 'create user', 'edit user', 'delete user'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (['super admin', 'admin', 'editor', 'user'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->seed(DmsPermissionSeeder::class);

        $office = Office::create(['name' => 'Regional Headquarters', 'code' => 'RHQ']);
        $this->station = Station::create(['name' => 'Camp Evangelista']);
        $this->position = JobPosition::create([
            'title' => 'Records Officer',
            'station_id' => $this->station->id,
            'office_id' => $office->id,
            'salary_grade' => 'SG-11',
            'description' => 'Maintain official records.',
            'qualifications' => 'Relevant experience.',
            'created_by' => User::factory()->create()->id,
        ]);
    }

    public function test_editor_can_manage_recruitment_but_cannot_see_users(): void
    {
        $editor = $this->staff('editor');
        $applicant = Applicant::create(['email' => 'ana@example.com', 'password' => 'Password1', 'is_active' => true]);

        $this->actingAs($editor, 'web')
            ->get('/hr/applicants')
            ->assertOk()
            ->assertSee('Export to Excel')
            ->assertSee('js-applicant-active', false)
            ->assertDontSee('Users List');

        $this->actingAs($editor, 'web')->get('/hr/applicants/export')->assertOk();
        $this->actingAs($editor, 'web')
            ->put("/hr/applicants/{$applicant->id}/status", ['is_active' => '0'])
            ->assertRedirect();
        $this->assertFalse($applicant->fresh()->is_active);

        $this->actingAs($editor, 'web')->get('/hr/job-positions')->assertOk()->assertSee('New Position')->assertSee('Edit');
        $this->actingAs($editor, 'web')->get('/hr/job-positions/create')->assertOk();
        $this->actingAs($editor, 'web')->get("/hr/job-positions/{$this->position->id}/edit")->assertOk();

        $this->actingAs($editor, 'web')->get('/hr/stations')->assertOk()->assertSee('New Station')->assertSee('Edit');
        $this->actingAs($editor, 'web')->get('/hr/stations/create')->assertOk();
        $this->actingAs($editor, 'web')->get("/hr/stations/{$this->station->id}/edit")->assertOk();

        $this->actingAs($editor, 'web')->get('/user/list')->assertForbidden();
        $this->actingAs($editor, 'web')->get('/user/new')->assertForbidden();
    }

    public function test_user_can_view_recruitment_but_cannot_change_records(): void
    {
        $staff = $this->staff('user');
        $applicant = Applicant::create(['email' => 'ben@example.com', 'password' => 'Password1', 'is_active' => true]);

        $this->actingAs($staff, 'web')
            ->get('/hr/applicants')
            ->assertOk()
            ->assertDontSee('Export to Excel')
            ->assertDontSee('js-applicant-active', false)
            ->assertSee('Job Positions')
            ->assertSee('Applicants')
            ->assertSee('Stations')
            ->assertDontSee('Users List');

        $this->actingAs($staff, 'web')->get('/hr/applicants/export')->assertForbidden();
        $this->actingAs($staff, 'web')
            ->put("/hr/applicants/{$applicant->id}/status", ['is_active' => '0'])
            ->assertForbidden();
        $this->assertTrue($applicant->fresh()->is_active);

        $this->actingAs($staff, 'web')
            ->get('/hr/job-positions')
            ->assertOk()
            ->assertDontSee('New Position')
            ->assertDontSee('>Edit</a>', false);
        $this->actingAs($staff, 'web')->get('/hr/job-positions/create')->assertForbidden();
        $this->actingAs($staff, 'web')->get("/hr/job-positions/{$this->position->id}/edit")->assertForbidden();

        $this->actingAs($staff, 'web')
            ->get('/hr/stations')
            ->assertOk()
            ->assertDontSee('New Station')
            ->assertDontSee('>Edit</a>', false);
        $this->actingAs($staff, 'web')->get('/hr/stations/create')->assertForbidden();
        $this->actingAs($staff, 'web')->get("/hr/stations/{$this->station->id}/edit")->assertForbidden();

        $this->actingAs($staff, 'web')->get('/user/list')->assertForbidden();
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
