<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExamType;
use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('exams.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'exam_name' => trim((string) $this->input('exam_name')),
            'exam_name_bn' => $this->filled('exam_name_bn') ? trim((string) $this->input('exam_name_bn')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'exam_type' => ['required', Rule::enum(ExamType::class)],
            'school_class_ids' => ['required', 'array', 'min:1'],
            'school_class_ids.*' => ['required', 'integer', 'exists:school_classes,id'],
            'exam_name' => ['required', 'string', 'max:120'],
            'exam_name_bn' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $examType = ExamType::tryFrom((string) $this->input('exam_type'));
            if (! $examType) {
                return;
            }

            if ($examType->isClassTenOnly()) {
                $classIds = array_map('intval', (array) $this->input('school_class_ids', []));
                $invalidClassExists = SchoolClass::query()
                    ->whereIn('id', $classIds)
                    ->where('numeric_value', '!=', 10)
                    ->exists();

                if ($invalidClassExists) {
                    $validator->errors()->add(
                        'school_class_ids',
                        __('Class 10 Selection Examination can only be created for Class 10.')
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'school_class_ids.required' => __('Please select at least one class.'),
            'school_class_ids.min' => __('Please select at least one class.'),
        ];
    }
}
