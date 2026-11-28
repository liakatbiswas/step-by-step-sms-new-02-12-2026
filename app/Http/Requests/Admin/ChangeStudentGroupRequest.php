<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStudentGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('enrollments.change-group') ?? false;
    }

    public function rules(): array
    {
        return [
            'academic_group' => ['required', Rule::enum(AcademicGroup::class)],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
