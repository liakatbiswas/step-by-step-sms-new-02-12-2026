<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Classroom;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->can('attendance.take') || $user->can('attendance.manage-all'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $todayDhaka = now('Asia/Dhaka')->toDateString();

        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'attendance_date' => [
                'required',
                'date_format:Y-m-d',
                "before_or_equal:{$todayDhaka}",
                function (string $attribute, mixed $value, Closure $fail): void {
                    $classroom = Classroom::query()
                        ->with('academicYear')
                        ->find($this->integer('classroom_id'));

                    $academicYear = $classroom?->academicYear;
                    if (! $academicYear) {
                        return;
                    }

                    $start = $academicYear->start_date?->toDateString();
                    $end = $academicYear->end_date?->toDateString();

                    if (($start !== null && $value < $start) || ($end !== null && $value > $end)) {
                        $fail(__('Attendance date must fall within the academic year (:start to :end).', [
                            'start' => $start ?? __('the start date'),
                            'end' => $end ?? __('the end date'),
                        ]));
                    }
                },
            ],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.status' => ['nullable', Rule::enum(AttendanceStatus::class)],
            'entries.*.remark' => ['nullable', 'string', 'max:255'],
        ];
    }
}
