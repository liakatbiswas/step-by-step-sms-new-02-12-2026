<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplication extends Model
{
    protected $table = 'admission_applications';

    public const STATUS_PENDING = 'pending';

    protected $fillable = [
        'application_number',
        'academic_year_id',
        'school_class_id',
        'preferred_shift_id',
        'preferred_group',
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
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
        'guardian_email',
        'guardian_occupation',
        'guardian_address',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'preferred_group' => AcademicGroup::class,
            'date_of_birth' => 'date',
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
}
