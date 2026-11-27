<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use App\Models\AdmissionApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admissions.confirm') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'override_capacity' => $this->boolean('override_capacity'),
            'capacity_override_reason' => is_string($this->capacity_override_reason) && trim($this->capacity_override_reason) !== ''
                ? trim($this->capacity_override_reason)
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
        $requiresGroup = (bool) $application?->schoolClass?->has_group;
        $overrideChecked = $this->boolean('override_capacity');

        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'class_roll' => ['required', 'integer', 'min:1', 'max:5000'],
            'academic_group' => $requiresGroup
                ? ['required', Rule::enum(AcademicGroup::class)]
                : ['nullable'],
            'override_capacity' => ['nullable', 'boolean'],
            'capacity_override_reason' => $overrideChecked
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'classroom_id' => __('Classroom (Shift & Section)'),
            'class_roll' => __('Class Roll'),
            'academic_group' => __('Academic Group'),
            'capacity_override_reason' => __('Capacity Override Reason'),
        ];
    }
}
