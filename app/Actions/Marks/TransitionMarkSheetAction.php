<?php

namespace App\Actions\Marks;

use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\User;
use App\Services\MarkEligibilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionMarkSheetAction
{
    public function __construct(
        private readonly MarkEligibilityService $eligibility
    ) {}

    public function submit(MarkSheet $markSheet, User $actor): MarkSheet
    {
        $markSheet->loadMissing(['exam', 'classroom', 'examSubject']);

        if (! $markSheet->exam->is_active || ! $markSheet->exam->is_mark_entry_open) {
            throw ValidationException::withMessages([
                'sheet' => __('Mark entry is currently closed for this exam.'),
            ]);
        }

        $eligibleEnrollments = $this->eligibility->eligibleEnrollments(
            $markSheet->exam,
            $markSheet->classroom,
            $markSheet->examSubject
        );

        if ($eligibleEnrollments->isEmpty()) {
            throw ValidationException::withMessages([
                'sheet' => __('Cannot submit a mark sheet with no eligible students.'),
            ]);
        }

        return DB::transaction(function () use ($markSheet, $eligibleEnrollments, $actor): MarkSheet {
            $locked = MarkSheet::query()->lockForUpdate()->findOrFail($markSheet->id);

            if ($locked->status !== MarkWorkflowStatus::Draft) {
                throw ValidationException::withMessages([
                    'sheet' => __('Only draft mark sheets can be submitted.'),
                ]);
            }

            $studentIds = $eligibleEnrollments->pluck('student_id')->all();

            $completedCount = Mark::query()
                ->where('exam_id', $locked->exam_id)
                ->where('exam_subject_id', $locked->exam_subject_id)
                ->whereIn('student_id', $studentIds)
                ->whereIn('entry_state', [MarkEntryState::Scored->value, MarkEntryState::Absent->value])
                ->count();

            $missingCount = count($studentIds) - $completedCount;

            if ($missingCount > 0) {
                throw ValidationException::withMessages([
                    'sheet' => __('Cannot submit: :count student(s) still have "Not Entered" status. Enter marks or mark them Absent first.', [
                        'count' => $missingCount,
                    ]),
                ]);
            }

            $locked->update([
                'status' => MarkWorkflowStatus::Submitted,
                'submitted_by' => $actor->id,
                'submitted_at' => now(),
                'review_note' => null,
            ]);

            return $locked;
        });
    }

    public function verify(MarkSheet $markSheet, User $actor, ?string $note = null): MarkSheet
    {
        return DB::transaction(function () use ($markSheet, $actor, $note): MarkSheet {
            $locked = MarkSheet::query()->lockForUpdate()->findOrFail($markSheet->id);

            if ($locked->status !== MarkWorkflowStatus::Submitted) {
                throw ValidationException::withMessages([
                    'sheet' => __('Only submitted mark sheets can be verified.'),
                ]);
            }

            $locked->update([
                'status' => MarkWorkflowStatus::Verified,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'review_note' => filled($note) ? trim($note) : null,
            ]);

            return $locked;
        });
    }

    public function approve(MarkSheet $markSheet, User $actor, ?string $note = null): MarkSheet
    {
        return DB::transaction(function () use ($markSheet, $actor, $note): MarkSheet {
            $locked = MarkSheet::query()->lockForUpdate()->findOrFail($markSheet->id);

            if ($locked->status !== MarkWorkflowStatus::Verified) {
                throw ValidationException::withMessages([
                    'sheet' => __('Only verified mark sheets can be approved.'),
                ]);
            }

            $locked->update([
                'status' => MarkWorkflowStatus::Approved,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'review_note' => filled($note) ? trim($note) : $locked->review_note,
            ]);

            return $locked;
        });
    }

    public function returnToDraft(MarkSheet $markSheet, User $actor, string $reason): MarkSheet
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'review_note' => __('Please provide a clear reason (at least 5 characters) when returning a mark sheet to draft.'),
            ]);
        }

        return DB::transaction(function () use ($markSheet, $actor, $reason): MarkSheet {
            $locked = MarkSheet::query()->lockForUpdate()->findOrFail($markSheet->id);

            if (! in_array($locked->status, [MarkWorkflowStatus::Submitted, MarkWorkflowStatus::Verified], true)) {
                throw ValidationException::withMessages([
                    'sheet' => __('Only submitted or verified mark sheets can be returned to draft.'),
                ]);
            }

            if ($locked->status === MarkWorkflowStatus::Submitted && ! $actor->can('marks.verify')) {
                abort(403);
            }

            if ($locked->status === MarkWorkflowStatus::Verified && ! $actor->can('marks.approve')) {
                abort(403);
            }

            $locked->update([
                'status' => MarkWorkflowStatus::Draft,
                'verified_by' => null,
                'verified_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'review_note' => $reason,
            ]);

            return $locked;
        });
    }
}
