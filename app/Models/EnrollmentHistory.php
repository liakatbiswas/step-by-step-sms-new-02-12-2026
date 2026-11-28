<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrollmentHistory extends Model
{
    protected $table = 'enrollment_histories';

    public const ACTION_ROLL_CHANGE = 'roll_change';

    public const ACTION_TRANSFER = 'transfer';

    public const ACTION_GROUP_CHANGE = 'group_change';

    public const ACTION_STATUS_CHANGE = 'status_change';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'action_type',
        'from_enrollment_id',
        'to_enrollment_id',
        'from_classroom_id',
        'to_classroom_id',
        'from_roll',
        'to_roll',
        'from_group',
        'to_group',
        'from_status',
        'to_status',
        'is_capacity_override',
        'capacity_override_reason',
        'effective_date',
        'reason',
        'performed_by',
    ];

    protected function casts(): array
    {
        return [
            'from_roll' => 'integer',
            'to_roll' => 'integer',
            'from_group' => AcademicGroup::class,
            'to_group' => AcademicGroup::class,
            'from_status' => StudentStatus::class,
            'to_status' => StudentStatus::class,
            'is_capacity_override' => 'boolean',
            'effective_date' => 'date',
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

    public function fromClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'from_classroom_id');
    }

    public function toClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'to_classroom_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function actionLabel(): string
    {
        return match ($this->action_type) {
            self::ACTION_ROLL_CHANGE => __('Class Roll Changed'),
            self::ACTION_TRANSFER => __('Shift / Section Transfer'),
            self::ACTION_GROUP_CHANGE => __('Academic Group Changed'),
            self::ACTION_STATUS_CHANGE => __('Student Status Changed'),
            default => ucfirst(str_replace('_', ' ', $this->action_type)),
        };
    }
}
