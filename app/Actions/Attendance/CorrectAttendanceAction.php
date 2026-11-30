<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectAttendanceAction
{
    public function execute(
        Attendance $attendance,
        AttendanceStatus $newStatus,
        ?string $newRemark,
        string $reason,
        User $actor
    ): AttendanceLog {
        $normalizedRemark = $newRemark !== null && trim($newRemark) !== ''
            ? mb_substr(trim($newRemark), 0, 255)
            : null;
        $normalizedReason = trim($reason);

        if ($normalizedReason === '') {
            throw ValidationException::withMessages([
                'reason' => __('A reason is required to correct attendance.'),
            ]);
        }

        if ($attendance->status === $newStatus && $attendance->remark === $normalizedRemark) {
            throw ValidationException::withMessages([
                'status' => __('No changes detected. Choose a different status or update the remark.'),
            ]);
        }

        $now = now();

        return DB::transaction(function () use ($attendance, $newStatus, $normalizedRemark, $normalizedReason, $actor, $now): AttendanceLog {
            $locked = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);

            $oldStatus = $locked->status;
            $oldRemark = $locked->remark;

            $locked->update([
                'status' => $newStatus,
                'remark' => $normalizedRemark,
                'last_corrected_by' => $actor->id,
                'last_corrected_at' => $now,
            ]);

            return AttendanceLog::create([
                'attendance_id' => $locked->id,
                'student_id' => $locked->student_id,
                'classroom_id' => $locked->classroom_id,
                'attendance_date' => $locked->attendance_date->toDateString(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'old_remark' => $oldRemark,
                'new_remark' => $normalizedRemark,
                'reason' => $normalizedReason,
                'corrected_by' => $actor->id,
                'corrected_at' => $now,
            ]);
        });
    }
}
