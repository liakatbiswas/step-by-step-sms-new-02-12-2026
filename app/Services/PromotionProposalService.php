<?php

namespace App\Services;

use App\Enums\PromotionDecision;
use App\Enums\ResultPublicationStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\ResultPublication;
use App\Models\SchoolClass;
use App\Models\StudentResult;
use Illuminate\Support\Collection;

class PromotionProposalService
{
    /**
     * Find the published Final Annual Result publication for a given academic year and class.
     */
    public function findPublishedAnnualPublication(int $academicYearId, int $schoolClassId): ?ResultPublication
    {
        return ResultPublication::query()
            ->where('status', ResultPublicationStatus::Published)
            ->whereHas('resultScheme', function ($query) use ($academicYearId, $schoolClassId) {
                $query->where('academic_year_id', $academicYearId)
                    ->where('school_class_id', $schoolClassId)
                    ->where('is_annual_result', true);
            })
            ->with(['resultScheme.academicYear', 'resultScheme.schoolClass'])
            ->latest('published_at')
            ->first();
    }

    /**
     * Resolve the next SchoolClass (e.g., Class 6 -> Class 7, ..., Class 9 -> Class 10).
     * Returns null for Class 10 (terminal high school class).
     */
    public function nextClass(SchoolClass $sourceClass): ?SchoolClass
    {
        if ($sourceClass->numeric_value >= 10) {
            return null;
        }

        return SchoolClass::query()
            ->where('numeric_value', $sourceClass->numeric_value + 1)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Build promotion proposal rows for all students enrolled in the given year & class.
     *
     * @return array{
     *     publication: ?ResultPublication,
     *     nextClass: ?SchoolClass,
     *     isTerminalClass: bool,
     *     rows: Collection<int, array<string, mixed>>,
     *     summary: array<string, int>
     * }
     */
    public function buildProposals(
        AcademicYear $sourceYear,
        SchoolClass $sourceClass,
        ?int $classroomId = null,
    ): array {
        $publication = $this->findPublishedAnnualPublication($sourceYear->id, $sourceClass->id);
        $nextClass = $this->nextClass($sourceClass);
        $isTerminalClass = $nextClass === null;

        $enrollmentsQuery = Enrollment::query()
            ->where('academic_year_id', $sourceYear->id)
            ->whereHas('classroom', fn ($q) => $q->where('school_class_id', $sourceClass->id))
            ->where(function ($query) {
                // Include currently active studying enrollments OR ones already processed via promotions
                $query->where(function ($activeQuery) {
                    $activeQuery->where('status', Enrollment::STATUS_ACTIVE)
                        ->whereHas('student', fn ($sq) => $sq->where('status', StudentStatus::Studying));
                })->orWhereHas('promotion');
            })
            ->with([
                'student',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'promotion.targetEnrollment.classroom.schoolClass',
                'promotion.targetEnrollment.classroom.shift',
                'promotion.targetEnrollment.classroom.section',
                'promotion.approver',
            ])
            ->orderBy('classroom_id')
            ->orderBy('class_roll');

        if ($classroomId) {
            $enrollmentsQuery->where('classroom_id', $classroomId);
        }

        $enrollments = $enrollmentsQuery->get();

        $resultsByEnrollmentId = collect();
        if ($publication) {
            $resultsByEnrollmentId = StudentResult::query()
                ->where('result_publication_id', $publication->id)
                ->with(['subjects' => fn ($q) => $q->where('is_fourth_subject', false)])
                ->get()
                ->keyBy('enrollment_id');
        }

        $rows = $enrollments->map(function (Enrollment $enrollment) use ($resultsByEnrollmentId, $isTerminalClass) {
            /** @var ?StudentResult $result */
            $result = $resultsByEnrollmentId->get($enrollment->id);

            $hasCompulsoryFailureOrAbsence = true;
            $eligibilityReason = __('No published annual result found.');

            if ($result) {
                $compulsoryIssues = $result->subjects->filter(
                    fn ($subject) => ! $subject->is_passed || $subject->is_absent
                );

                if ($result->is_passed && $compulsoryIssues->isEmpty()) {
                    $hasCompulsoryFailureOrAbsence = false;
                    $eligibilityReason = __('Passed all compulsory subjects.');
                } else {
                    $failedNames = $compulsoryIssues
                        ->map(fn ($s) => $s->displaySubjectName().($s->is_absent ? ' ('.__('Absent').')' : ' ('.__('Failed').')'))
                        ->implode(', ');

                    $eligibilityReason = $failedNames !== ''
                        ? __('Failed/Absent in compulsory subject(s): :subjects', ['subjects' => $failedNames])
                        : __('Did not pass the annual examination.');
                }
            }

            $eligibleForNormalPromotion = ! $hasCompulsoryFailureOrAbsence;

            if ($eligibleForNormalPromotion) {
                $proposedDecision = $isTerminalClass
                    ? PromotionDecision::Completed
                    : PromotionDecision::Promoted;
            } else {
                $proposedDecision = PromotionDecision::Retained;
            }

            return [
                'enrollment' => $enrollment,
                'student' => $enrollment->student,
                'result' => $result,
                'promotion' => $enrollment->promotion,
                'eligible_for_normal_promotion' => $eligibleForNormalPromotion,
                'proposed_decision' => $proposedDecision,
                'eligibility_reason' => $eligibilityReason,
            ];
        });

        $summary = [
            'total' => $rows->count(),
            'processed' => $rows->filter(fn ($row) => $row['promotion'] !== null)->count(),
            'pending' => $rows->filter(fn ($row) => $row['promotion'] === null)->count(),
            'proposed_promote_or_complete' => $rows->filter(
                fn ($row) => $row['promotion'] === null && $row['eligible_for_normal_promotion']
            )->count(),
            'proposed_retain' => $rows->filter(
                fn ($row) => $row['promotion'] === null && ! $row['eligible_for_normal_promotion']
            )->count(),
        ];

        return [
            'publication' => $publication,
            'nextClass' => $nextClass,
            'isTerminalClass' => $isTerminalClass,
            'rows' => $rows,
            'summary' => $summary,
        ];
    }
}
