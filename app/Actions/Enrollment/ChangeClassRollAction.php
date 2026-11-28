<?php

namespace App\Actions\Enrollment;

use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeClassRollAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Student $student, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($student, $data, $actor): Enrollment {
            $enrollment = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $enrollment) {
                throw ValidationException::withMessages([
                    'class_roll' => __('This student does not have an active classroom enrollment.'),
                ]);
            }

            $newRoll = (int) $data['class_roll'];

            if ($enrollment->class_roll === $newRoll) {
                throw ValidationException::withMessages([
                    'class_roll' => __('The new class roll must be different from the current roll.'),
                ]);
            }

            $rollExists = Enrollment::query()
                ->where('classroom_id', $enrollment->classroom_id)
                ->where('id', '!=', $enrollment->id)
                ->where('class_roll', $newRoll)
                ->lockForUpdate()
                ->exists();

            if ($rollExists) {
                throw ValidationException::withMessages([
                    'class_roll' => __('This class roll is already used in the current classroom.'),
                ]);
            }

            $oldRoll = $enrollment->class_roll;
            $enrollment->update(['class_roll' => $newRoll]);

            EnrollmentHistory::create([
                'student_id' => $student->id,
                'academic_year_id' => $enrollment->academic_year_id,
                'action_type' => EnrollmentHistory::ACTION_ROLL_CHANGE,
                'from_enrollment_id' => $enrollment->id,
                'to_enrollment_id' => $enrollment->id,
                'from_classroom_id' => $enrollment->classroom_id,
                'to_classroom_id' => $enrollment->classroom_id,
                'from_roll' => $oldRoll,
                'to_roll' => $newRoll,
                'effective_date' => $data['effective_date'],
                'reason' => $data['reason'],
                'performed_by' => $actor->id,
            ]);

            return $enrollment;
        });
    }
}
