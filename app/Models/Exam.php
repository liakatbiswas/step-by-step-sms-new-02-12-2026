<?php

namespace App\Models;

use App\Enums\ExamType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'academic_year_id',
        'school_class_id',
        'exam_type',
        'exam_name',
        'exam_name_bn',
        'start_date',
        'end_date',
        'is_active',
        'is_mark_entry_open',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_type' => ExamType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'is_mark_entry_open' => 'boolean',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examSubjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class);
    }

    public function markSheets(): HasMany
    {
        return $this->hasMany(MarkSheet::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function displayName(): string
    {
        if (app()->getLocale() === 'bn' && filled($this->exam_name_bn)) {
            return $this->exam_name_bn;
        }

        return $this->exam_name;
    }
}
