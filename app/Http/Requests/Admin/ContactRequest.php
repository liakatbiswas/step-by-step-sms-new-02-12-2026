<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is enforced by the route middleware.
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'label_en', 'label_bn', 'address_bn', 'person_name_en', 'person_name_bn',
            'person_designation_en', 'person_designation_bn', 'phone', 'email',
            'office_hours_en', 'office_hours_bn', 'map_url', 'map_embed_url',
            'latitude', 'longitude',
        ] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }

        if ($this->filled('email')) {
            $this->merge(['email' => strtolower($this->string('email')->value())]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label_en' => ['required', 'string', 'max:120'],
            'label_bn' => ['nullable', 'string', 'max:120'],
            'address_en' => ['required', 'string', 'max:1000'],
            'address_bn' => ['nullable', 'string', 'max:1000'],
            'person_name_en' => ['nullable', 'string', 'max:120'],
            'person_name_bn' => ['nullable', 'string', 'max:120'],
            'person_designation_en' => ['nullable', 'string', 'max:120'],
            'person_designation_bn' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'office_hours_en' => ['nullable', 'string', 'max:160'],
            'office_hours_bn' => ['nullable', 'string', 'max:160'],
            'map_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
            'map_embed_url' => ['nullable', 'string', 'max:500', 'regex:/^https:\/\//i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('phone') && ! $this->filled('email')) {
                $message = __('Provide at least a phone number or an email address.');
                $validator->errors()->add('phone', $message);
                $validator->errors()->add('email', $message);
            }

            if ($this->filled('latitude') !== $this->filled('longitude')) {
                $message = __('Provide both latitude and longitude.');
                $validator->errors()->add('latitude', $message);
                $validator->errors()->add('longitude', $message);
            }
        });
    }
}
