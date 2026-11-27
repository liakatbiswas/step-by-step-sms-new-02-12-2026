<?php

namespace App\Actions\Fortify;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticateUser
{
    public static function normalizeIdentifier(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim($value);

        if (str_contains($value, '@')) {
            return Str::lower($value);
        }

        $phone = User::normalizePhone($value);
        if (preg_match('/^01[3-9][0-9]{8}$/', $phone ?? '') === 1) {
            return $phone;
        }

        return Str::upper($value);
    }

    public function __invoke(Request $request): ?User
    {
        $login = trim((string) $request->input('login'));
        $password = (string) $request->input('password');
        $identifier = self::normalizeIdentifier($login);
        $user = null;

        // 1. Student Login via Permanent Student ID (e.g. NGHS20260600001)
        if (preg_match('/^NGHS\d{11}$/i', $login) === 1) {
            $student = Student::query()
                ->with('user')
                ->where('student_id', strtoupper($login))
                ->first();

            if ($student?->user && $student->user->hasRole('student')) {
                $user = $student->user;
            }
        } elseif (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            // 2. Administrative Login via Email (existing logic)
            $user = User::query()->where('email', $identifier)->first();
        } elseif (preg_match('/^01[3-9]\d{8}$/', $identifier) === 1) {
            // 3. Login via Verified Bangladesh Mobile Number (existing logic)
            $user = User::query()
                ->where('verified_phone', $identifier)
                ->where('phone', $identifier)
                ->whereNotNull('phone_verified_at')
                ->first();
        }

        if (! $user || ! $user->is_active || $user->temporaryPasswordHasExpired()) {
            return null;
        }

        return Hash::check($password, $user->password)
            ? $user
            : null;
    }
}
