<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AuditAndReportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['reports.students', 'audit-logs.view'] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $reportPermission = Permission::findByName('reports.students', 'web');
        foreach (['admin', 'clerk'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role && ! $role->hasPermissionTo($reportPermission)) {
                $role->givePermissionTo($reportPermission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
