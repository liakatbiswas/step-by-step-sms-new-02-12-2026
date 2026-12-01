<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MarkPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $enterPermission = Permission::firstOrCreate([
            'name' => 'marks.enter',
            'guard_name' => 'web',
        ]);

        foreach (['marks.manage-all', 'marks.verify', 'marks.approve'] as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $teacherRole = Role::where('name', 'teacher')->where('guard_name', 'web')->first();
        if ($teacherRole && ! $teacherRole->hasPermissionTo($enterPermission)) {
            $teacherRole->givePermissionTo($enterPermission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
