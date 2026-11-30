<?php

namespace App\Http\Requests\Admin;

use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subjects.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $paperNumber = $this->filled('paper_number') ? (int) $this->input('paper_number') : null;
        $paperGroupCode = $paperNumber !== null && $this->filled('paper_group_code')
            ? strtoupper(trim((string) $this->input('paper_group_code')))
            : null;

        $this->merge([
            'subject_code' => strtoupper(trim((string) $this->input('subject_code'))),
            'paper_number' => $paperNumber,
            'paper_group_code' => $paperGroupCode,
            'display_order' => $this->filled('display_order') ? (int) $this->input('display_order') : 0,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return [
            'subject_name' => ['required', 'string', 'max:120'],
            'subject_name_bn' => ['nullable', 'string', 'max:120'],
            'subject_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('subjects', 'subject_code')->ignore($subject?->id),
            ],
            'paper_number' => ['nullable', 'integer', Rule::in([1, 2])],
            'paper_group_code' => [
                Rule::requiredIf(fn () => $this->input('paper_number') !== null),
                'nullable',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
            ],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'paper_group_code.required' => __('Paper group code is required when 1st or 2nd paper is selected.'),
            'paper_group_code.regex' => __('Paper group code may only contain uppercase letters, numbers, hyphens, and underscores.'),
        ];
    }
}
