<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AttendancePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permissions are created from config/permissions.php by RolesAndSuperAdminSeeder.
        $takePermission = Permission::where('name', 'attendance.take')
            ->where('guard_name', 'web')
            ->first();

        $teacherRole = Role::where('name', 'teacher')->where('guard_name', 'web')->first();

        if ($teacherRole && $takePermission && ! $teacherRole->hasPermissionTo($takePermission)) {
            $teacherRole->givePermissionTo($takePermission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
