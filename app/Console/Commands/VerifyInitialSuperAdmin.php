<?php

namespace App\Console\Commands;

use App\Actions\VerifyUserContacts;
use App\Models\User;
use Illuminate\Console\Command;

class VerifyInitialSuperAdmin extends Command
{
    protected $signature = 'sms:verify-super-admin {email? : Email of the Super Admin}';

    protected $description = 'Verify the initial Super Admin email and mobile number from the command line';

    public function handle(VerifyUserContacts $verify): int
    {
        $email = trim((string) ($this->argument('email') ?: config('permissions.super_admin.email')));

        if ($email === '') {
            $this->error('Provide a Super Admin email or configure SUPER_ADMIN_EMAIL first.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! $user->hasRole('super-admin')) {
            $this->error('Super Admin account not found.');

            return self::FAILURE;
        }

        if (! $user->profileIsComplete()) {
            $this->error('Please sign in and add a valid mobile number in My Profile first.');

            return self::FAILURE;
        }

        if ($user->email_verified_at === null) {
            $verify->handle($user, null, 'email', $user->email);
        }

        if ($user->phone_verified_at === null) {
            $verify->handle($user->fresh(), null, 'phone', $user->phone);
        }

        $this->info("Super Admin ({$user->email}) email and mobile number have been verified.");

        return self::SUCCESS;
    }
}
