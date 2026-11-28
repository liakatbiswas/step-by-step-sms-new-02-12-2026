<?php

namespace App\Actions\Enrollment;

use App\Enums\AcademicGroup;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeStudentGroupAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Student $student, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($student, $data, $actor): Enrollment {
            $enrollment = Enrollment::query()
                ->with('classroom.schoolClass')
                ->where('student_id', $student->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $enrollment || ! $enrollment->classroom?->schoolClass?->has_group) {
                throw ValidationException::withMessages([
                    'academic_group' => __('Academic group change is only applicable for group-enabled classes (e.g. Classes 9 and 10).'),
                ]);
            }

            $newGroup = AcademicGroup::from($data['academic_group']);

            if ($enrollment->academic_group === $newGroup) {
                throw ValidationException::withMessages([
                    'academic_group' => __('The new academic group must be different from the current group.'),
                ]);
            }

            $oldGroup = $enrollment->academic_group;
            $enrollment->update(['academic_group' => $newGroup]);

            EnrollmentHistory::create([
                'student_id' => $student->id,
                'academic_year_id' => $enrollment->academic_year_id,
                'action_type' => EnrollmentHistory::ACTION_GROUP_CHANGE,
                'from_enrollment_id' => $enrollment->id,
                'to_enrollment_id' => $enrollment->id,
                'from_classroom_id' => $enrollment->classroom_id,
                'to_classroom_id' => $enrollment->classroom_id,
                'from_group' => $oldGroup?->value,
                'to_group' => $newGroup->value,
                'effective_date' => $data['effective_date'],
                'reason' => $data['reason'],
                'performed_by' => $actor->id,
            ]);

            return $enrollment;
        });
    }
}
