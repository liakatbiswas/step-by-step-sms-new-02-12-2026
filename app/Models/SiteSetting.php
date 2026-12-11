<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $fillable = [
        'school_name_en',
        'school_name_bn',
        'ein',
        'school_code',
        'established_year',
        'tagline_en',
        'tagline_bn',
        'motto_en',
        'motto_bn',
        'footer_note_en',
        'footer_note_bn',
        'logo_path',
        'favicon_path',
        'social_links',
        'show_notice_board',
        'show_contact_page',
        'show_selected_list',
        'show_online_admission',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'established_year' => 'integer',
            'social_links' => 'array',
            'show_notice_board' => 'boolean',
            'show_contact_page' => 'boolean',
            'show_selected_list' => 'boolean',
            'show_online_admission' => 'boolean',
        ];
    }

    /** Single settings row; falls back to safe defaults when it does not exist yet. */
    public static function current(): self
    {
        if (! Schema::hasTable('site_settings')) {
            return static::defaults();
        }

        return static::query()->first() ?? static::defaults();
    }

    /** @return self Unsaved model with safe public defaults. */
    public static function defaults(): self
    {
        return new static([
            'school_name_en' => 'Nasirabad Girls\' High School',
            'school_name_bn' => 'নাসিরাবাদ বালিকা উচ্চ বিদ্যালয়',
            'ein' => '111846',
            'school_code' => '1084',
            'established_year' => 1964,
            'tagline_en' => 'Nurturing curious minds since 1964.',
            'tagline_bn' => '১৯৬৪ সাল থেকে কৌতূহলী মনকে লালন করে আসছি।',
            'motto_en' => 'Knowledge · Character · Creativity',
            'motto_bn' => 'জ্ঞান · চরিত্র · সৃজনশীলতা',
            'show_notice_board' => true,
            'show_contact_page' => true,
            'show_selected_list' => true,
            'show_online_admission' => true,
        ]);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function localizedSchoolName(): string
    {
        return $this->localized('school_name');
    }

    public function localizedTagline(): string
    {
        return $this->localized('tagline');
    }

    public function localizedMotto(): string
    {
        return $this->localized('motto');
    }

    public function localizedFooterNote(): string
    {
        return $this->localized('footer_note');
    }

    /** @return list<array{label: string, url: string}> */
    public function socialLinks(): array
    {
        $labels = [
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'youtube' => 'YouTube',
            'whatsapp' => 'WhatsApp',
        ];

        return collect($this->social_links ?? [])
            ->only(array_keys($labels))
            ->filter(fn ($url): bool => is_string($url) && preg_match('/^https?:\/\//i', $url) === 1)
            ->map(fn ($url, string $key): array => [
                'key' => $key,
                'label' => __($labels[$key] ?? ucfirst($key)),
                'url' => $url,
            ])
            ->values()
            ->all();
    }

    public function logoUrl(): string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : asset('logo.jpg');
    }

    public function faviconUrl(): string
    {
        return $this->favicon_path
            ? Storage::disk('public')->url($this->favicon_path)
            : asset('favicon.ico');
    }

    private function localized(string $field): string
    {
        $value = $this->{"{$field}_".app()->getLocale()} ?: $this->{"{$field}_en"};

        return (string) $value;
    }
}
