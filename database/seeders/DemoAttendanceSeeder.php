<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAttendanceSeeder extends Seeder
{
    private const WORKING_DAYS = 5;

    /**
     * Seed the last 5 working days of daily attendance (skipping Fri/Sat) plus sample
     * attendance correction logs for local development and report testing.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $academicYear = AcademicYear::query()->current()->first();

        if (! $academicYear) {
            return;
        }

        $superAdmin = User::role('super-admin')->first();
        $defaultTeacher = User::where('email', StaffAccountSeeder::DEMO_TEACHER['email'])->first()
            ?? User::role('teacher')->first()
            ?? $superAdmin;

        $classrooms = Classroom::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($classrooms->isEmpty()) {
            return;
        }

        // Collect the last 5 school working days in Asia/Dhaka (excluding Friday & Saturday).
        $dates = [];
        $cursor = now('Asia/Dhaka')->startOfDay()->subDay();

        while (count($dates) < self::WORKING_DAYS) {
            if (! in_array($cursor->dayOfWeek, [5, 6], true)) {
                $dates[] = $cursor->toDateString();
            }
            $cursor->subDay();
        }

        $dates = array_reverse($dates);
        $now = now('Asia/Dhaka');
        $correctionsSeeded = 0;

        foreach ($classrooms as $classroom) {
            $enrollments = Enrollment::query()
                ->where('academic_year_id', $academicYear->id)
                ->where('classroom_id', $classroom->id)
                ->active()
                ->whereHas('student', fn ($query) => $query->where('status', StudentStatus::Studying->value))
                ->orderBy('class_roll')
                ->get();

            if ($enrollments->isEmpty()) {
                continue;
            }

            $recorderId = $classroom->class_teacher_id ?? $defaultTeacher?->id;

            foreach ($dates as $dayIndex => $dateString) {
                foreach ($enrollments as $enrollIndex => $enrollment) {
                    $bucket = ($enrollment->id + $dayIndex * 3 + $enrollIndex) % 15;

                    $status = match (true) {
                        $bucket === 0 => AttendanceStatus::Absent,
                        $bucket === 1 => AttendanceStatus::ApprovedLeave,
                        default => AttendanceStatus::Present,
                    };

                    $remark = $status === AttendanceStatus::ApprovedLeave
                        ? 'Medical leave application submitted by guardian'
                        : null;

                    $attendance = Attendance::firstOrCreate(
                        [
                            'student_id' => $enrollment->student_id,
                            'attendance_date' => $dateString,
                        ],
                        [
                            'academic_year_id' => $academicYear->id,
                            'classroom_id' => $classroom->id,
                            'enrollment_id' => $enrollment->id,
                            'status' => $status,
                            'remark' => $remark,
                            'recorded_by' => $recorderId,
                            'recorded_at' => $now->copy()->subDays(self::WORKING_DAYS - $dayIndex),
                        ]
                    );

                    // Create up to 3 sample attendance correction logs (idempotent per attendance row).
                    if (
                        $correctionsSeeded < 3
                        && $status === AttendanceStatus::ApprovedLeave
                        && $attendance->last_corrected_at === null
                        && ! $attendance->logs()->exists()
                    ) {
                        $correctedAt = $now->copy()->subHours(6 + $correctionsSeeded);
                        $correctorId = $superAdmin?->id ?? $recorderId;

                        $attendance->update([
                            'last_corrected_by' => $correctorId,
                            'last_corrected_at' => $correctedAt,
                        ]);

                        AttendanceLog::create([
                            'attendance_id' => $attendance->id,
                            'student_id' => $attendance->student_id,
                            'classroom_id' => $attendance->classroom_id,
                            'attendance_date' => $dateString,
                            'old_status' => AttendanceStatus::Absent,
                            'new_status' => AttendanceStatus::ApprovedLeave,
                            'old_remark' => null,
                            'new_remark' => $remark,
                            'reason' => 'Guardian submitted medical leave application after roll call.',
                            'corrected_by' => $correctorId,
                            'corrected_at' => $correctedAt,
                        ]);

                        $correctionsSeeded++;
                    }
                }
            }
        }
    }
}
