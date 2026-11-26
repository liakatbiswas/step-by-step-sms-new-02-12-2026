<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Shift extends Model
{
    protected $table = 'shifts';

    protected $fillable = [
        'shift_name',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByRaw('start_time IS NULL, start_time ASC, shift_name ASC');
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function formattedTimeRange(): ?string
    {
        if (! $this->start_time && ! $this->end_time) {
            return null;
        }

        $start = $this->start_time ? Carbon::parse($this->start_time)->format('h:i A') : '—';
        $end = $this->end_time ? Carbon::parse($this->end_time)->format('h:i A') : '—';

        return "{$start} - {$end}";
    }
}
