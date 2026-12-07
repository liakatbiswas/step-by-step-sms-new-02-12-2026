<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaperEvaluationMode;
use App\Enums\ResultPublicationStatus;
use App\Models\Exam;
use App\Models\ResultScheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ResultSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('results.scheme.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'scheme_name' => trim((string) $this->input('scheme_name')),
            'scheme_name_bn' => $this->filled('scheme_name_bn') ? trim((string) $this->input('scheme_name_bn')) : null,
            'is_annual_result' => $this->boolean('is_annual_result'),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        /** @var ResultScheme|null $scheme */
        $scheme = $this->route('result_scheme');

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'scheme_name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('result_schemes', 'scheme_name')
                    ->where('academic_year_id', $this->integer('academic_year_id'))
                    ->where('school_class_id', $this->integer('school_class_id'))
                    ->ignore($scheme?->id),
            ],
            'scheme_name_bn' => ['nullable', 'string', 'max:120'],
            'is_annual_result' => ['required', 'boolean'],
            'paper_evaluation_mode' => ['required', Rule::enum(PaperEvaluationMode::class)],
            'is_active' => ['required', 'boolean'],
            'exams' => ['required', 'array', 'min:1'],
            'exams.*.enabled' => ['nullable'],
            'exams.*.weight_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'primary_exam_id' => ['nullable', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var ResultScheme|null $scheme */
            $scheme = $this->route('result_scheme');
            if ($scheme && in_array(
                $scheme->publication?->status,
                [ResultPublicationStatus::Approved, ResultPublicationStatus::Published],
                true
            )) {
                $validator->errors()->add('scheme_name', __('This result scheme cannot be modified because its results have been approved or published.'));

                return;
            }

            $selected = $this->selectedExamWeights();
            if ($selected === []) {
                $validator->errors()->add('exams', __('Please select at least one exam and assign its weight.'));

                return;
            }

            $yearId = $this->integer('academic_year_id');
            $classId = $this->integer('school_class_id');

            $validExamCount = Exam::query()
                ->whereIn('id', array_keys($selected))
                ->where('academic_year_id', $yearId)
                ->where('school_class_id', $classId)
                ->count();

            if ($validExamCount !== count($selected)) {
                $validator->errors()->add('exams', __('All selected exams must belong to the chosen academic year and class.'));

                return;
            }

            $weightSumCents = 0;
            foreach ($selected as $weight) {
                if ($weight <= 0) {
                    $validator->errors()->add('exams', __('Each selected exam must have a weight greater than 0%.'));

                    return;
                }
                $weightSumCents += (int) round($weight * 100);
            }

            if ($weightSumCents !== 10000) {
                $validator->errors()->add(
                    'exams',
                    __('Total weight of selected exams must equal exactly 100% (currently :sum%).', [
                        'sum' => number_format($weightSumCents / 100, 2),
                    ])
                );
            }
        });
    }

    /**
     * @return array<int, float> Map of [exam_id => weight_percent]
     */
    public function selectedExamWeights(): array
    {
        $selected = [];
        foreach ((array) $this->input('exams', []) as $rawExamId => $row) {
            if (! filter_var($row['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            $selected[(int) $rawExamId] = round((float) ($row['weight_percent'] ?? 0), 2);
        }

        return $selected;
    }

    public function resolvedPrimaryExamId(): int
    {
        $selected = $this->selectedExamWeights();
        $requested = $this->integer('primary_exam_id');

        if ($requested && array_key_exists($requested, $selected)) {
            return $requested;
        }

        // Default to the highest-weighted exam
        arsort($selected);

        return (int) array_key_first($selected);
    }
}
