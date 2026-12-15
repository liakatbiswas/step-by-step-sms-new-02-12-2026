<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep tests independent of the real .env credentials.
        config([
            'permissions.super_admin.name' => 'Test Super Admin',
            'permissions.super_admin.email' => 'super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
    }

    public function test_seeder_creates_every_configured_permission(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        foreach (array_keys(config('permissions.permissions')) as $name) {
            $this->assertDatabaseHas('permissions', [
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $this->assertSame(
            count(config('permissions.permissions')),
            Permission::count()
        );
    }

    public function test_seeder_creates_all_protected_roles(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        foreach (config('permissions.protected_roles') as $name) {
            $this->assertDatabaseHas('roles', [
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_seeder_creates_the_super_admin_with_a_hashed_password(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $superAdmin = User::whereEmail('super@example.test')->firstOrFail();

        $this->assertSame('Test Super Admin', $superAdmin->name);
        $this->assertTrue(Hash::check('SuperSecret123!', $superAdmin->password));
        $this->assertNotSame('SuperSecret123!', $superAdmin->password);
        $this->assertTrue($superAdmin->hasRole('super-admin'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);
        $this->seed(RolesAndSuperAdminSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(count(config('permissions.protected_roles')), Role::count());
        $this->assertSame(count(config('permissions.permissions')), Permission::count());
    }

    public function test_super_admin_bypasses_all_gates(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);
        Gate::define('users.view', fn () => false);

        $superAdmin = User::whereEmail('super@example.test')->firstOrFail();
        $normalUser = User::factory()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('users.view'));
        $this->assertFalse(Gate::forUser($normalUser)->allows('users.view'));
    }

    public function test_permissions_can_be_granted_to_a_role_and_checked_on_a_user(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        Role::findByName('admin')->givePermissionTo('users.view');

        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->assertTrue($user->fresh()->can('users.view'));
        $this->assertFalse($user->fresh()->can('users.delete'));
    }

    public function test_role_grants_are_loaded_from_config(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        foreach (config('permissions.role_permissions', []) as $roleName => $permissionNames) {
            $role = Role::findByName($roleName, 'web');

            foreach ($permissionNames as $permissionName) {
                $this->assertTrue(
                    $role->hasPermissionTo($permissionName),
                    "{$roleName} role is missing {$permissionName}"
                );
            }
        }
    }

    public function test_old_bundled_permissions_are_replaced_by_fine_grained_abilities(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        foreach ([
            'guardians.manage',
            'guardians.attach-existing-role',
            'results.manage',
            'reports.students',
            'admissions.select',
        ] as $oldPermission) {
            $this->assertDatabaseMissing('permissions', [
                'name' => $oldPermission,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_sensitive_abilities_are_hard_bound_to_super_admin(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $adminRole = Role::findByName('admin', 'web');
        $adminRole->syncPermissions(array_keys(config('permissions.permissions')));

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        foreach ([
            'guardians.assign-role',
            'results.approve',
            'results.publish',
            'results.correct-published',
            'users.create',
            'roles.manage',
        ] as $ability) {
            $this->assertTrue($admin->fresh()->hasPermissionTo($ability));
            $this->assertTrue(Gate::forUser($admin)->denies($ability), "{$ability} must be Super Admin only");
        }

        $this->assertTrue(Gate::forUser($admin)->allows('guardians.create-account'));

        $superAdmin = User::whereEmail('super@example.test')->firstOrFail();
        foreach (['guardians.assign-role', 'results.approve', 'results.publish'] as $ability) {
            $this->assertTrue(Gate::forUser($superAdmin)->allows($ability));
        }
    }

    public function test_seeder_refuses_to_elevate_an_existing_account(): void
    {
        $existing = User::factory()->create([
            'email' => 'super@example.test',
            'password' => 'weak-password',
        ]);

        $this->expectException(RuntimeException::class);

        try {
            (new RolesAndSuperAdminSeeder)->run();
        } finally {
            $existing->refresh();

            $this->assertFalse($existing->hasRole('super-admin'));
            $this->assertTrue(Hash::check('weak-password', $existing->password));
        }
    }

    public function test_seeder_removes_stale_role_permission_grants(): void
    {
        $stale = Permission::firstOrCreate(['name' => 'stale.legacy', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($stale);

        $this->seed(RolesAndSuperAdminSeeder::class);

        $this->assertFalse(Role::findByName('admin', 'web')->hasPermissionTo('stale.legacy'));
    }

    public function test_seeder_refuses_the_placeholder_password_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['permissions.super_admin.password' => 'password']);

        $this->expectException(RuntimeException::class);

        // Call the seeder directly so the production seed command's
        // interactive confirmation prompt is not involved.
        (new RolesAndSuperAdminSeeder)->run();
    }
}
