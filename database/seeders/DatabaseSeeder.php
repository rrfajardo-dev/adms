<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Result;
use App\Models\Answer;
use App\Models\Rank;
use App\Models\Office;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        
    $ranks = [
        'Non-Uniformed Personnel'          => 'NUP',
        'Patrolman'                        => 'Pat',
        'Police Corporal'                  => 'PCpl',
        'Police Staff Sergeant'            => 'PSSg',
        'Police Master Sergeant'           => 'PMSG',
        'Police Senior Master Sergeant'    => 'PSMS',
        'Police Chief Master Sergeant'     => 'PCMS',
        'Police Executive Master Sergeant' => 'PEMS',
        'Police Lieutenant'                => 'PLT',
        'Police Captain'                   => 'PCPT',
        'Police Major'                     => 'PMAJ',
        'Police Lieutenant Colonel'        => 'PLTCOL',
        'Police Colonel'                   => 'PCOL',
        'Police Brigadier General'         => 'PBGEN',
    ];
    
    $rankRecords = [];
    foreach ($ranks as $rankName => $rankCode) {
        $rankRecords[] = Rank::create([
            'rank' => $rankName,
            'code' => $rankCode,
        ]);
    }

    $offices = [
        'Regional Headquarters'                       => 'RHQ',
        'Bukidnon Police Provincial Office'           => 'BUK PPO',
        'Camiguin Police Provincial Office'           => 'CAM PPO',
        'Lanao del Norte Police Provincial Office'    => 'LDN PPO',
        'Misamis Occidental Police Provincial Office' => 'MISOC PPO',
        'Misamis Oriental Police Provincial Office'   => 'MISOR PPO',
        'Cagayan de Oro City Police Office'           => 'COCPO',
        'Iligan City Police Office'                   => 'ICPO',
        'Regional Mobile Force Battalion'             => 'RMFB',
    ];
    
    $officeRecords = [];
    foreach ($offices as $officeName => $officeCode) {
        $officeRecords[] = Office::create([
            'name' => $officeName,
            'code' => $officeCode,
        ]);
    }
        $superAdminRole = Role::create(['name' => 'super admin']);
        $adminRole = Role::create(['name' => 'admin']);
        $editorRole = Role::create(['name' => 'editor']);
        $userRole = Role::create(['name' => 'user']);


        // Create permissions
        $permissions = [
            'create user', 'edit user', 'delete user', 'view user',
            'assign role', 'remove role', 'view roles', 'view permissions'
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Assign permissions to roles
        $superAdminRole->givePermissionTo(Permission::all());
        $adminRole->givePermissionTo([
            'create user', 'edit user', 'delete user', 'view user',
            'assign role', 'remove role', 'view roles', 'view permissions'
        ]);
        // Editor and user DMS rights are assigned in DmsPermissionSeeder.

        // Create users
        $superAdmin = User::create([
            'acct_nr' => '0000001',
            'fname' => 'ROY',
            'mname' => 'RAMA',
            'lname' => 'FAJARDO',
            'email' => 'rrfajardo2@gmail.com',
            'password' => Hash::make('m@ver1ck'),
            'rank_id' => Rank::where('rank', 'Police Colonel')->first()->id,
            'office_id' => Office::where('name', 'Regional Headquarters')->first()->id,
        ]);
        $superAdmin->assignRole('super admin');

        $admin = User::create([
            'acct_nr' => '0000002',
            'fname' => 'ROY3',
            'mname' => 'RAMA3',
            'lname' => 'FAJARDO3',
            'email' => 'rrfajardo2@yahoo.com',
            'password' => Hash::make('password'),
            'rank_id' => Rank::where('rank', 'Police Lieutenant Colonel')->first()->id,
            'office_id' => Office::where('name', 'Regional Headquarters')->first()->id,
        ]);
        $admin->assignRole('admin');

        $admin2 = User::create([
            'acct_nr' => '0000003',
            'fname' => 'JOHN HOPE',
            'mname' => 'S',
            'lname' => 'ONDONA',
            'email' => 'jhondona@gmail.com',
            'password' => Hash::make('password'),
            'rank_id' => Rank::where('rank', 'Police Captain')->first()->id,
            'office_id' => Office::where('name', 'Regional Headquarters')->first()->id,    
        ]);
        $admin2->assignRole('admin');

        $admin3 = User::create([
            'acct_nr' => '0000004',
            'fname' => 'JULIUS STEVE',
            'mname' => 'S',
            'lname' => 'CABANEROS',
            'email' => 'jcabaneros@gmail.com',
            'password' => Hash::make('password'),
            'rank_id' => Rank::where('rank', 'Police Major')->first()->id,
            'office_id' => Office::where('name', 'Regional Headquarters')->first()->id,
        ]);
        $admin3->assignRole('admin');

        $editor1 = User::create([
            'acct_nr' => '0000005',
            'fname' => 'TJOHN2',
            'mname' => 'TWILLIAM2',
            'lname' => 'TSMITH2',
            'email' => 'teacher1@example.com',
            'password' => Hash::make('password'),
            'rank_id' => Rank::where('rank', 'Police Captain')->first()->id,
            'office_id' => Office::where('name', 'Regional Headquarters')->first()->id,
        ]);
        $editor1->assignRole('editor');

        $editor2 = User::create([
            'acct_nr' => '0000006',
            'fname' => 'TJOHN3',
            'mname' => 'TWILLIAM3',
            'lname' => 'TSMITH3',
            'email' => 'teacher2@example.com',
            'password' => Hash::make('password'),
            'rank_id' => Rank::where('rank', 'Police Captain')->first()->id,
            'office_id' => Office::where('name', 'Bukidnon Police Provincial Office')->first()->id,
        ]);
        $editor2->assignRole('editor');

        // Create students
        $users = [];
        for ($i = 1; $i <= 7; $i++) {
            $user = User::create([
                'acct_nr' => sprintf('%07d', 100 + $i),
                'fname' => "FNAME{$i}",
                'mname' => "MNAME{$i}",
                'lname' => "LNAME{$i}",
                'email' => "student{$i}@example.com",
                'password' => Hash::make('password'),
                'rank_id' => Rank::where('rank', 'Patrolman')->first()->id,
                'office_id' => Office::where('name', 'Cagayan de Oro City Police Office')->first()->id,
            ]);
            $user->assignRole('user');
            $users[] = $user;
        }

        // Applicant DMS reference data and HR permissions.
        $this->call([
            DocumentTypeSeeder::class,
            PrivacyNoticeSeeder::class,
            DmsPermissionSeeder::class,
        ]);

    }

 
}