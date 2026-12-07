<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordClassroomAttendanceAction
{
    /**
     * @param  array<int|string, array{status?: string|null, remark?: string|null}>  $entries  Keyed by enrollment_id
     * @return array{recorded: int, skipped_existing: int}
     */
    public function execute(Classroom $classroom, string $attendanceDate, array $entries, User $actor): array
    {
        $todayDhaka = now('Asia/Dhaka')->toDateString();

        if ($attendanceDate > $todayDhaka) {
            throw ValidationException::withMessages([
                'attendance_date' => __('Attendance cannot be recorded for a future date.'),
            ]);
        }

        $classroom->loadMissing('academicYear');
        $academicYear = $classroom->academicYear;

        $startDate = $academicYear?->start_date?->toDateString();
        $endDate = $academicYear?->end_date?->toDateString();

        if (($startDate !== null && $attendanceDate < $startDate) || ($endDate !== null && $attendanceDate > $endDate)) {
            throw ValidationException::withMessages([
                'attendance_date' => __('Attendance date must fall within the classroom academic year (:start to :end).', [
                    'start' => $startDate ?? __('the start date'),
                    'end' => $endDate ?? __('the end date'),
                ]),
            ]);
        }

        $enrollmentIds = array_map('intval', array_keys($entries));

        $enrollments = Enrollment::query()
            ->with('student')
            ->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->whereIn('id', $enrollmentIds)
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Studying->value))
            ->get()
            ->keyBy('id');

        $recorded = 0;
        $skippedExisting = 0;
        $now = now();

        DB::transaction(function () use (
            $classroom,
            $attendanceDate,
            $entries,
            $enrollments,
            $actor,
            $now,
            &$recorded,
            &$skippedExisting
        ): void {
            $studentIds = $enrollments->pluck('student_id')->all();

            $existingStudentIds = Attendance::query()
                ->where('attendance_date', $attendanceDate)
                ->whereIn('student_id', $studentIds)
                ->lockForUpdate()
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $existingLookup = array_flip($existingStudentIds);

            foreach ($entries as $rawEnrollmentId => $row) {
                $enrollment = $enrollments->get((int) $rawEnrollmentId);

                if (! $enrollment) {
                    continue;
                }

                $statusValue = $row['status'] ?? null;
                if ($statusValue === null || $statusValue === '') {
                    continue;
                }

                $status = AttendanceStatus::tryFrom((string) $statusValue);
                if (! $status) {
                    throw ValidationException::withMessages([
                        "entries.{$enrollment->id}.status" => __('Invalid attendance status selected.'),
                    ]);
                }

                // Never silently overwrite an already-recorded attendance entry
                if (isset($existingLookup[(int) $enrollment->student_id])) {
                    $skippedExisting++;

                    continue;
                }

                $remark = isset($row['remark']) && trim((string) $row['remark']) !== ''
                    ? mb_substr(trim((string) $row['remark']), 0, 255)
                    : null;

                try {
                    Attendance::create([
                        'academic_year_id' => $classroom->academic_year_id,
                        'classroom_id' => $classroom->id,
                        'enrollment_id' => $enrollment->id,
                        'student_id' => $enrollment->student_id,
                        'attendance_date' => $attendanceDate,
                        'status' => $status,
                        'remark' => $remark,
                        'recorded_by' => $actor->id,
                        'recorded_at' => $now,
                    ]);

                    $recorded++;
                } catch (UniqueConstraintViolationException) {
                    // A concurrent request inserted the same student/date row after
                    // our locked lookup. Treat it as an already-recorded entry
                    // instead of surfacing a 500 from the database unique index.
                    $skippedExisting++;
                }

                $existingLookup[(int) $enrollment->student_id] = true;
            }
        });

        return [
            'recorded' => $recorded,
            'skipped_existing' => $skippedExisting,
        ];
    }
}
