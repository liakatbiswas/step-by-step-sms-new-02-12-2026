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

        $takePermission = Permission::firstOrCreate([
            'name' => 'attendance.take',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'attendance.manage-all',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'attendance.correct',
            'guard_name' => 'web',
        ]);

        $teacherRole = Role::where('name', 'teacher')->where('guard_name', 'web')->first();

        if ($teacherRole && ! $teacherRole->hasPermissionTo($takePermission)) {
            $teacherRole->givePermissionTo($takePermission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
