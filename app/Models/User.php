<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'phone',
        'verified_phone',
        'phone_verified_at',
        'must_change_password',
        'temporary_password_expires_at',
        'auth_version',
        'avatar',
        'address',
        'bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'auth_version',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'temporary_password_expires_at' => 'datetime',
            'auth_version' => 'integer',
        ];
    }

    public function temporaryPasswordHasExpired(): bool
    {
        return $this->must_change_password
            && $this->temporary_password_expires_at !== null
            && $this->temporary_password_expires_at->lessThanOrEqualTo(now());
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $user->email = $user->email === null ? null : Str::lower(trim($user->email));
            $user->phone = static::normalizePhone($user->phone);

            // Reset verification whenever email or phone changes.
            if ($user->exists && $user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if ($user->exists && $user->isDirty('phone')) {
                $user->phone_verified_at = null;
                $user->verified_phone = null;
            }
        });
    }

    public static function normalizePhone(?string $phone): ?string
    {
        $phone = preg_replace('/[\s()-]+/', '', $phone ?? '');

        if (str_starts_with($phone, '+880')) {
            $phone = '0'.substr($phone, 4);
        } elseif (str_starts_with($phone, '880')) {
            $phone = '0'.substr($phone, 3);
        }

        return $phone === '' ? null : $phone;
    }

    public function requiresAdministrativeProfile(): bool
    {
        return $this->hasAnyRole(['super-admin', 'admin', 'teacher', 'clerk', 'staff']);
    }

    public function profileIsComplete(): bool
    {
        return filled($this->name)
            && filled($this->email)
            && preg_match('/^01[3-9][0-9]{8}$/', $this->phone ?? '') === 1;
    }

    public function contactsAreVerified(): bool
    {
        return $this->email_verified_at !== null
            && $this->phone_verified_at !== null
            && $this->phone !== null
            && $this->verified_phone === $this->phone;
    }

    public function profileIsReady(): bool
    {
        if ($this->requiresAdministrativeProfile()) {
            return $this->profileIsComplete() && $this->contactsAreVerified();
        }

        return filled($this->name);
    }

    public function classTeacherClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'class_teacher_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'teacher_user_id');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }
}
