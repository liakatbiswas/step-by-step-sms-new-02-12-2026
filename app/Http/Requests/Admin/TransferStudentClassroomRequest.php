<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TransferStudentClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('enrollments.transfer') ?? false;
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

    public function rules(): array
    {
        $overrideChecked = $this->boolean('override_capacity');

        return [
            'to_classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'new_class_roll' => ['required', 'integer', 'min:1', 'max:5000'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'override_capacity' => ['nullable', 'boolean'],
            'capacity_override_reason' => $overrideChecked
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }
}
