<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ChangeClassRollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('enrollments.manage-roll') ?? false;
    }

    public function rules(): array
    {
        return [
            'class_roll' => ['required', 'integer', 'min:1', 'max:5000'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
