<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentResult extends Model
{
    protected $fillable = [
        'result_publication_id',
        'academic_year_id',
        'school_class_id',
        'shift_id',
        'classroom_id',
        'enrollment_id',
        'student_id',
        'academic_group',
        'class_roll_snapshot',
        'total_full_marks',
        'compulsory_total_marks',
        'total_marks',
        'gpa_without_fourth',
        'fourth_subject_bonus_gp',
        'gpa',
        'letter_grade',
        'is_passed',
        'failed_compulsory_count',
        'merit_position',
    ];

    protected function casts(): array
    {
        return [
            'academic_group' => AcademicGroup::class,
            'class_roll_snapshot' => 'integer',
            'total_full_marks' => 'decimal:2',
            'compulsory_total_marks' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'gpa_without_fourth' => 'decimal:2',
            'fourth_subject_bonus_gp' => 'decimal:2',
            'gpa' => 'decimal:2',
            'is_passed' => 'boolean',
            'failed_compulsory_count' => 'integer',
            'merit_position' => 'integer',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(ResultPublication::class, 'result_publication_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(StudentResultSubject::class)->orderBy('is_fourth_subject')->orderBy('sort_order')->orderBy('id');
    }
}
