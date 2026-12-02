<?php

namespace App\Models;

use App\Enums\PromotionDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = [
        'source_academic_year_id',
        'target_academic_year_id',
        'source_enrollment_id',
        'target_enrollment_id',
        'student_id',
        'result_publication_id',
        'decision',
        'is_exceptional',
        'reason',
        'capacity_override',
        'capacity_override_reason',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => PromotionDecision::class,
            'is_exceptional' => 'boolean',
            'capacity_override' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function sourceAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'source_academic_year_id');
    }

    public function targetAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'target_academic_year_id');
    }

    public function sourceEnrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'source_enrollment_id');
    }

    public function targetEnrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'target_enrollment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function resultPublication(): BelongsTo
    {
        return $this->belongsTo(ResultPublication::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
