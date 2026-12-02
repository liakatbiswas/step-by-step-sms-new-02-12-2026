<?php

namespace App\Models;

use App\Enums\MarkEntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarkCorrectionLog extends Model
{
    protected $fillable = [
        'result_publication_id',
        'mark_id',
        'student_id',
        'exam_id',
        'exam_subject_id',
        'old_entry_state',
        'new_entry_state',
        'old_written_marks',
        'new_written_marks',
        'old_mcq_marks',
        'new_mcq_marks',
        'old_practical_marks',
        'new_practical_marks',
        'old_total_marks',
        'new_total_marks',
        'reason',
        'corrected_by',
        'corrected_at',
    ];

    protected function casts(): array
    {
        return [
            'old_entry_state' => MarkEntryState::class,
            'new_entry_state' => MarkEntryState::class,
            'old_written_marks' => 'float',
            'new_written_marks' => 'float',
            'old_mcq_marks' => 'float',
            'new_mcq_marks' => 'float',
            'old_practical_marks' => 'float',
            'new_practical_marks' => 'float',
            'old_total_marks' => 'float',
            'new_total_marks' => 'float',
            'corrected_at' => 'datetime',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(ResultPublication::class, 'result_publication_id');
    }

    public function mark(): BelongsTo
    {
        return $this->belongsTo(Mark::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
