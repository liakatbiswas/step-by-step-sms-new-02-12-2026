<?php

namespace App\Models;

use App\Enums\ResultPublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResultPublication extends Model
{
    protected $fillable = [
        'result_scheme_id',
        'academic_year_id',
        'school_class_id',
        'status',
        'calculated_by',
        'calculated_at',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ResultPublicationStatus::class,
            'calculated_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function resultScheme(): BelongsTo
    {
        return $this->belongsTo(ResultScheme::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function studentResults(): HasMany
    {
        return $this->hasMany(StudentResult::class);
    }

    public function calculatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isPublished(): bool
    {
        return $this->status === ResultPublicationStatus::Published;
    }

    public function correctionLogs(): HasMany
    {
        return $this->hasMany(MarkCorrectionLog::class, 'result_publication_id')
            ->latest('corrected_at');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ResultPublicationRevision::class, 'result_publication_id')
            ->orderByDesc('revision_number');
    }
}
