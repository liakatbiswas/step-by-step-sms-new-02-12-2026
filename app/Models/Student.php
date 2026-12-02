<?php

namespace App\Models;

use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    protected $table = 'students';

    protected $fillable = [
        'user_id',
        'student_id',
        'admission_year',
        'admission_school_class_id',
        'admission_serial',
        'student_name_bn',
        'student_name_en',
        'gender',
        'date_of_birth',
        'religion',
        'present_address',
        'permanent_address',
        'birth_registration_no',
        'photo_path',
        'previous_school_name',
        'previous_class',
        'status',
        'admitted_at',
    ];

    protected function casts(): array
    {
        return [
            'admission_year' => 'integer',
            'admission_serial' => 'integer',
            'date_of_birth' => 'date',
            'status' => StudentStatus::class,
            'admitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admissionSchoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'admission_school_class_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->latestOfMany('id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class)->latest('approved_at');
    }

    public function enrollmentHistories(): HasMany
    {
        return $this->hasMany(EnrollmentHistory::class)->latest('id');
    }

    public function admissionApplication(): HasOne
    {
        return $this->hasOne(AdmissionApplication::class, 'admitted_student_id');
    }

    public function parents(): HasOne
    {
        return $this->hasOne(StudentParent::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot(['relationship', 'is_primary', 'linked_by', 'linked_at'])
            ->withTimestamps()
            ->orderByDesc('guardian_student.is_primary');
    }
}
