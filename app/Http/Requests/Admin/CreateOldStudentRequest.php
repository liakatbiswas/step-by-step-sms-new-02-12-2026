<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use App\Http\Requests\Concerns\HasParentValidationRules;
use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOldStudentRequest extends FormRequest
{
    use HasParentValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('students.create-old') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $presentAddress = is_string($this->present_address) ? trim($this->present_address) : null;
        $permanentAddress = $this->boolean('same_as_present_address')
            ? $presentAddress
            : (is_string($this->permanent_address) && trim($this->permanent_address) !== '' ? trim($this->permanent_address) : null);

        $this->merge([
            'student_name_bn' => is_string($this->student_name_bn) ? trim($this->student_name_bn) : null,
            'student_name_en' => is_string($this->student_name_en) ? trim($this->student_name_en) : null,
            'present_address' => $presentAddress,
            'permanent_address' => $permanentAddress,
            'birth_registration_no' => is_string($this->birth_registration_no) && trim($this->birth_registration_no) !== ''
                ? trim($this->birth_registration_no)
                : null,
            'previous_school_name' => is_string($this->previous_school_name) && trim($this->previous_school_name) !== ''
                ? trim($this->previous_school_name)
                : null,
            'previous_class' => is_string($this->previous_class) && trim($this->previous_class) !== ''
                ? trim($this->previous_class)
                : null,
            'override_capacity' => $this->boolean('override_capacity'),
            'capacity_override_reason' => is_string($this->capacity_override_reason) && trim($this->capacity_override_reason) !== ''
                ? trim($this->capacity_override_reason)
                : null,
        ]);

        $this->merge($this->normalizedParentInputs());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classroom = $this->filled('classroom_id')
            ? Classroom::query()->with('schoolClass')->find($this->integer('classroom_id'))
            : null;

        $requiresGroup = (bool) $classroom?->schoolClass?->has_group;
        $overrideChecked = $this->boolean('override_capacity');
        $currentYear = (int) now('Asia/Dhaka')->year;

        return [
            'records_verified' => ['accepted'],
            'admission_year' => ['required', 'integer', 'min:1990', 'max:'.$currentYear],
            'admission_school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'admission_serial' => ['required', 'integer', 'min:1', 'max:99999'],

            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'class_roll' => ['required', 'integer', 'min:1', 'max:5000'],
            'academic_group' => $requiresGroup
                ? ['required', Rule::enum(AcademicGroup::class)]
                : ['nullable'],
            'override_capacity' => ['nullable', 'boolean'],
            'capacity_override_reason' => $overrideChecked
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],

            'student_name_bn' => ['required', 'string', 'max:150'],
            'student_name_en' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['female', 'male', 'other'])],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'religion' => ['required', Rule::in(['islam', 'hinduism', 'buddhism', 'christianity', 'other'])],
            'present_address' => ['required', 'string', 'max:1000'],
            'permanent_address' => ['nullable', 'string', 'max:1000'],
            'same_as_present_address' => ['nullable', 'boolean'],
            'birth_registration_no' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'previous_school_name' => ['nullable', 'string', 'max:200'],
            'previous_class' => ['nullable', 'string', 'max:100'],

            ...$this->parentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records_verified.accepted' => __('You must confirm that the admission year, class, and serial were verified from official school records.'),

            ...$this->parentMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'admission_year' => __('Actual Admission Year'),
            'admission_school_class_id' => __('Class at Admission'),
            'admission_serial' => __('Admission Serial'),
            'classroom_id' => __('Current Classroom'),
            'class_roll' => __('Class Roll'),
            'academic_group' => __('Academic Group'),
            'capacity_override_reason' => __('Capacity Override Reason'),

            ...$this->parentAttributes(),
        ];
    }
}
