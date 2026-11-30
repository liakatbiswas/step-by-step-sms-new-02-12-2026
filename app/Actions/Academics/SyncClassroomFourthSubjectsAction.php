<?php

namespace App\Actions\Academics;

use App\Models\AcademicSubject;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\StudentFourthSubject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncClassroomFourthSubjectsAction
{
    /**
     * @param  array<int|string, int|string|null>  $selections  Map of [enrollment_id => academic_subject_id|null]
     * @return array{saved: int, cleared: int}
     */
    public function execute(Classroom $classroom, array $selections, User $actor, ?string $note = null): array
    {
        $classroom->loadMissing('schoolClass');

        if (! $classroom->schoolClass?->has_group) {
            throw ValidationException::withMessages([
                'classroom_id' => __('Fourth subject assignment is only available for Classes 9–10.'),
            ]);
        }

        $enrollmentIds = array_map('intval', array_keys($selections));

        $enrollments = Enrollment::query()
            ->with(['student', 'fourthSubject'])
            ->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->whereIn('id', $enrollmentIds)
            ->get()
            ->keyBy('id');

        $eligibleSubjects = AcademicSubject::query()
            ->with('subject')
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('school_class_id', $classroom->school_class_id)
            ->where('is_active', true)
            ->where('is_fourth_subject_eligible', true)
            ->get()
            ->keyBy('id');

        $errors = [];

        foreach ($selections as $rawEnrollmentId => $rawAcademicSubjectId) {
            $enrollmentId = (int) $rawEnrollmentId;
            $enrollment = $enrollments->get($enrollmentId);

            if (! $enrollment) {
                $errors["selections.{$enrollmentId}"] = __('Invalid student enrollment for this classroom.');

                continue;
            }

            if ($rawAcademicSubjectId === null || $rawAcademicSubjectId === '') {
                continue;
            }

            $academicSubjectId = (int) $rawAcademicSubjectId;
            $academicSubject = $eligibleSubjects->get($academicSubjectId);

            if (! $academicSubject) {
                $errors["selections.{$enrollmentId}"] = __('Selected subject is not an active fourth subject for this class and academic year.');

                continue;
            }

            if ($enrollment->academic_group === null) {
                $errors["selections.{$enrollmentId}"] = __('Assign an academic group to this student before selecting a fourth subject.');

                continue;
            }

            if (! $academicSubject->matchesGroup($enrollment->academic_group)) {
                $errors["selections.{$enrollmentId}"] = __('Selected fourth subject does not match the student\'s academic group.');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $saved = 0;
        $cleared = 0;
        $now = now();

        DB::transaction(function () use ($selections, $enrollments, $actor, $note, $now, &$saved, &$cleared): void {
            foreach ($selections as $rawEnrollmentId => $rawAcademicSubjectId) {
                $enrollment = $enrollments->get((int) $rawEnrollmentId);

                if (! $enrollment) {
                    continue;
                }

                if ($rawAcademicSubjectId === null || $rawAcademicSubjectId === '') {
                    if ($enrollment->fourthSubject) {
                        $enrollment->fourthSubject->delete();
                        $cleared++;
                    }

                    continue;
                }

                $academicSubjectId = (int) $rawAcademicSubjectId;
                $existing = $enrollment->fourthSubject;

                if ($existing && (int) $existing->academic_subject_id === $academicSubjectId && ($note === null || $existing->note === $note)) {
                    continue;
                }

                StudentFourthSubject::updateOrCreate(
                    ['enrollment_id' => $enrollment->id],
                    [
                        'academic_subject_id' => $academicSubjectId,
                        'assigned_by' => $actor->id,
                        'assigned_at' => $now,
                        'note' => filled($note) ? trim($note) : ($existing?->note),
                    ]
                );

                $saved++;
            }
        });

        return [
            'saved' => $saved,
            'cleared' => $cleared,
        ];
    }
}
