<?php

namespace App\Http\Requests\Admin;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'school_class_name' => is_string($this->school_class_name)
                ? trim($this->school_class_name)
                : $this->school_class_name,
            'has_group' => $this->boolean('has_group'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $schoolClass = $this->route('school_class');
        $schoolClassId = $schoolClass instanceof SchoolClass ? $schoolClass->id : $schoolClass;

        return [
            'school_class_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('school_classes', 'school_class_name')->ignore($schoolClassId),
            ],
            'numeric_value' => [
                'required',
                'integer',
                'min:1',
                'max:12',
                Rule::unique('school_classes', 'numeric_value')->ignore($schoolClassId),
            ],
            'has_group' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'school_class_name' => __('Class Name'),
            'numeric_value' => __('Numeric Value'),
            'has_group' => __('Has Group'),
            'is_active' => __('Status'),
        ];
    }
}
