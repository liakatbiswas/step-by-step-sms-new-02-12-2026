<?php

namespace App\Http\Requests\Admin;

use App\Models\AcademicSubject;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTeachingAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('teaching-assignments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'teacher_user_id' => ['required', 'integer', 'exists:users,id'],
            'academic_subject_ids' => ['required', 'array', 'min:1'],
            'academic_subject_ids.*' => ['required', 'integer', 'exists:academic_subjects,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $yearId = $this->integer('academic_year_id');
            $classroom = Classroom::find($this->integer('classroom_id'));
            $teacher = User::find($this->integer('teacher_user_id'));

            if (! $classroom || (int) $classroom->academic_year_id !== $yearId) {
                $validator->errors()->add('classroom_id', __('Selected classroom does not belong to the chosen academic year.'));

                return;
            }

            if (! $teacher || ! $teacher->is_active || ! $teacher->hasRole('teacher')) {
                $validator->errors()->add('teacher_user_id', __('Selected user must be an active user with the Teacher role.'));

                return;
            }

            $subjectIds = array_values(array_unique(array_map('intval', (array) $this->input('academic_subject_ids', []))));

            $validCount = AcademicSubject::query()
                ->whereIn('id', $subjectIds)
                ->where('academic_year_id', $yearId)
                ->where('school_class_id', $classroom->school_class_id)
                ->where('is_active', true)
                ->count();

            if ($validCount !== count($subjectIds)) {
                $validator->errors()->add(
                    'academic_subject_ids',
                    __('All selected subjects must be active academic subjects configured for this classroom\'s class and academic year.')
                );
            }
        });
    }
}
