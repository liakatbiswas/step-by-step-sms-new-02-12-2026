<?php

namespace App\Http\Requests\Admin;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'section_name' => is_string($this->section_name)
                ? trim($this->section_name)
                : $this->section_name,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $section = $this->route('section');
        $sectionId = $section instanceof Section ? $section->id : $section;

        return [
            'section_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sections', 'section_name')->ignore($sectionId),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'section_name' => __('Section Name'),
            'is_active' => __('Status'),
        ];
    }
}
