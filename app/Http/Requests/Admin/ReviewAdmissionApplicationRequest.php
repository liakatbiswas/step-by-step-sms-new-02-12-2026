<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use App\Models\AdmissionApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admissions.review') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'review_note' => is_string($this->review_note) && trim($this->review_note) !== ''
                ? trim($this->review_note)
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AdmissionApplication|null $application */
        $application = $this->route('admissionApplication');
        $isSelected = $this->input('status') === AdmissionApplication::STATUS_SELECTED->value;
        $requiresGroup = $isSelected && (bool) $application?->schoolClass?->has_group;

        return [
            'status' => [
                'required',
                Rule::in([
                    AdmissionApplication::STATUS_PENDING,
                    AdmissionApplication::STATUS_SELECTED,
                    AdmissionApplication::STATUS_REJECTED,
                ]),
            ],
            'selected_shift_id' => $isSelected
                ? ['required', 'integer', Rule::exists('shifts', 'id')->where('is_active', true)]
                : ['nullable'],
            'selected_group' => $requiresGroup
                ? ['required', Rule::enum(AcademicGroup::class)]
                : ['nullable'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('Decision Status'),
            'selected_shift_id' => __('Selected Shift'),
            'selected_group' => __('Selected Group'),
            'review_note' => __('Review Note'),
        ];
    }
}
