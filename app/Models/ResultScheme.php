<?php

namespace App\Models;

use App\Enums\PaperEvaluationMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ResultScheme extends Model
{
    protected $fillable = [
        'academic_year_id',
        'school_class_id',
        'scheme_name',
        'scheme_name_bn',
        'is_annual_result',
        'paper_evaluation_mode',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_annual_result' => 'boolean',
            'paper_evaluation_mode' => PaperEvaluationMode::class,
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

    public function schemeExams(): HasMany
    {
        return $this->hasMany(ResultSchemeExam::class)->orderByDesc('is_primary')->orderByDesc('weight_percent');
    }

    public function publication(): HasOne
    {
        return $this->hasOne(ResultPublication::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayName(): string
    {
        if (app()->getLocale() === 'bn' && filled($this->scheme_name_bn)) {
            return $this->scheme_name_bn;
        }

        return $this->scheme_name;
    }
}
