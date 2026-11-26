<?php

namespace App\Http\Requests\Admin;

use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classroom = $this->route('classroom');
        $classroomId = $classroom instanceof Classroom ? $classroom->id : $classroom;

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
                Rule::unique('classrooms', 'section_id')
                    ->where(fn ($query) => $query
                        ->where('academic_year_id', $this->input('academic_year_id'))
                        ->where('school_class_id', $this->input('school_class_id'))
                        ->where('shift_id', $this->input('shift_id')))
                    ->ignore($classroomId),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section_id.unique' => __('A classroom with this academic year, class, shift, and section already exists.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'academic_year_id' => __('Academic Year'),
            'school_class_id' => __('School Class'),
            'shift_id' => __('Shift'),
            'section_id' => __('Section'),
            'capacity' => __('Seat Capacity'),
            'is_active' => __('Status'),
        ];
    }
}
