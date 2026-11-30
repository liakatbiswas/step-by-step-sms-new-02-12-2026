<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'subject_name',
        'subject_name_bn',
        'subject_code',
        'paper_number',
        'paper_group_code',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'paper_number' => 'integer',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function academicSubjects(): HasMany
    {
        return $this->hasMany(AcademicSubject::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('subject_code')->orderBy('subject_name');
    }

    public function displayName(): string
    {
        if (app()->getLocale() === 'bn' && filled($this->subject_name_bn)) {
            return $this->subject_name_bn;
        }

        return $this->subject_name;
    }

    public function paperLabel(): ?string
    {
        return match ($this->paper_number) {
            1 => __('1st Paper'),
            2 => __('2nd Paper'),
            default => null,
        };
    }
}
