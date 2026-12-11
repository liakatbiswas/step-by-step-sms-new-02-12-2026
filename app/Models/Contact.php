<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $fillable = [
        'label_en',
        'label_bn',
        'person_name_en',
        'person_name_bn',
        'person_designation_en',
        'person_designation_bn',
        'address_en',
        'address_bn',
        'phone',
        'email',
        'office_hours_en',
        'office_hours_bn',
        'map_url',
        'latitude',
        'longitude',
        'map_embed_url',
        'sort_order',
        'is_published',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function localizedLabel(): string
    {
        return $this->localized('label');
    }

    public function localizedAddress(): string
    {
        return $this->localized('address');
    }

    public function localizedOfficeHours(): string
    {
        return $this->localized('office_hours');
    }

    public function localizedPersonName(): string
    {
        return $this->localized('person_name');
    }

    public function localizedPersonDesignation(): string
    {
        return $this->localized('person_designation');
    }

    public function phoneHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }

    public function emailHref(): string
    {
        return 'mailto:'.$this->email;
    }

    public function hasMapLink(): bool
    {
        return is_string($this->map_url) && str_starts_with($this->map_url, 'https://');
    }

    /** Latitude/longitude pair as used by Google Maps, e.g. 24.7515773,90.4015910. */
    public function coordinates(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return sprintf('%.7f,%.7f', $this->latitude, $this->longitude);
    }

    /** Opens Google Maps with turn-by-turn directions to these coordinates. */
    public function directionsUrl(): ?string
    {
        $coordinates = $this->coordinates();

        return $coordinates !== null
            ? 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($coordinates)
            : null;
    }

    /** Embed URL for the public map iframe: coordinates → embed URL → address. */
    public function mapEmbedUrl(): ?string
    {
        $coordinates = $this->coordinates();
        if ($coordinates !== null) {
            return 'https://www.google.com/maps?q='.rawurlencode($coordinates).'&output=embed';
        }

        if (is_string($this->map_embed_url) && str_starts_with($this->map_embed_url, 'https://')) {
            return $this->map_embed_url;
        }

        $address = $this->localizedAddress();

        return $address !== ''
            ? 'https://www.google.com/maps?q='.rawurlencode($address).'&output=embed'
            : null;
    }

    private function localized(string $field): string
    {
        $value = $this->{"{$field}_".app()->getLocale()} ?: $this->{"{$field}_en"};

        return (string) $value;
    }
}
