<?php

namespace App\Console\Commands;

use App\Enums\AuditCategory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class ManageSuperAdminCommand extends Command
{
    /** Keep the CLI password policy aligned with the Super Admin seeder. */
    private const WEAK_PASSWORD_FRAGMENTS = [
        'password', 'passw0rd', '123456', '123123', 'qwerty',
        'admin123', 'welcome1', 'letmein', 'changeme', 'abc123',
    ];

    protected $signature = 'sms:super-admin';

    protected $description = 'Emergency CLI tool to create a Super Admin or reset an existing Super Admin password';

    public function handle(): int
    {
        $this->info("=== Nasirabad Girls' High School (SMS) — Emergency Super Admin Recovery ===");

        $action = $this->choice(
            'What would you like to do?',
            [
                'reset' => 'Reset an existing Super Admin password',
                'create' => 'Create a new Super Admin account',
            ],
            'reset'
        );

        return $action === 'create'
            ? $this->createSuperAdmin()
            : $this->resetSuperAdminPassword();
    }

    private function createSuperAdmin(): int
    {
        $name = trim((string) $this->ask('Full Name'));
        if ($name === '') {
            $this->error('Full Name is required.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Email Address')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please enter a valid email address.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error("An account with email {$email} already exists. Use the reset option instead.");

            return self::FAILURE;
        }

        $password = $this->promptConfirmedPassword();
        if ($password === null) {
            return self::FAILURE;
        }

        $mustChange = $this->confirm('Require password change on next login?', true);

        $user = DB::transaction(function () use ($name, $email, $password, $mustChange): User {
            $role = Role::firstOrCreate([
                'name' => 'super-admin',
                'guard_name' => 'web',
            ]);

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Hash::make($password),
                'is_active' => true,
                'must_change_password' => $mustChange,
                'temporary_password_expires_at' => null,
                'auth_version' => 1,
            ]);

            $user->assignRole($role);

            return $user;
        });

        AuditLogger::record(
            category: AuditCategory::Account,
            action: 'super_admin_created_cli',
            description: "Super Admin account created via CLI ({$user->email})",
            subject: $user,
            subjectLabel: $user->email,
            reason: 'Emergency CLI Super Admin creation',
            actorNameOverride: 'CLI Administrator',
        );

        $this->info("Super Admin account created successfully for {$user->email}.");

        return self::SUCCESS;
    }

    private function resetSuperAdminPassword(): int
    {
        $email = strtolower(trim((string) $this->ask('Existing Super Admin Email')));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email {$email}.");

            return self::FAILURE;
        }

        if (! $user->hasRole('super-admin')) {
            $this->error("User {$email} does not hold the super-admin role. Reset administrative users from the dashboard.");

            return self::FAILURE;
        }

        $password = $this->promptConfirmedPassword();
        if ($password === null) {
            return self::FAILURE;
        }

        $mustChange = $this->confirm('Require password change on next login?', true);

        DB::transaction(function () use ($user, $password, $mustChange): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! $locked->hasRole('super-admin')) {
                throw new \RuntimeException('The selected account no longer has the Super Admin role.');
            }

            $locked->forceFill([
                'password' => Hash::make($password),
                'is_active' => true,
                'must_change_password' => $mustChange,
                'temporary_password_expires_at' => null,
                'auth_version' => ((int) $locked->auth_version) + 1,
                'remember_token' => null,
            ])->save();

            if (Schema::connection(config('session.connection'))->hasTable(config('session.table', 'sessions'))) {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $locked->id)
                    ->delete();
            }

            AuditLogger::record(
                category: AuditCategory::Password,
                action: 'super_admin_password_reset_cli',
                description: "Emergency CLI password reset completed for Super Admin {$locked->email} (password redacted)",
                subject: $locked,
                subjectLabel: $locked->email,
                reason: 'Emergency CLI Super Admin password recovery',
                actorNameOverride: 'CLI Administrator',
            );
        });

        $this->info("Password reset and all active sessions revoked for Super Admin {$user->email}.");

        return self::SUCCESS;
    }

    private function promptConfirmedPassword(): ?string
    {
        $password = (string) $this->secret('New Password (minimum 12 characters, mixed case, number and symbol)');

        if (! $this->isStrongPassword($password)) {
            $this->error(
                'Password must be at least 12 characters with upper and lower case letters, '
                .'a number and a symbol, and must not be a known default.'
            );

            return null;
        }

        $confirmation = (string) $this->secret('Confirm New Password');
        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return null;
        }

        return $password;
    }

    private function isStrongPassword(string $password): bool
    {
        if (mb_strlen($password) < 12
            || preg_match('/[a-z]/', $password) !== 1
            || preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/\d/', $password) !== 1
            || preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?~]/', $password) !== 1
            || preg_match('/^(\d+|(.)\2+)$/', $password) === 1
        ) {
            return false;
        }

        $lower = strtolower($password);

        foreach (self::WEAK_PASSWORD_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                return false;
            }
        }

        return true;
    }
}
