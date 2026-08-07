<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            'view_admin_panel', 'manage_users', 'manage_campaigns', 'manage_withdrawals',
            'manage_deposits', 'manage_settings', 'manage_blog', 'manage_tickets',
            'view_worker_dashboard', 'view_advertiser_dashboard', 'submit_task', 'create_gig'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $staffRole = Role::firstOrCreate(['name' => 'Staff']);
        $advertiserRole = Role::firstOrCreate(['name' => 'Advertiser']);
        $workerRole = Role::firstOrCreate(['name' => 'Worker']);

        // Assign Permissions to Roles
        $adminRole->givePermissionTo(Permission::all());
        
        $staffRole->givePermissionTo([
            'view_admin_panel', 'manage_users', 'manage_campaigns', 'manage_tickets', 'manage_blog'
        ]);

        $advertiserRole->givePermissionTo([
            'view_advertiser_dashboard', 'manage_campaigns', 'view_worker_dashboard'
        ]);

        $workerRole->givePermissionTo([
            'view_worker_dashboard', 'submit_task', 'create_gig', 'view_advertiser_dashboard'
        ]);

        // Create Default Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@marketplace.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'), // Change in production
                'email_verified_at' => now(),
                'country' => 'US',
                'is_verified' => true,
                'quality_score' => 100
            ]
        );
        $admin->assignRole('Admin');

        // Create Default Worker
        $worker = User::firstOrCreate(
            ['email' => 'worker@marketplace.com'],
            [
                'name' => 'Demo Worker',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'country' => 'US',
                'is_verified' => true,
                'quality_score' => 95
            ]
        );
        $worker->assignRole('Worker');

        // Create Default Advertiser
        $advertiser = User::firstOrCreate(
            ['email' => 'advertiser@marketplace.com'],
            [
                'name' => 'Demo Advertiser',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'country' => 'US',
                'is_verified' => true
            ]
        );
        $advertiser->assignRole('Advertiser');
    }
}
