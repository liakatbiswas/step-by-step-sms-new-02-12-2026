<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\HasParentValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentParentRequest extends FormRequest
{
    use HasParentValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('students.edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedParentInputs());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->parentRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->parentMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->parentAttributes();
    }
}
