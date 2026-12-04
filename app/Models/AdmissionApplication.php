<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplication extends Model
{
    protected $table = 'admission_applications';

    public const STATUS_PENDING = ApplicationStatus::Pending;

    public const STATUS_SELECTED = ApplicationStatus::Selected;

    public const STATUS_REJECTED = ApplicationStatus::Rejected;

    public const STATUS_ADMITTED = ApplicationStatus::Admitted;

    protected $fillable = [
        'application_number',
        'academic_year_id',
        'school_class_id',
        'preferred_shift_id',
        'selected_shift_id',
        'preferred_group',
        'selected_group',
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
        'father_name_bn',
        'father_name_en',
        'father_phone',
        'father_nid',
        'father_email',
        'father_occupation',
        'father_education',
        'father_photo',
        'mother_name_bn',
        'mother_name_en',
        'mother_phone',
        'mother_nid',
        'mother_email',
        'mother_occupation',
        'mother_education',
        'mother_photo',
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
        'guardian_email',
        'guardian_occupation',
        'guardian_address',
        'status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'selected_published_at',
        'admitted_student_id',
        'admitted_by',
        'admitted_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'preferred_group' => AcademicGroup::class,
            'selected_group' => AcademicGroup::class,
            'status' => ApplicationStatus::class,
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
            'selected_published_at' => 'datetime',
            'admitted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function preferredShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'preferred_shift_id');
    }

    public function selectedShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'selected_shift_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePublishedSelected(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_SELECTED, self::STATUS_ADMITTED])
            ->whereNotNull('selected_published_at');
    }

    public function isEditable(): bool
    {
        return $this->status !== self::STATUS_ADMITTED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SELECTED => __('Selected'),
            self::STATUS_REJECTED => __('Rejected'),
            self::STATUS_ADMITTED => __('Admitted'),
            default => __('Pending'),
        };
    }

    public function admittedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'admitted_student_id');
    }

    public function admittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }
}
