<?php

namespace App\Http\Requests\Admin;

use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $isCurrent = $this->boolean('is_current');

        $this->merge([
            'academic_year_name' => is_string($this->academic_year_name)
                ? trim($this->academic_year_name)
                : $this->academic_year_name,
            'start_date' => is_string($this->start_date) && trim($this->start_date) !== ''
                ? trim($this->start_date)
                : null,
            'end_date' => is_string($this->end_date) && trim($this->end_date) !== ''
                ? trim($this->end_date)
                : null,
            'is_current' => $isCurrent,
            'is_active' => $isCurrent ? true : $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $academicYear = $this->route('academic_year');
        $academicYearId = $academicYear instanceof AcademicYear ? $academicYear->id : $academicYear;

        return [
            'academic_year_name' => ['required', 'string', 'max:100', Rule::unique('academic_years', 'academic_year_name')->ignore($academicYearId)],
            'year' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('academic_years', 'year')->ignore($academicYearId)],
            'start_date' => ['nullable', 'date'],
            'end_date' => array_values(array_filter(['nullable', 'date', $this->filled('start_date') ? 'after:start_date' : null])),
            'is_current' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'academic_year_name' => __('Academic Year Name'),
            'year' => __('Year'),
            'start_date' => __('Start Date'),
            'end_date' => __('End Date'),
            'is_current' => __('Current Academic Year'),
            'is_active' => __('Status'),
        ];
    }
}
