<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super admin', 'admin', 'editor', 'user'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (['view user', 'create user', 'edit user', 'delete user', 'assign role'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findByName('super admin', 'web')->givePermissionTo(Permission::all());
        Role::findByName('admin', 'web')->givePermissionTo(['view user', 'create user', 'edit user', 'assign role']);
        Role::findByName('editor', 'web')->givePermissionTo(['view user', 'create user', 'edit user', 'assign role']);
        Role::findByName('user', 'web')->givePermissionTo(['view user']);
    }

    public function test_new_and_edit_pages_show_the_role_field(): void
    {
        $admin = $this->staff('super admin');
        $target = $this->staff('user');

        $this->actingAs($admin, 'web')
            ->get('/user/new')
            ->assertOk()
            ->assertSee('Role')
            ->assertSee('Super Admin')
            ->assertSee('Editor');

        $this->actingAs($admin, 'web')
            ->get("/user/{$target->id}/edit")
            ->assertOk()
            ->assertSee('Role')
            ->assertSee('value="user"', false);
    }

    public function test_creating_a_user_assigns_the_selected_role(): void
    {
        $admin = $this->staff('super admin');

        $this->actingAs($admin, 'web')
            ->post('/user', $this->payload(['role' => 'editor', 'email' => 'new.editor@example.com']))
            ->assertRedirect(route('user/list'));

        $created = User::where('email', 'new.editor@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('editor'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.created']);
    }

    public function test_editing_a_user_changes_the_role(): void
    {
        $admin = $this->staff('super admin');
        $target = $this->staff('user');

        $this->actingAs($admin, 'web')
            ->put("/user/{$target->id}", $this->payload([
                'role' => 'admin',
                'email' => $target->email,
                'acct_nr' => $target->acct_nr,
                'fname' => $target->fname,
                'mname' => $target->mname,
                'lname' => $target->lname,
                'rank_id' => $target->rank_id,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertRedirect(route('user/list'));

        $this->assertTrue($target->fresh()->hasRole('admin'));
        $this->assertFalse($target->fresh()->hasRole('user'));

        $log = AuditLog::where('event', 'user.role_changed')->first();
        $this->assertNotNull($log);
        $this->assertSame('user', $log->properties['old_role']);
        $this->assertSame('admin', $log->properties['new_role']);
    }

    public function test_admin_cannot_assign_the_super_admin_role(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('user');

        $this->actingAs($admin, 'web')
            ->get("/user/{$target->id}/edit")
            ->assertOk()
            ->assertDontSee('Super Admin');

        $this->actingAs($admin, 'web')
            ->from("/user/{$target->id}/edit")
            ->put("/user/{$target->id}", $this->payload([
                'role' => 'super admin',
                'email' => $target->email,
                'acct_nr' => $target->acct_nr,
                'fname' => $target->fname,
                'mname' => $target->mname,
                'lname' => $target->lname,
                'rank_id' => $target->rank_id,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertTrue($target->fresh()->hasRole('user'));
    }

    public function test_the_last_super_admin_cannot_be_demoted(): void
    {
        $admin = $this->staff('super admin');

        $this->actingAs($admin, 'web')
            ->from("/user/{$admin->id}/edit")
            ->put("/user/{$admin->id}", $this->payload([
                'role' => 'admin',
                'email' => $admin->email,
                'acct_nr' => $admin->acct_nr,
                'fname' => $admin->fname,
                'mname' => $admin->mname,
                'lname' => $admin->lname,
                'rank_id' => $admin->rank_id,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('super admin'));
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        $rankId = Rank::query()->value('id') ?? Rank::create(['rank' => 'Patrolman', 'code' => 'Pat'])->id;

        return array_merge([
            'acct_nr' => '1234567',
            'fname' => 'Ana',
            'mname' => 'Santos',
            'lname' => 'Reyes',
            'email' => 'ana.reyes@example.com',
            'rank_id' => $rankId,
            'status' => 'Active',
            'role' => 'user',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }
}
