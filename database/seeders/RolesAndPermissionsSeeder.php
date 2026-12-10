<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles, permissions and default grants only — safe to run on every fresh
 * install, including when no Super Admin credentials are configured.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached roles and permissions before seeding.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(config('permissions.permissions')) as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach (config('permissions.protected_roles') as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // Default role grants live in config so they cannot be lost when a permission seeder is removed.
        foreach (config('permissions.role_permissions', []) as $roleName => $permissionNames) {
            // syncPermissions also removes grants left behind by older permission models.
            Role::findByName($roleName, 'web')->syncPermissions($permissionNames);
        }
    }
}
