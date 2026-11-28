<?php

namespace App\Http\Requests\Concerns;

trait HasParentValidationRules
{
    /**
     * @return array<string, mixed>
     */
    protected function normalizedParentInputs(): array
    {
        $cleanString = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;
        $cleanPhone = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? preg_replace('/\s+/', '', trim($v)) : null;
        $cleanEmail = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? strtolower(trim($v)) : null;

        return [
            'father_name_bn' => $cleanString($this->input('father_name_bn')),
            'father_name_en' => $cleanString($this->input('father_name_en')),
            'father_phone' => $cleanPhone($this->input('father_phone')),
            'father_nid' => $cleanString($this->input('father_nid')),
            'father_email' => $cleanEmail($this->input('father_email')),
            'father_occupation' => $cleanString($this->input('father_occupation')),
            'father_education' => $cleanString($this->input('father_education')),

            'mother_name_bn' => $cleanString($this->input('mother_name_bn')),
            'mother_name_en' => $cleanString($this->input('mother_name_en')),
            'mother_phone' => $cleanPhone($this->input('mother_phone')),
            'mother_nid' => $cleanString($this->input('mother_nid')),
            'mother_email' => $cleanEmail($this->input('mother_email')),
            'mother_occupation' => $cleanString($this->input('mother_occupation')),
            'mother_education' => $cleanString($this->input('mother_education')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function parentRules(): array
    {
        return [
            'father_name_bn' => ['required', 'string', 'max:150'],
            'father_name_en' => ['required', 'string', 'max:150'],
            'father_phone' => ['nullable', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'father_nid' => ['nullable', 'string', 'max:30'],
            'father_email' => ['nullable', 'email', 'max:150'],
            'father_occupation' => ['nullable', 'string', 'max:150'],
            'father_education' => ['nullable', 'string', 'max:150'],
            'father_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'mother_name_bn' => ['required', 'string', 'max:150'],
            'mother_name_en' => ['required', 'string', 'max:150'],
            'mother_phone' => ['nullable', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'mother_nid' => ['nullable', 'string', 'max:30'],
            'mother_email' => ['nullable', 'email', 'max:150'],
            'mother_occupation' => ['nullable', 'string', 'max:150'],
            'mother_education' => ['nullable', 'string', 'max:150'],
            'mother_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function parentMessages(): array
    {
        return [
            'father_phone.regex' => __('Please enter a valid 11-digit Bangladesh mobile number (e.g. 01712345678).'),
            'mother_phone.regex' => __('Please enter a valid 11-digit Bangladesh mobile number (e.g. 01712345678).'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function parentAttributes(): array
    {
        return [
            'father_name_bn' => __('Father\'s Name (Bangla)'),
            'father_name_en' => __('Father\'s Name (English)'),
            'father_phone' => __('Father\'s Mobile'),
            'father_nid' => __('Father\'s NID'),
            'father_email' => __('Father\'s Email'),
            'father_occupation' => __('Father\'s Occupation'),
            'father_education' => __('Father\'s Education'),
            'father_photo' => __('Father\'s Photo'),
            'mother_name_bn' => __('Mother\'s Name (Bangla)'),
            'mother_name_en' => __('Mother\'s Name (English)'),
            'mother_phone' => __('Mother\'s Mobile'),
            'mother_nid' => __('Mother\'s NID'),
            'mother_email' => __('Mother\'s Email'),
            'mother_occupation' => __('Mother\'s Occupation'),
            'mother_education' => __('Mother\'s Education'),
            'mother_photo' => __('Mother\'s Photo'),
        ];
    }
}
