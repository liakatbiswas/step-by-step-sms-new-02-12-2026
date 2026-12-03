<?php

namespace App\Models;

use App\Enums\AcademicGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSubject extends Model
{
    protected $fillable = [
        'academic_year_id',
        'school_class_id',
        'subject_id',
        'academic_group',
        'academic_group_key',
        'is_compulsory',
        'is_fourth_subject_eligible',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'academic_group' => AcademicGroup::class,
            'is_compulsory' => 'boolean',
            'is_fourth_subject_eligible' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AcademicSubject $academicSubject): void {
            $academicSubject->academic_group_key = $academicSubject->academic_group?->value ?? 'all';
        });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function studentFourthSubjects(): HasMany
    {
        return $this->hasMany(StudentFourthSubject::class);
    }

    public function examSubjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForGroup(Builder $query, ?AcademicGroup $group): Builder
    {
        return $query->where(function (Builder $nested) use ($group): void {
            $nested->whereNull('academic_group');

            if ($group !== null) {
                $nested->orWhere('academic_group', $group->value);
            }
        });
    }

    public function groupLabel(): string
    {
        return $this->academic_group?->label() ?? __('Common (All Groups)');
    }

    public function matchesGroup(?AcademicGroup $group): bool
    {
        if ($this->academic_group === null) {
            return true;
        }

        return $group !== null && $this->academic_group === $group;
    }
}
