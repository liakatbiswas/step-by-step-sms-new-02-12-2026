<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentResultSubject extends Model
{
    protected $fillable = [
        'student_result_id',
        'academic_subject_id',
        'subject_code_snapshot',
        'subject_name_snapshot',
        'subject_name_bn_snapshot',
        'paper_group_code',
        'is_combined_paper',
        'is_fourth_subject',
        'is_absent',
        'full_marks',
        'pass_marks',
        'written_marks',
        'mcq_marks',
        'practical_marks',
        'obtained_marks',
        'percentage',
        'letter_grade',
        'grade_point',
        'is_passed',
        'paper_breakdown',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_combined_paper' => 'boolean',
            'is_fourth_subject' => 'boolean',
            'is_absent' => 'boolean',
            'full_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'written_marks' => 'decimal:2',
            'mcq_marks' => 'decimal:2',
            'practical_marks' => 'decimal:2',
            'obtained_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passed' => 'boolean',
            'paper_breakdown' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function studentResult(): BelongsTo
    {
        return $this->belongsTo(StudentResult::class);
    }

    public function academicSubject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class);
    }

    public function displaySubjectName(): string
    {
        if (app()->getLocale() === 'bn' && filled($this->subject_name_bn_snapshot)) {
            return $this->subject_name_bn_snapshot;
        }

        return $this->subject_name_snapshot;
    }
}
