<?php

namespace App\Actions\Student;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeStudentStatusAction
{
    /**
     * Change student lifecycle status without auto-disabling login (Master Prompt §52).
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Student $student, array $data, User $actor): Student
    {
        return DB::transaction(function () use ($student, $data, $actor): Student {
            $lockedStudent = Student::query()
                ->whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = StudentStatus::from($data['status']);

            if ($lockedStudent->status === $newStatus) {
                throw ValidationException::withMessages([
                    'status' => __('The student already has this status.'),
                ]);
            }

            // Completion requires an eligible published annual result and a Promotion record;
            // it may only be reached through ExecutePromotionAction (§47), never by manual edit.
            if ($newStatus === StudentStatus::Completed) {
                throw ValidationException::withMessages([
                    'status' => __('Students cannot be marked Completed manually. Use the promotion workflow with an eligible published annual result instead.'),
                ]);
            }

            // A former student must go through the dedicated re-enrollment workflow.
            // A status toggle alone must never reactivate a student without a new enrollment.
            if (
                $lockedStudent->status !== StudentStatus::Studying
                && $newStatus === StudentStatus::Studying
            ) {
                throw ValidationException::withMessages([
                    'status' => __('A former student cannot return to Studying through a status change. Create a new enrollment through the re-enrollment workflow.'),
                ]);
            }

            $oldStatus = $lockedStudent->status;
            $lockedStudent->update(['status' => $newStatus]);

            $activeEnrollment = Enrollment::query()
                ->where('student_id', $lockedStudent->id)
                ->where('status', EnrollmentStatus::Active)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($activeEnrollment && $newStatus === StudentStatus::Left) {
                $activeEnrollment->update(['status' => EnrollmentStatus::Left]);
            }

            // NOTE: Intentionally do NOT modify $lockedStudent->user->is_active (Master Prompt §52).

            EnrollmentHistory::create([
                'student_id' => $lockedStudent->id,
                'academic_year_id' => $activeEnrollment?->academic_year_id,
                'action_type' => EnrollmentHistory::ACTION_STATUS_CHANGE,
                'from_enrollment_id' => $activeEnrollment?->id,
                'to_enrollment_id' => $activeEnrollment?->id,
                'from_classroom_id' => $activeEnrollment?->classroom_id,
                'to_classroom_id' => $activeEnrollment?->classroom_id,
                'from_status' => $oldStatus->value,
                'to_status' => $newStatus->value,
                'effective_date' => $data['effective_date'],
                'reason' => $data['reason'],
                'performed_by' => $actor->id,
            ]);

            return $lockedStudent;
        });
    }
}
