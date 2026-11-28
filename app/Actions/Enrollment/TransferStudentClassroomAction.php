<?php

namespace App\Actions\Enrollment;

use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferStudentClassroomAction
{
    /**
     * Transfer a student to another shift/section within the same academic year and class.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Student $student, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($student, $data, $actor): Enrollment {
            $oldEnrollment = Enrollment::query()
                ->with('classroom')
                ->where('student_id', $student->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $oldEnrollment || ! $oldEnrollment->classroom) {
                throw ValidationException::withMessages([
                    'to_classroom_id' => __('This student does not have an active classroom enrollment to transfer.'),
                ]);
            }

            $destination = Classroom::query()
                ->whereKey($data['to_classroom_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $destination->is_active) {
                throw ValidationException::withMessages([
                    'to_classroom_id' => __('The destination classroom is inactive.'),
                ]);
            }

            if ($destination->id === $oldEnrollment->classroom_id) {
                throw ValidationException::withMessages([
                    'to_classroom_id' => __('The destination classroom must be different from the current classroom.'),
                ]);
            }

            if (
                $destination->academic_year_id !== $oldEnrollment->classroom->academic_year_id
                || $destination->school_class_id !== $oldEnrollment->classroom->school_class_id
            ) {
                throw ValidationException::withMessages([
                    'to_classroom_id' => __('Mid-year transfer is only allowed within the same academic year and class.'),
                ]);
            }

            $newRoll = (int) $data['new_class_roll'];
            $rollExists = Enrollment::query()
                ->where('classroom_id', $destination->id)
                ->where('class_roll', $newRoll)
                ->exists();

            if ($rollExists) {
                throw ValidationException::withMessages([
                    'new_class_roll' => __('This class roll is already used in the destination classroom.'),
                ]);
            }

            // Enforce destination seat capacity & Super Admin override (Master Prompt §34)
            $activeCount = Enrollment::query()
                ->where('classroom_id', $destination->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->count();

            $isOverCapacity = $activeCount >= $destination->capacity;
            $isCapacityOverride = false;
            $overrideReason = null;

            if ($isOverCapacity) {
                if (! $actor->hasRole('super-admin')) {
                    throw ValidationException::withMessages([
                        'to_classroom_id' => __('The destination classroom has reached its seat capacity (:used/:capacity). Only Super Admin can approve this transfer.', [
                            'used' => $activeCount,
                            'capacity' => $destination->capacity,
                        ]),
                    ]);
                }

                if (empty($data['override_capacity']) || empty($data['capacity_override_reason'])) {
                    throw ValidationException::withMessages([
                        'capacity_override_reason' => __('Destination classroom is full (:used/:capacity). Check capacity override and provide a mandatory reason.', [
                            'used' => $activeCount,
                            'capacity' => $destination->capacity,
                        ]),
                    ]);
                }

                $isCapacityOverride = true;
                $overrideReason = trim((string) $data['capacity_override_reason']);
            }

            $now = now('Asia/Dhaka');

            // Preserve previous enrollment & roll history
            $oldEnrollment->update([
                'status' => Enrollment::STATUS_TRANSFERRED,
            ]);

            $newEnrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $destination->academic_year_id,
                'classroom_id' => $destination->id,
                'class_roll' => $newRoll,
                'academic_group' => $oldEnrollment->academic_group,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => $data['effective_date'],
                'is_capacity_override' => $isCapacityOverride,
                'capacity_override_reason' => $overrideReason,
                'capacity_override_by' => $isCapacityOverride ? $actor->id : null,
                'capacity_override_at' => $isCapacityOverride ? $now : null,
                'created_by' => $actor->id,
            ]);

            EnrollmentHistory::create([
                'student_id' => $student->id,
                'academic_year_id' => $destination->academic_year_id,
                'action_type' => EnrollmentHistory::ACTION_TRANSFER,
                'from_enrollment_id' => $oldEnrollment->id,
                'to_enrollment_id' => $newEnrollment->id,
                'from_classroom_id' => $oldEnrollment->classroom_id,
                'to_classroom_id' => $destination->id,
                'from_roll' => $oldEnrollment->class_roll,
                'to_roll' => $newRoll,
                'is_capacity_override' => $isCapacityOverride,
                'capacity_override_reason' => $overrideReason,
                'effective_date' => $data['effective_date'],
                'reason' => $data['reason'],
                'performed_by' => $actor->id,
            ]);

            return $newEnrollment;
        });
    }
}
