<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $table = 'classrooms';

    protected $fillable = [
        'academic_year_id',
        'school_class_id',
        'shift_id',
        'section_id',
        'class_teacher_id',
        'capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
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

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->where('status', Enrollment::STATUS_ACTIVE);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('classrooms.is_active', true);
    }

    public function displayLabel(): string
    {
        $parts = array_filter([
            $this->schoolClass?->school_class_name,
            $this->shift?->shift_name,
            $this->section ? __('Section').' '.$this->section->section_name : null,
        ]);

        $label = implode(' — ', $parts);

        if ($this->academicYear) {
            $label .= ' ('.$this->academicYear->academic_year_name.')';
        }

        return $label;
    }
}
