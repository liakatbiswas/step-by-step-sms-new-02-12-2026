<?php

namespace App\Http\Requests\Admin;

use App\Models\Shift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalizeTime = static function (mixed $value): ?string {
            if (! is_string($value) || trim($value) === '') {
                return null;
            }

            return substr(trim($value), 0, 5);
        };

        $this->merge([
            'shift_name' => is_string($this->shift_name)
                ? trim($this->shift_name)
                : $this->shift_name,
            'start_time' => $normalizeTime($this->start_time),
            'end_time' => $normalizeTime($this->end_time),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $shift = $this->route('shift');
        $shiftId = $shift instanceof Shift ? $shift->id : $shift;

        return [
            'shift_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('shifts', 'shift_name')->ignore($shiftId),
            ],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => array_values(array_filter([
                'nullable',
                'date_format:H:i',
                $this->filled('start_time') ? 'after:start_time' : null,
            ])),
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shift_name' => __('Shift Name'),
            'start_time' => __('Start Time'),
            'end_time' => __('End Time'),
            'is_active' => __('Status'),
        ];
    }
}
