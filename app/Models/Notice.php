<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Notice extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_en',
        'title_bn',
        'body_en',
        'body_bn',
        'category_en',
        'category_bn',
        'pdf_path',
        'published_date',
        'is_published',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'published_date' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('published_date')->orderByDesc('id');
    }

    public function localizedTitle(): string
    {
        return $this->localized('title');
    }

    public function localizedBody(): string
    {
        return $this->localized('body');
    }

    public function localizedCategory(): string
    {
        return $this->localized('category');
    }

    public function hasPdf(): bool
    {
        return is_string($this->pdf_path) && $this->pdf_path !== '';
    }

    public function pdfUrl(): string
    {
        return route('notices.pdf', $this);
    }

    public function pdfFilename(): string
    {
        $name = Str::slug($this->localizedTitle());

        return ($name !== '' ? $name : 'notice').'.pdf';
    }

    private function localized(string $field): string
    {
        $value = $this->{"{$field}_".app()->getLocale()} ?: $this->{"{$field}_en"};

        return (string) $value;
    }
}
