<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\RolePermissions;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Full system access with all permissions',
                'is_system' => true,
                'permissions' => [
                    RolePermissions::MANAGE_USERS,
                    RolePermissions::MANAGE_ROLES,
                    RolePermissions::MANAGE_APPLICATIONS,
                    RolePermissions::MANAGE_SESSIONS,
                    RolePermissions::VIEW_AUDIT_LOGS,
                    RolePermissions::MANAGE_SETTINGS,
                ],
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Administrative access to manage users and applications',
                'is_system' => true,
                'permissions' => [
                    RolePermissions::MANAGE_USERS,
                    RolePermissions::MANAGE_APPLICATIONS,
                    RolePermissions::VIEW_AUDIT_LOGS,
                ],
            ],
            [
                'name' => 'User',
                'slug' => 'user',
                'description' => 'Standard user with basic access',
                'is_system' => true,
                'permissions' => [
                    RolePermissions::VIEW_PROFILE,
                    RolePermissions::UPDATE_PROFILE,
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );
        }
    }
}
