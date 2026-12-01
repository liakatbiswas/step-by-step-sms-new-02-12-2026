<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExamType;
use App\Models\Exam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateExamRequest extends FormRequest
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
            'is_active' => $this->boolean('is_active'),
            'is_mark_entry_open' => $this->boolean('is_mark_entry_open'),
        ]);
    }

    public function rules(): array
    {
        /** @var Exam $exam */
        $exam = $this->route('exam');

        return [
            'exam_type' => ['required', Rule::enum(ExamType::class)],
            'exam_name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('exams', 'exam_name')
                    ->where('academic_year_id', $exam->academic_year_id)
                    ->where('school_class_id', $exam->school_class_id)
                    ->ignore($exam->id),
            ],
            'exam_name_bn' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['required', 'boolean'],
            'is_mark_entry_open' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Exam $exam */
            $exam = $this->route('exam');
            $exam->loadMissing('schoolClass');
            $examType = ExamType::tryFrom((string) $this->input('exam_type'));

            if (! $examType) {
                return;
            }

            if ($examType->isClassTenOnly() && (int) $exam->schoolClass->numeric_value !== 10) {
                $validator->errors()->add(
                    'exam_type',
                    __('Class 10 Selection Examination is only allowed for Class 10.')
                );
            }

            if (! $examType->allowsMultiplePerClassYear()) {
                $exists = Exam::query()
                    ->where('academic_year_id', $exam->academic_year_id)
                    ->where('school_class_id', $exam->school_class_id)
                    ->where('exam_type', $examType->value)
                    ->whereKeyNot($exam->id)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'exam_type',
                        __('An exam of this type already exists for this class and academic year.')
                    );
                }
            }

            if ($this->boolean('is_mark_entry_open') && ! $exam->examSubjects()->exists()) {
                $validator->errors()->add(
                    'is_mark_entry_open',
                    __('Configure at least one exam subject before opening mark entry.')
                );
            }
        });
    }
}
