<?php

namespace App\Models;

use App\Enums\MarkEntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mark extends Model
{
    protected $fillable = [
        'mark_sheet_id',
        'exam_id',
        'exam_subject_id',
        'classroom_id',
        'enrollment_id',
        'student_id',
        'entry_state',
        'written_marks',
        'mcq_marks',
        'practical_marks',
        'total_marks',
        'entered_by',
        'entered_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_state' => MarkEntryState::class,
            'written_marks' => 'decimal:2',
            'mcq_marks' => 'decimal:2',
            'practical_marks' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'entered_at' => 'datetime',
        ];
    }

    public function markSheet(): BelongsTo
    {
        return $this->belongsTo(MarkSheet::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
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

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function correctionLogs(): HasMany
    {
        return $this->hasMany(MarkCorrectionLog::class, 'mark_id')
            ->latest('corrected_at');
    }
}
