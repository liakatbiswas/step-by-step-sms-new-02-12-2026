<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndSuperAdminSeeder extends Seeder
{
    /** Fragments that identify obvious default or previously shipped credentials. */
    private const WEAK_PASSWORD_FRAGMENTS = [
        'password', 'passw0rd', '123456', '123123', 'qwerty',
        'admin123', 'welcome1', 'letmein', 'changeme', 'abc123',
    ];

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

        $name = config('permissions.super_admin.name');
        $email = config('permissions.super_admin.email');
        $password = config('permissions.super_admin.password');

        $this->assertCredentialsAreUsable($name, $email, $password);

        // firstOrCreate ensures re-running the seeder never resets an existing Super Admin password.
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
            ]
        );

        if (! $user->hasRole('super-admin')) {
            // An existing account must never be elevated with an unverified password.
            // Re-running for an existing Super Admin still leaves its password untouched.
            $user->forceFill([
                'password' => $password,
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => null,
            ])->saveQuietly();
            $user->assignRole('super-admin');
        }
    }

    private function assertCredentialsAreUsable(mixed $name, mixed $email, mixed $password): void
    {
        $environment = app()->isProduction() ? 'production' : 'environment';

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException("Set a valid SUPER_ADMIN_EMAIL in the {$environment} before seeding.");
        }

        if (! is_string($password) || $password === '') {
            throw new RuntimeException("Set a strong SUPER_ADMIN_PASSWORD in the {$environment} before seeding.");
        }

        if (mb_strlen($password) < 12
            || preg_match('/[a-z]/', $password) !== 1
            || preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/\d/', $password) !== 1
            || preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?~]/', $password) !== 1
            || $this->isKnownWeakPassword($password, $email, $name)
        ) {
            throw new RuntimeException(
                'SUPER_ADMIN_PASSWORD must be at least 12 characters with upper and lower case letters, '
                .'a number and a symbol, and must not be a known default or identity-based value.'
            );
        }
    }

    private function isKnownWeakPassword(string $password, string $email, mixed $name): bool
    {
        $lower = Str::lower($password);

        foreach (self::WEAK_PASSWORD_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                return true;
            }
        }

        if (preg_match('/^(\d+|(.)\2+)$/', $password) === 1) {
            return true;
        }

        $identities = array_filter([
            Str::lower(Str::before($email, '@')),
            is_string($name) ? Str::lower($name) : '',
            is_string($name) ? Str::lower(Str::before($name, ' ')) : '',
        ]);

        foreach ($identities as $identity) {
            if ($lower === $identity) {
                return true;
            }
        }

        return false;
    }
}
