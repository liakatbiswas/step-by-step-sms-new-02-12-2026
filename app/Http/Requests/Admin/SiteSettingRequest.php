<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is enforced by the route middleware.
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'school_name_en', 'school_name_bn', 'ein', 'school_code',
            'tagline_en', 'tagline_bn', 'motto_en', 'motto_bn',
            'footer_note_en', 'footer_note_bn',
        ] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }

        $links = $this->input('social_links');
        if (is_array($links)) {
            // validated() keeps unlisted array keys, so whitelist before
            // validation to prevent arbitrary keys/URLs being persisted.
            $this->merge([
                'social_links' => array_intersect_key(
                    $links,
                    array_flip(['facebook', 'instagram', 'youtube', 'whatsapp'])
                ),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'school_name_en' => ['required', 'string', 'max:150'],
            'school_name_bn' => ['nullable', 'string', 'max:150'],
            'ein' => ['nullable', 'string', 'max:50'],
            'school_code' => ['nullable', 'string', 'max:50'],
            'established_year' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'tagline_en' => ['nullable', 'string', 'max:500'],
            'tagline_bn' => ['nullable', 'string', 'max:500'],
            'motto_en' => ['nullable', 'string', 'max:150'],
            'motto_bn' => ['nullable', 'string', 'max:150'],
            'footer_note_en' => ['nullable', 'string', 'max:200'],
            'footer_note_bn' => ['nullable', 'string', 'max:200'],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'favicon' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_favicon' => ['nullable', 'boolean'],
            'social_links' => ['nullable', 'array'],
            'social_links.facebook' => ['nullable', 'string', 'max:300', 'url', 'regex:/^https?:\/\//i'],
            'social_links.instagram' => ['nullable', 'string', 'max:300', 'url', 'regex:/^https?:\/\//i'],
            'social_links.youtube' => ['nullable', 'string', 'max:300', 'url', 'regex:/^https?:\/\//i'],
            'social_links.whatsapp' => ['nullable', 'string', 'max:300', 'url', 'regex:/^https?:\/\//i'],
            'show_notice_board' => ['nullable', 'boolean'],
            'show_contact_page' => ['nullable', 'boolean'],
            'show_selected_list' => ['nullable', 'boolean'],
            'show_online_admission' => ['nullable', 'boolean'],
        ];
    }
}
