<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $table = 'enrollments';

    public const STATUS_ACTIVE = EnrollmentStatus::Active;

    public const STATUS_TRANSFERRED = EnrollmentStatus::Transferred;

    public const STATUS_PROMOTED = EnrollmentStatus::Promoted;

    public const STATUS_LEFT = EnrollmentStatus::Left;

    public const STATUS_COMPLETED = EnrollmentStatus::Completed;

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'classroom_id',
        'class_roll',
        'academic_group',
        'status',
        'enrolled_at',
        'is_capacity_override',
        'capacity_override_reason',
        'capacity_override_by',
        'capacity_override_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'class_roll' => 'integer',
            'academic_group' => AcademicGroup::class,
            'status' => EnrollmentStatus::class,
            'enrolled_at' => 'date',
            'is_capacity_override' => 'boolean',
            'capacity_override_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function capacityOverrideBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'capacity_override_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fourthSubject(): HasOne
    {
        return $this->hasOne(StudentFourthSubject::class);
    }

    public function promotion(): HasOne
    {
        return $this->hasOne(Promotion::class, 'source_enrollment_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
