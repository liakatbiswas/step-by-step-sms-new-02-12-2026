<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultSchemeExam extends Model
{
    protected $fillable = [
        'result_scheme_id',
        'exam_id',
        'weight_percent',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'weight_percent' => 'decimal:2',
            'is_primary' => 'boolean',
        ];
    }

    public function resultScheme(): BelongsTo
    {
        return $this->belongsTo(ResultScheme::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
