<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $table = 'school_classes';

    protected $fillable = [
        'school_class_name',
        'numeric_value',
        'has_group',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'numeric_value' => 'integer',
            'has_group' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('numeric_value');
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    /**
     * Two-digit numeric class code used for permanent Student IDs (e.g. 6 -> "06").
     */
    public function studentIdClassCode(): string
    {
        return str_pad((string) $this->numeric_value, 2, '0', STR_PAD_LEFT);
    }
}
