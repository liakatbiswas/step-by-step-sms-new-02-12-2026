<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('guardians.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : null,
            'phone' => is_string($this->phone) ? preg_replace('/\s+/', '', trim($this->phone)) : null,
            'email' => is_string($this->email) && trim($this->email) !== ''
                ? strtolower(trim($this->email))
                : null,
            'occupation' => is_string($this->occupation) && trim($this->occupation) !== ''
                ? trim($this->occupation)
                : null,
            'address' => is_string($this->address) && trim($this->address) !== ''
                ? trim($this->address)
                : null,
            'is_primary' => $this->boolean('is_primary'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', Rule::in(['father', 'mother', 'brother', 'sister', 'uncle', 'aunt', 'other'])],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_primary' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Please enter a valid 11-digit Bangladesh mobile number (e.g. 01712345678).'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('Guardian Name'),
            'relationship' => __('Relationship with Student'),
            'phone' => __('Verified Mobile Number'),
            'email' => __('Email'),
            'occupation' => __('Occupation'),
            'address' => __('Address'),
            'is_primary' => __('Primary Guardian'),
        ];
    }
}
