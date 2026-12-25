<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * HR permissions for the applicant DMS. Idempotent: run it on an existing database with
 * `php artisan db:seed --class=DmsPermissionSeeder`.
 */
class DmsPermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'view job positions',
        'create job positions',
        'edit job positions',
        'publish job positions',
        'view applicants',
        'export applicants',
        'disable applicant accounts',
        'view applicant documents',
        'download applicant documents',
        'view applicant consents',
        'view audit logs',
        'view stations',
        'create stations',
        'edit stations',
        'delete stations',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $grants = [
            'super admin' => self::PERMISSIONS,
            'admin'       => self::PERMISSIONS,
        ];

        foreach ($grants as $roleName => $permissions) {
            Role::where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        }

        // Replace editor and user grants so leftover user-management rights cannot linger.
        Role::where('name', 'editor')->where('guard_name', 'web')->first()?->syncPermissions([
            'view job positions', 'create job positions', 'edit job positions',
            'view applicants', 'export applicants', 'disable applicant accounts',
            'view applicant documents', 'download applicant documents',
            'view stations', 'create stations', 'edit stations',
        ]);
        Role::where('name', 'user')->where('guard_name', 'web')->first()?->syncPermissions([
            'view job positions', 'view applicants', 'view stations',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
