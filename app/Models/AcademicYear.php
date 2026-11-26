<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $table = 'academic_years';

    protected $fillable = [
        'academic_year_name',
        'year',
        'start_date',
        'end_date',
        'is_current',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('year');
    }

    public function formattedDateRange(): ?string
    {
        if (! $this->start_date && ! $this->end_date) {
            return null;
        }

        $start = $this->start_date ? $this->start_date->format('d M Y') : '—';
        $end = $this->end_date ? $this->end_date->format('d M Y') : '—';

        return "{$start} - {$end}";
    }
}
