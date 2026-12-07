<?php

namespace App\Actions\Guardian;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LinkGuardianToStudentAction
{
    /**
     * Verify guardian details, create or reuse user account, and link to student.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     guardian: Guardian,
     *     created_new_account: bool,
     *     attached_guardian_role: bool,
     *     temporary_password: string|null,
     *     expires_at: Carbon|null
     * }
     */
    public function execute(Student $student, array $data, User $actor): array
    {
        return DB::transaction(function () use ($student, $data, $actor): array {
            $phone = $data['phone'];
            $email = $data['email'] ?? null;
            $now = now('Asia/Dhaka');

            $existingUser = User::query()
                ->where('verified_phone', $phone)
                ->lockForUpdate()
                ->first();

            $createdNewAccount = false;
            $attachedGuardianRole = false;
            $plainTemporaryPassword = null;
            $expiresAt = null;

            if ($existingUser) {
                // Prevent linking a pure student account as a guardian
                if (
                    $existingUser->hasRole('student')
                    && ! $existingUser->hasAnyRole(['super-admin', 'admin', 'teacher', 'clerk', 'staff', 'guardian'])
                ) {
                    throw ValidationException::withMessages([
                        'phone' => __('This verified mobile number belongs to a student account and cannot be used as a guardian account.'),
                    ]);
                }

                if (! $existingUser->hasRole('guardian')) {
                    if (! $actor->hasRole('super-admin') && ! $actor->can('guardians.assign-role')) {
                        throw ValidationException::withMessages([
                            'phone' => __('This verified mobile number belongs to an existing user (:name). Only Super Admin can attach the Guardian role to an existing account.', [
                                'name' => $existingUser->name,
                            ]),
                        ]);
                    }

                    $existingUser->assignRole('guardian');
                    $attachedGuardianRole = true;
                }

                $user = $existingUser;
            } else {
                if (! $actor->can('guardians.create-account')) {
                    throw ValidationException::withMessages([
                        'phone' => __('You are not allowed to create a new Guardian account.'),
                    ]);
                }

                // Check optional email uniqueness before creating a new user
                if ($email !== null && User::query()->where('email', $email)->exists()) {
                    throw ValidationException::withMessages([
                        'email' => __('This email address is already used by another account.'),
                    ]);
                }

                $plainTemporaryPassword = $this->generateReadableTemporaryPassword();
                $expiresAt = $now->copy()->addHours(24);

                try {
                    $user = User::create([
                        'name' => $data['name'],
                        'email' => $email,
                        'phone' => $phone,
                        'verified_phone' => $phone,
                        'phone_verified_at' => $now,
                        'password' => Hash::make($plainTemporaryPassword),
                        'is_active' => true,
                        'must_change_password' => true,
                        'temporary_password_expires_at' => $expiresAt,
                        'auth_version' => 1,
                    ]);

                    $user->assignRole('guardian');
                    $createdNewAccount = true;
                } catch (UniqueConstraintViolationException) {
                    // Another concurrent guardian link created the account first.
                    // Reuse that account instead of surfacing a unique-index 500.
                    $user = User::query()
                        ->where('verified_phone', $phone)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (! $user->hasRole('guardian') && ($actor->hasRole('super-admin') || $actor->can('guardians.assign-role'))) {
                        $user->assignRole('guardian');
                        $attachedGuardianRole = true;
                    }

                    // Our generated password was never stored and must not be shown.
                    $plainTemporaryPassword = null;
                    $expiresAt = null;
                    $createdNewAccount = false;
                }
            }

            $guardian = Guardian::query()->where('user_id', $user->id)->first();

            if (! $guardian) {
                $guardian = Guardian::create([
                    'user_id' => $user->id,
                    'occupation' => $data['occupation'] ?? null,
                    'address' => $data['address'] ?? null,
                    'verified_by' => $actor->id,
                    'verified_at' => $now,
                ]);
            } else {
                $guardian->update([
                    'occupation' => $data['occupation'] ?? $guardian->occupation,
                    'address' => $data['address'] ?? $guardian->address,
                ]);
            }

            $isPrimary = (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                DB::table('guardian_student')
                    ->where('student_id', $student->id)
                    ->where('guardian_id', '!=', $guardian->id)
                    ->update(['is_primary' => false]);
            }

            $alreadyLinked = $student->guardians()->where('guardians.id', $guardian->id)->exists();

            if ($alreadyLinked) {
                $student->guardians()->updateExistingPivot($guardian->id, [
                    'relationship' => $data['relationship'],
                    'is_primary' => $isPrimary,
                ]);
            } else {
                $student->guardians()->attach($guardian->id, [
                    'relationship' => $data['relationship'],
                    'is_primary' => $isPrimary,
                    'linked_by' => $actor->id,
                    'linked_at' => $now,
                ]);
            }

            return [
                'guardian' => $guardian->load('user'),
                'created_new_account' => $createdNewAccount,
                'attached_guardian_role' => $attachedGuardianRole,
                'temporary_password' => $plainTemporaryPassword,
                'expires_at' => $expiresAt,
            ];
        });
    }

    private function generateReadableTemporaryPassword(int $length = 10): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $password = '';
        $maxIndex = strlen($chars) - 1;

        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, $maxIndex)];
        }

        return $password;
    }
}
