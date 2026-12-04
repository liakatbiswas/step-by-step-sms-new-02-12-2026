<?php

namespace App\Actions\Promotions;

use App\Enums\AcademicGroup;
use App\Enums\PromotionDecision;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Promotion;
use App\Models\ResultPublication;
use App\Models\StudentResult;
use App\Models\User;
use App\Services\PromotionProposalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecutePromotionAction
{
    public function __construct(
        private readonly PromotionProposalService $proposalService,
    ) {}

    /**
     * Execute a single student's year-end promotion/retention/completion decision.
     *
     * @param  array{
     *     decision: string,
     *     target_academic_year_id?: int|string|null,
     *     target_classroom_id?: int|string|null,
     *     academic_group?: string|null,
     *     class_roll?: int|string|null,
     *     reason?: string|null,
     *     allow_capacity_override?: bool,
     *     capacity_override_reason?: string|null
     * }  $payload
     */
    public function execute(Enrollment $sourceEnrollment, array $payload, User $actor): Promotion
    {
        $decision = PromotionDecision::tryFrom((string) ($payload['decision'] ?? ''));

        if (! $decision) {
            throw ValidationException::withMessages([
                'decision' => __('Please select a valid promotion decision.'),
            ]);
        }

        // Permission check (§47)
        if ($decision === PromotionDecision::ExceptionalPromoted) {
            if (! $actor->can('promotions.exceptional')) {
                throw new AuthorizationException(__('You do not have permission to approve exceptional promotions.'));
            }
        } elseif (! $actor->can('promotions.manage') && ! $actor->can('promotions.exceptional')) {
            throw new AuthorizationException(__('You do not have permission to manage promotions.'));
        }

        $sourceEnrollment->loadMissing(['student', 'classroom.schoolClass', 'academicYear', 'promotion']);

        if ($sourceEnrollment->promotion) {
            throw ValidationException::withMessages([
                'enrollment' => __('A promotion decision has already been recorded for this student in this academic year.'),
            ]);
        }

        if ($sourceEnrollment->status !== Enrollment::STATUS_ACTIVE || $sourceEnrollment->student->status !== StudentStatus::Studying) {
            throw ValidationException::withMessages([
                'enrollment' => __('Only active studying students can be processed for promotion.'),
            ]);
        }

        $sourceClass = $sourceEnrollment->classroom->schoolClass;
        $nextClass = $this->proposalService->nextClass($sourceClass);
        $isTerminalClass = $nextClass === null;

        // Terminal class (Class 10) cannot promote to a higher class inside the high school
        if ($isTerminalClass && in_array($decision, [PromotionDecision::Promoted, PromotionDecision::ExceptionalPromoted], true)) {
            throw ValidationException::withMessages([
                'decision' => __('Class 10 students cannot be promoted to a higher class. Choose Completed or Retained.'),
            ]);
        }

        if (! $isTerminalClass && $decision === PromotionDecision::Completed) {
            throw ValidationException::withMessages([
                'decision' => __('Only Class 10 students can be marked as Completed via promotion.'),
            ]);
        }

        // Load published annual result for eligibility enforcement (§47)
        $publication = $this->proposalService->findPublishedAnnualPublication(
            $sourceEnrollment->academic_year_id,
            $sourceClass->id
        );

        $isEligibleForNormalPromotion = $this->isEligibleByAnnualResult($publication, $sourceEnrollment);

        if (
            in_array($decision, [PromotionDecision::Promoted, PromotionDecision::Completed], true)
            && ! $isEligibleForNormalPromotion
        ) {
            throw ValidationException::withMessages([
                'decision' => __('Normal promotion/completion is blocked because this student has a failed or absent compulsory subject (or no published annual result).'),
            ]);
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        $isExceptional = $decision === PromotionDecision::ExceptionalPromoted;

        if ($isExceptional && mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => __('A clear written reason (at least 5 characters) is mandatory for exceptional promotion.'),
            ]);
        }

        // Handle Class 10 Completion (no new enrollment required; login stays untouched per §52)
        if ($decision === PromotionDecision::Completed) {
            return DB::transaction(function () use ($sourceEnrollment, $publication, $reason, $actor) {
                $lockedEnrollment = Enrollment::query()->lockForUpdate()->findOrFail($sourceEnrollment->id);

                if (Promotion::query()->where('source_enrollment_id', $lockedEnrollment->id)->exists()) {
                    throw ValidationException::withMessages([
                        'enrollment' => __('A promotion decision has already been recorded for this enrollment.'),
                    ]);
                }

                $lockedEnrollment->update(['status' => Enrollment::STATUS_COMPLETED]);
                $lockedEnrollment->student()->update(['status' => StudentStatus::Completed]);

                return Promotion::query()->create([
                    'source_academic_year_id' => $lockedEnrollment->academic_year_id,
                    'target_academic_year_id' => null,
                    'source_enrollment_id' => $lockedEnrollment->id,
                    'target_enrollment_id' => null,
                    'student_id' => $lockedEnrollment->student_id,
                    'result_publication_id' => $publication?->id,
                    'decision' => PromotionDecision::Completed,
                    'is_exceptional' => false,
                    'reason' => $reason !== '' ? $reason : null,
                    'capacity_override' => false,
                    'capacity_override_reason' => null,
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                ]);
            });
        }

        // Validate target academic year, target classroom, group & manual class roll (§48)
        $targetYearId = (int) ($payload['target_academic_year_id'] ?? 0);
        $targetClassroomId = (int) ($payload['target_classroom_id'] ?? 0);

        if ($targetYearId <= 0 || $targetYearId === (int) $sourceEnrollment->academic_year_id) {
            throw ValidationException::withMessages([
                'target_academic_year_id' => __('Please select a different target academic year.'),
            ]);
        }

        $targetYear = AcademicYear::query()->find($targetYearId);
        if (! $targetYear) {
            throw ValidationException::withMessages([
                'target_academic_year_id' => __('Selected target academic year does not exist.'),
            ]);
        }

        $sourceYear = $sourceEnrollment->academicYear;
        if (! $sourceYear || $targetYear->year <= $sourceYear->year) {
            throw ValidationException::withMessages([
                'target_academic_year_id' => __('The target academic year must be a later year than the source academic year.'),
            ]);
        }

        if (! $targetYear->is_active) {
            throw ValidationException::withMessages([
                'target_academic_year_id' => __('The selected target academic year is inactive.'),
            ]);
        }

        $expectedTargetClassId = $decision === PromotionDecision::Retained
            ? $sourceClass->id
            : $nextClass->id;

        $targetClassroomPreview = Classroom::query()
            ->with('schoolClass')
            ->find($targetClassroomId);

        if (
            ! $targetClassroomPreview
            || ! $targetClassroomPreview->is_active
            || (int) $targetClassroomPreview->academic_year_id !== $targetYear->id
            || (int) $targetClassroomPreview->school_class_id !== (int) $expectedTargetClassId
        ) {
            throw ValidationException::withMessages([
                'target_classroom_id' => __('Please select a valid active target classroom matching the target academic year and class.'),
            ]);
        }

        // Academic group validation (Classes 9-10 require a valid group)
        $resolvedGroup = null;
        if ($targetClassroomPreview->schoolClass->has_group) {
            $resolvedGroup = AcademicGroup::tryFrom((string) ($payload['academic_group'] ?? ''));
            if (! $resolvedGroup) {
                throw ValidationException::withMessages([
                    'academic_group' => __('Academic group (Science, Humanities, or Business Studies) is required for this class.'),
                ]);
            }
        }

        // Manual class roll validation (§48)
        $rawRoll = $payload['class_roll'] ?? null;
        if ($rawRoll === null || $rawRoll === '' || ! ctype_digit((string) $rawRoll) || (int) $rawRoll < 1) {
            throw ValidationException::withMessages([
                'class_roll' => __('Please enter a valid positive integer for the new Class Roll.'),
            ]);
        }
        $classRoll = (int) $rawRoll;

        $allowCapacityOverride = (bool) ($payload['allow_capacity_override'] ?? false);
        $capacityOverrideReason = trim((string) ($payload['capacity_override_reason'] ?? ''));

        return DB::transaction(function () use (
            $sourceEnrollment,
            $targetYear,
            $targetClassroomId,
            $resolvedGroup,
            $classRoll,
            $publication,
            $decision,
            $isExceptional,
            $reason,
            $allowCapacityOverride,
            $capacityOverrideReason,
            $actor
        ) {
            $lockedSource = Enrollment::query()->lockForUpdate()->findOrFail($sourceEnrollment->id);

            if (Promotion::query()->where('source_enrollment_id', $lockedSource->id)->exists()) {
                throw ValidationException::withMessages([
                    'enrollment' => __('A promotion decision has already been recorded for this enrollment.'),
                ]);
            }

            // Ensure student is not already enrolled in the target academic year
            $alreadyEnrolledInTargetYear = Enrollment::query()
                ->where('student_id', $lockedSource->student_id)
                ->where('academic_year_id', $targetYear->id)
                ->exists();

            if ($alreadyEnrolledInTargetYear) {
                throw ValidationException::withMessages([
                    'target_academic_year_id' => __('This student already has an enrollment in the selected target academic year.'),
                ]);
            }

            /** @var Classroom $lockedClassroom */
            $lockedClassroom = Classroom::query()->lockForUpdate()->findOrFail($targetClassroomId);

            // Check roll uniqueness in the target classroom
            $rollTaken = Enrollment::query()
                ->where('classroom_id', $lockedClassroom->id)
                ->where('class_roll', $classRoll)
                ->exists();

            if ($rollTaken) {
                throw ValidationException::withMessages([
                    'class_roll' => __('Class Roll :roll is already assigned in the selected target classroom.', ['roll' => $classRoll]),
                ]);
            }

            // Seat capacity check with Super-Admin-only override
            $currentOccupied = Enrollment::query()
                ->where('classroom_id', $lockedClassroom->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->count();

            $capacityExceeded = $lockedClassroom->capacity > 0 && $currentOccupied >= $lockedClassroom->capacity;
            $usedOverride = false;

            if ($capacityExceeded) {
                if (! $actor->hasRole('super-admin')) {
                    throw ValidationException::withMessages([
                        'target_classroom_id' => __('The selected target classroom has reached its seat capacity (:occupied/:capacity). Only Super Admin can override.', [
                            'occupied' => $currentOccupied,
                            'capacity' => $lockedClassroom->capacity,
                        ]),
                    ]);
                }

                if (! $allowCapacityOverride || mb_strlen($capacityOverrideReason) < 5) {
                    throw ValidationException::withMessages([
                        'capacity_override_reason' => __('Target classroom is full (:occupied/:capacity). Confirm capacity override and provide a reason.', [
                            'occupied' => $currentOccupied,
                            'capacity' => $lockedClassroom->capacity,
                        ]),
                    ]);
                }

                $usedOverride = true;
            }

            // Preserve old enrollment intact (only change status); permanent student_id stays untouched (§48)
            $lockedSource->update(['status' => Enrollment::STATUS_PROMOTED]);

            $targetEnrollment = Enrollment::query()->create([
                'student_id' => $lockedSource->student_id,
                'academic_year_id' => $targetYear->id,
                'classroom_id' => $lockedClassroom->id,
                'academic_group' => $resolvedGroup,
                'class_roll' => $classRoll,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => now()->toDateString(),
            ]);

            return Promotion::query()->create([
                'source_academic_year_id' => $lockedSource->academic_year_id,
                'target_academic_year_id' => $targetYear->id,
                'source_enrollment_id' => $lockedSource->id,
                'target_enrollment_id' => $targetEnrollment->id,
                'student_id' => $lockedSource->student_id,
                'result_publication_id' => $publication?->id,
                'decision' => $decision,
                'is_exceptional' => $isExceptional,
                'reason' => $reason !== '' ? $reason : null,
                'capacity_override' => $usedOverride,
                'capacity_override_reason' => $usedOverride ? $capacityOverrideReason : null,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);
        });
    }

    private function isEligibleByAnnualResult(?ResultPublication $publication, Enrollment $sourceEnrollment): bool
    {
        if (! $publication) {
            return false;
        }

        $result = StudentResult::query()
            ->where('result_publication_id', $publication->id)
            ->where('enrollment_id', $sourceEnrollment->id)
            ->first();

        if (! $result || ! $result->is_passed) {
            return false;
        }

        $hasCompulsoryFailureOrAbsence = $result->subjects()
            ->where('is_fourth_subject', false)
            ->where(function ($query) {
                $query->where('is_passed', false)
                    ->orWhere('is_absent', true);
            })
            ->exists();

        return ! $hasCompulsoryFailureOrAbsence;
    }
}
