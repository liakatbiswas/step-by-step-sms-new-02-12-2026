<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $fillable = [
        'academic_year_id',
        'classroom_id',
        'enrollment_id',
        'student_id',
        'attendance_date',
        'status',
        'remark',
        'recorded_by',
        'recorded_at',
        'last_corrected_by',
        'last_corrected_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => AttendanceStatus::class,
            'recorded_at' => 'datetime',
            'last_corrected_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function lastCorrectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_corrected_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class)->latest('corrected_at');
    }
}
