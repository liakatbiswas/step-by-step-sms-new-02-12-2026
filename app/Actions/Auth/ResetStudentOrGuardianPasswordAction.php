<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetStudentOrGuardianPasswordAction
{
    /**
     * Issue a 24-hour temporary password for a Student or Guardian account.
     * Enforces Master Prompt §13: administrative accounts can only be reset by Super Admin.
     *
     * @return array{temporary_password: string, expires_at: Carbon}
     */
    public function execute(User $targetUser, User $actor): array
    {
        $adminRoles = ['super-admin', 'admin', 'teacher', 'clerk', 'staff'];

        if ($targetUser->hasAnyRole($adminRoles) && ! $actor->hasRole('super-admin')) {
            throw ValidationException::withMessages([
                'password' => __('This account holds an administrative role. Only Super Admin can reset its password.'),
            ]);
        }

        if (! $targetUser->hasAnyRole(['student', 'guardian'])) {
            throw ValidationException::withMessages([
                'password' => __('Target user is not a student or guardian account.'),
            ]);
        }

        $plainTemporaryPassword = $this->generateReadableTemporaryPassword();
        $expiresAt = now('Asia/Dhaka')->addHours(24);

        $targetUser->forceFill([
            'password' => Hash::make($plainTemporaryPassword),
            'must_change_password' => true,
            'temporary_password_expires_at' => $expiresAt,
            'auth_version' => ((int) ($targetUser->auth_version ?? 1)) + 1,
            'remember_token' => null,
        ])->save();

        return [
            'temporary_password' => $plainTemporaryPassword,
            'expires_at' => $expiresAt,
        ];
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
