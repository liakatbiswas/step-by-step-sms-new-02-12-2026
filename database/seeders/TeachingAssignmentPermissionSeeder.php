<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TeachingAssignmentPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate([
            'name' => 'teaching-assignments.manage',
            'guard_name' => 'web',
        ]);

        $teacherPortalPermission = Permission::firstOrCreate([
            'name' => 'teacher.view-assigned',
            'guard_name' => 'web',
        ]);

        $teacherRole = Role::where('name', 'teacher')->where('guard_name', 'web')->first();

        if ($teacherRole && ! $teacherRole->hasPermissionTo($teacherPortalPermission)) {
            $teacherRole->givePermissionTo($teacherPortalPermission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
