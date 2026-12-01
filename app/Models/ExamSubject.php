<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    protected $fillable = [
        'exam_id',
        'academic_subject_id',
        'written_full_marks',
        'written_pass_marks',
        'mcq_full_marks',
        'mcq_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
        'total_full_marks',
        'total_pass_marks',
        'require_component_pass',
    ];

    protected function casts(): array
    {
        return [
            'written_full_marks' => 'decimal:2',
            'written_pass_marks' => 'decimal:2',
            'mcq_full_marks' => 'decimal:2',
            'mcq_pass_marks' => 'decimal:2',
            'practical_full_marks' => 'decimal:2',
            'practical_pass_marks' => 'decimal:2',
            'total_full_marks' => 'decimal:2',
            'total_pass_marks' => 'decimal:2',
            'require_component_pass' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ExamSubject $examSubject): void {
            $totalFull = round(
                (float) $examSubject->written_full_marks
                + (float) $examSubject->mcq_full_marks
                + (float) $examSubject->practical_full_marks,
                2
            );

            $examSubject->total_full_marks = number_format($totalFull, 2, '.', '');
        });
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function academicSubject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function hasWritten(): bool
    {
        return (float) $this->written_full_marks > 0;
    }

    public function hasMcq(): bool
    {
        return (float) $this->mcq_full_marks > 0;
    }

    public function hasPractical(): bool
    {
        return (float) $this->practical_full_marks > 0;
    }

    public static function formatMark(float|string|int|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}
