<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class RolesAndSuperAdminSeeder extends Seeder
{
    /** Fragments that identify obvious default or previously shipped credentials. */
    private const WEAK_PASSWORD_FRAGMENTS = [
        'password', 'passw0rd', '123456', '123123', 'qwerty',
        'admin123', 'welcome1', 'letmein', 'changeme', 'abc123',
    ];

    public function run(): void
    {
        // Roles and permissions are seeded independently so they exist even
        // when Super Admin credentials are missing and seeding is aborted.
        $this->call(RolesAndPermissionsSeeder::class);

        $name = config('permissions.super_admin.name') ?: 'Super Admin';
        $email = config('permissions.super_admin.email');
        $password = config('permissions.super_admin.password');

        // Validate the configured values themselves, before any fallback.
        // A synthesized placeholder must never be able to satisfy this check.
        $this->assertCredentialsAreUsable($name, $email, $password);

        $email = Str::lower(trim($email));

        // Re-running seeding never resets an existing Super Admin password.
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => null,
                'must_change_password' => false,
            ]
        );

        // A seeder must never silently elevate (or reset) an unrelated
        // existing account — that is an explicit, audited operator action.
        if (! $user->wasRecentlyCreated && ! $user->hasRole('super-admin')) {
            throw new RuntimeException(
                "An account with email {$email} already exists but is not a Super Admin. "
                .'Choose a different SUPER_ADMIN_EMAIL or assign the role explicitly with '
                .'`php artisan sms:super-admin`. The existing account was not modified.'
            );
        }

        $user->assignRole('super-admin');
    }

    /**
     * Credentials are mandatory in every environment. No password is ever
     * generated or written to logs by the seeder itself.
     */
    private function assertCredentialsAreUsable(mixed $name, mixed $email, mixed $password): void
    {
        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Set a valid SUPER_ADMIN_EMAIL before seeding.');
        }

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set a strong SUPER_ADMIN_PASSWORD before seeding.');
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
