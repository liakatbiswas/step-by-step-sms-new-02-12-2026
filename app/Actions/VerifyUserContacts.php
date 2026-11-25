<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyUserContacts
{
    public function handle(User $target, ?User $actor, string $field, string $expected): void
    {
        DB::transaction(function () use ($target, $actor, $field, $expected): void {
            $user = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($actor !== null) {
                abort_if($actor->is($user), 403, __('You cannot verify your own contact details.'));
                abort_if($user->hasRole('super-admin') && ! $actor->hasRole('super-admin'), 403);
            }

            abort_unless($user->is_active, 422);

            if (! in_array($field, ['email', 'phone'], true) || ! filled($user->{$field}) || $user->{$field} !== $expected) {
                throw ValidationException::withMessages([
                    'contact' => __('Contact details changed. Reload and check them again.'),
                ]);
            }

            if ($field === 'phone') {
                $duplicate = User::where('verified_phone', $user->phone)
                    ->whereKeyNot($user->id)
                    ->exists();

                if (preg_match('/^01[3-9][0-9]{8}$/', $user->phone) !== 1 || $duplicate) {
                    throw ValidationException::withMessages([
                        'contact' => __('This mobile number is invalid or already verified for another account.'),
                    ]);
                }

                $user->forceFill([
                    'verified_phone' => $user->phone,
                    'phone_verified_at' => now(),
                ])->save();
            } else {
                $user->forceFill([
                    'email_verified_at' => now(),
                ])->save();
            }
        });
    }
}
