<?php

namespace App\Console\Commands;

use App\Actions\VerifyUserContacts;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class VerifyInitialSuperAdmin extends Command
{
    protected $signature = 'sms:verify-super-admin
                            {email? : Email of the Super Admin, or the mobile number to set}
                            {phone? : Bangladeshi mobile number to set before verification}
                            {--force : Confirm changing the Super Admin mobile number in production}';

    protected $description = 'Verify the initial Super Admin email and mobile number from the command line';

    public function handle(VerifyUserContacts $verify): int
    {
        $emailArgument = trim((string) ($this->argument('email') ?? ''));
        $phoneArgument = trim((string) ($this->argument('phone') ?? ''));

        // Convenience: allow `php artisan sms:verify-super-admin 01712345678`
        // where the first (and only) argument is the mobile number, not an email.
        if ($phoneArgument === '' && $emailArgument !== '' && filter_var($emailArgument, FILTER_VALIDATE_EMAIL) === false) {
            $phoneArgument = $emailArgument;
            $emailArgument = '';
        }

        $email = $emailArgument !== ''
            ? $emailArgument
            : trim((string) config('permissions.super_admin.email'));

        if ($email === '') {
            $this->error('Provide a Super Admin email or configure SUPER_ADMIN_EMAIL first.');

            return self::FAILURE;
        }

        $phone = null;
        if ($phoneArgument !== '') {
            $phone = User::normalizePhone($phoneArgument);

            if (preg_match('/^01[3-9][0-9]{8}$/', $phone ?? '') !== 1) {
                $this->error('Invalid mobile number. Use the Bangladeshi format 01XXXXXXXXX (e.g. 01712345678).');

                return self::FAILURE;
            }
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! $user->hasRole('super-admin')) {
            $this->error('Super Admin account not found.');

            return self::FAILURE;
        }

        if ($phone !== null && $phone !== $user->phone) {
            // The mobile number is a login identifier. In production, require
            // an explicit opt-in so an accidental CLI run cannot change it.
            if (app()->isProduction() && ! $this->option('force')) {
                $this->error(
                    'Refusing to change the Super Admin mobile number in production without --force. '
                    .'Verify it through /admin/contact-verifications, or re-run with --force for an intentional CLI bootstrap.'
                );

                return self::FAILURE;
            }

            $user->phone = $phone;
            // The model hook clears phone_verified_at/verified_phone when the phone changes.
            $user->save();
            $this->info("Mobile number set to {$phone}.");
        }

        if (! $user->fresh()->profileIsComplete()) {
            $this->error('Add a valid mobile number first, e.g. php artisan sms:verify-super-admin 01712345678');

            return self::FAILURE;
        }

        try {
            if ($user->email_verified_at === null) {
                $verify->handle($user->fresh(), null, 'email', $user->email);
            }

            if ($user->fresh()->phone_verified_at === null) {
                $verify->handle($user->fresh(), null, 'phone', $user->phone);
            }
        } catch (ValidationException $exception) {
            $this->error($exception->errors()['contact'][0] ?? 'Contact verification failed.');

            return self::FAILURE;
        }

        $this->info("Super Admin ({$user->email}) email and mobile number have been verified.");

        return self::SUCCESS;
    }
}
