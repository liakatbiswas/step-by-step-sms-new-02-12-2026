<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use App\Http\Requests\Concerns\HasParentValidationRules;
use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdmissionApplicationRequest extends FormRequest
{
    use HasParentValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('admissions.edit') ?? false;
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
            'guardian_name' => is_string($this->guardian_name) ? trim($this->guardian_name) : null,
            'guardian_phone' => is_string($this->guardian_phone) ? preg_replace('/\s+/', '', trim($this->guardian_phone)) : null,
            'guardian_email' => is_string($this->guardian_email) && trim($this->guardian_email) !== ''
                ? strtolower(trim($this->guardian_email))
                : null,
            'guardian_occupation' => is_string($this->guardian_occupation) && trim($this->guardian_occupation) !== ''
                ? trim($this->guardian_occupation)
                : null,
            'guardian_address' => is_string($this->guardian_address) && trim($this->guardian_address) !== ''
                ? trim($this->guardian_address)
                : null,
        ]);

        $this->merge($this->normalizedParentInputs());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $schoolClass = $this->filled('school_class_id')
            ? SchoolClass::query()->find($this->integer('school_class_id'))
            : null;

        $requiresGroup = (bool) $schoolClass?->has_group;

        return [
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'preferred_shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'preferred_group' => $requiresGroup
                ? ['required', Rule::enum(AcademicGroup::class)]
                : ['nullable'],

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

            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relation' => ['required', Rule::in(['father', 'mother', 'brother', 'sister', 'uncle', 'aunt', 'other'])],
            'guardian_phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
            'guardian_occupation' => ['nullable', 'string', 'max:150'],
            'guardian_address' => ['nullable', 'string', 'max:1000'],

            ...$this->parentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->parentMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...$this->parentAttributes(),
        ];
    }
}
