<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubject;
use Illuminate\Support\Collection;

class MarkEligibilityService
{
    /**
     * Return active enrollments eligible to sit for the given exam subject in the given classroom.
     *
     * @return Collection<int, Enrollment>
     */
    public function eligibleEnrollments(Exam $exam, Classroom $classroom, ExamSubject $examSubject): Collection
    {
        $examSubject->loadMissing('academicSubject');
        $academicSubject = $examSubject->academicSubject;

        $query = Enrollment::query()
            ->with(['student', 'fourthSubject'])
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('classroom_id', $classroom->id)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Studying->value))
            ->orderBy('class_roll');

        if ($academicSubject->academic_group !== null) {
            $query->where('academic_group', $academicSubject->academic_group->value);
        }

        // If the subject is strictly a 4th-subject option (not compulsory), include only students who chose it
        if (! $academicSubject->is_compulsory && $academicSubject->is_fourth_subject_eligible) {
            $query->whereHas('fourthSubject', function ($q) use ($academicSubject): void {
                $q->where('academic_subject_id', $academicSubject->id);
            });
        }

        return $query->get();
    }
}
