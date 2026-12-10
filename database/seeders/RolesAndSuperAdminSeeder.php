<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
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
        // when Super Admin credentials have to be generated.
        $this->call(RolesAndPermissionsSeeder::class);

        $name = config('permissions.super_admin.name') ?: 'Super Admin';
        $email = config('permissions.super_admin.email');
        $password = config('permissions.super_admin.password');
        $generatedCredentials = false;

        // A fresh deploy must always yield a usable account. Missing
        // credentials produce a random temporary password instead of a
        // shipped default; it is announced once and must be changed.
        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $email = 'super-admin@example.test';
            $generatedCredentials = true;
        }

        if (! is_string($password) || $password === '') {
            $password = Str::password(24);
            $generatedCredentials = true;
        }

        // Configured passwords are still validated (weak/placeholder values are rejected).
        $this->assertCredentialsAreUsable($name, $email, $password);

        // firstOrCreate ensures re-running the seeder never resets an existing Super Admin password.
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => $generatedCredentials ? now() : null,
                'must_change_password' => $generatedCredentials,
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

        if ($generatedCredentials && $user->wasRecentlyCreated) {
            $this->announceTemporaryCredentials($email, $password);
        }
    }

    /**
     * Show the generated credentials once in the console and the log so a
     * deploy that captured no console output can still recover them.
     */
    private function announceTemporaryCredentials(string $email, string $password): void
    {
        $message = 'No SUPER_ADMIN_* credentials were configured. A temporary Super Admin was created — '
            ."email: {$email}, password: {$password}. Change it at first login.";

        Log::warning($message);

        if ($this->command) {
            $this->command->warn($message);
            $this->command->warn(
                'After login: add a mobile number, then run php artisan sms:verify-super-admin.'
            );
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
