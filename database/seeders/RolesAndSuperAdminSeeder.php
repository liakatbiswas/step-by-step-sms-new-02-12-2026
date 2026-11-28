<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndSuperAdminSeeder extends Seeder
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

        // Default permissions for office roles. Super Admin bypasses all gates via Gate::before.
        $rolePermissions = [
            'admin' => ['admissions.view', 'admissions.edit', 'admissions.select', 'admissions.confirm', 'students.view', 'students.create-old', 'students.edit', 'guardians.view', 'guardians.manage', 'students.reset-password', 'students.change-status', 'enrollments.manage-roll', 'enrollments.transfer', 'enrollments.change-group'],
            'clerk' => ['admissions.view', 'admissions.edit', 'students.view', 'students.create-old', 'students.edit', 'guardians.view', 'guardians.manage'],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            Role::findByName($roleName, 'web')->givePermissionTo($permissionNames);
        }

        $email = config('permissions.super_admin.email');
        $password = config('permissions.super_admin.password');

        if (app()->isProduction() && $password === 'password') {
            throw new RuntimeException('Set a strong SUPER_ADMIN_PASSWORD in the production environment.');
        }

        // firstOrCreate ensures re-running the seeder never resets an existing Super Admin password.
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('permissions.super_admin.name'),
                'password' => $password,
                'is_active' => true,
            ]
        );

        if (! $user->hasRole('super-admin')) {
            $user->assignRole('super-admin');
        }

        // Require password change on first login without a 24-hour expiration for seeded Super Admin.
        if ($user->wasRecentlyCreated) {
            $user->forceFill([
                'must_change_password' => true,
                'temporary_password_expires_at' => null,
            ])->saveQuietly();
        }
    }
}
