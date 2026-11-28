<?php

namespace App\Http\Requests\Admin;

use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStudentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('students.change-status') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
