<?php

namespace App\Actions\Results;

use App\Enums\MarkEntryState;
use App\Enums\ResultPublicationStatus;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkCorrectionLog;
use App\Models\ResultPublication;
use App\Models\StudentResult;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectPublishedMarkAction
{
    public function __construct(
        private readonly CalculateResultPublicationAction $calculateAction,
    ) {}

    /**
     * Correct a published mark, record an immutable correction log, archive the previous result
     * revision, and recalculate the original cohort as a draft requiring reapproval and republication.
     *
     * @param  array{
     *     entry_state: string,
     *     written_marks?: float|int|string|null,
     *     mcq_marks?: float|int|string|null,
     *     practical_marks?: float|int|string|null,
     *     reason: string
     * }  $payload
     * @return array{log: MarkCorrectionLog, publication: ResultPublication}
     */
    public function execute(
        ResultPublication $publication,
        Mark $mark,
        array $payload,
        User $actor,
    ): array {
        if (! $actor->can('results.correct-published')) {
            throw new AuthorizationException(__('You do not have permission to correct published results.'));
        }

        $publication->loadMissing(['resultScheme.schemeExams']);

        // Allow correction if currently Published, OR already in a post-publication correction cycle
        $isPublishedOrInCorrectionCycle = $publication->status === ResultPublicationStatus::Published
            || $publication->correctionLogs()->exists();

        if (! $isPublishedOrInCorrectionCycle) {
            throw ValidationException::withMessages([
                'publication' => __('This result has not been published yet. Return the mark sheet to draft for regular mark edits.'),
            ]);
        }

        $schemeExamIds = $publication->resultScheme->schemeExams
            ->pluck('exam_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! in_array((int) $mark->exam_id, $schemeExamIds, true)) {
            throw ValidationException::withMessages([
                'mark' => __('The selected mark does not belong to any exam in this result scheme.'),
            ]);
        }

        $studentResult = StudentResult::query()
            ->where('result_publication_id', $publication->id)
            ->where('student_id', $mark->student_id)
            ->first();

        if (! $studentResult) {
            throw ValidationException::withMessages([
                'mark' => __('The selected mark belongs to a student who is not part of this published result.'),
            ]);
        }

        $scheme = $publication->resultScheme;
        if (
            (int) $studentResult->academic_year_id !== (int) $scheme->academic_year_id
            || (int) $studentResult->school_class_id !== (int) $scheme->school_class_id
        ) {
            throw ValidationException::withMessages([
                'mark' => __('The selected student does not belong to the academic year and class of this result scheme.'),
            ]);
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => __('Please provide a clear reason for this correction (at least 5 characters).'),
            ]);
        }

        $newState = MarkEntryState::tryFrom((string) ($payload['entry_state'] ?? ''));
        if (! in_array($newState, [MarkEntryState::Scored, MarkEntryState::Absent], true)) {
            throw ValidationException::withMessages([
                'entry_state' => __('Corrected mark status must be either Scored or Absent.'),
            ]);
        }

        /** @var ExamSubject $examSubject */
        $examSubject = ExamSubject::query()->findOrFail($mark->exam_subject_id);

        $newWritten = null;
        $newMcq = null;
        $newPractical = null;
        $newTotal = null;

        if ($newState === MarkEntryState::Scored) {
            $newWritten = $this->validateComponent(
                $payload['written_marks'] ?? null,
                $examSubject->hasWritten(),
                (float) $examSubject->written_full_marks,
                'written_marks',
                __('Written')
            );

            $newMcq = $this->validateComponent(
                $payload['mcq_marks'] ?? null,
                $examSubject->hasMcq(),
                (float) $examSubject->mcq_full_marks,
                'mcq_marks',
                __('MCQ')
            );

            $newPractical = $this->validateComponent(
                $payload['practical_marks'] ?? null,
                $examSubject->hasPractical(),
                (float) $examSubject->practical_full_marks,
                'practical_marks',
                __('Practical')
            );

            $newTotal = round(($newWritten ?? 0.0) + ($newMcq ?? 0.0) + ($newPractical ?? 0.0), 2);
        }

        // Prevent creating a no-op correction log
        $hasChanged = $mark->entry_state !== $newState
            || $this->marksDiffer($mark->written_marks, $newWritten)
            || $this->marksDiffer($mark->mcq_marks, $newMcq)
            || $this->marksDiffer($mark->practical_marks, $newPractical)
            || $this->marksDiffer($mark->total_marks, $newTotal);

        if (! $hasChanged) {
            throw ValidationException::withMessages([
                'entry_state' => __('No changes were detected compared to the existing mark.'),
            ]);
        }

        return DB::transaction(function () use (
            $publication,
            $mark,
            $newState,
            $newWritten,
            $newMcq,
            $newPractical,
            $newTotal,
            $reason,
            $actor
        ) {
            $lockedMark = Mark::query()->lockForUpdate()->findOrFail($mark->id);

            $oldState = $lockedMark->entry_state;
            $oldWritten = $lockedMark->written_marks;
            $oldMcq = $lockedMark->mcq_marks;
            $oldPractical = $lockedMark->practical_marks;
            $oldTotal = $lockedMark->total_marks;

            $lockedMark->update([
                'entry_state' => $newState,
                'written_marks' => $newWritten,
                'mcq_marks' => $newMcq,
                'practical_marks' => $newPractical,
                'total_marks' => $newTotal,
            ]);

            $log = MarkCorrectionLog::query()->create([
                'result_publication_id' => $publication->id,
                'mark_id' => $lockedMark->id,
                'student_id' => $lockedMark->student_id,
                'exam_id' => $lockedMark->exam_id,
                'exam_subject_id' => $lockedMark->exam_subject_id,
                'old_entry_state' => $oldState,
                'new_entry_state' => $newState,
                'old_written_marks' => $oldWritten,
                'new_written_marks' => $newWritten,
                'old_mcq_marks' => $oldMcq,
                'new_mcq_marks' => $newMcq,
                'old_practical_marks' => $oldPractical,
                'new_practical_marks' => $newPractical,
                'old_total_marks' => $oldTotal,
                'new_total_marks' => $newTotal,
                'reason' => $reason,
                'corrected_by' => $actor->id,
                'corrected_at' => now(),
            ]);

            // The correction invalidates the publication. The calculation action archives the prior
            // revision, resets approval/publication metadata, and recalculates the original cohort.
            $recalculatedPublication = $this->calculateAction->execute(
                scheme: $publication->resultScheme,
                actor: $actor,
                note: __('Recalculated after published mark correction: :reason', ['reason' => $reason]),
                allowPublishedRecalculation: true,
                preservePublishedSnapshot: true,
            );

            return [
                'log' => $log,
                'publication' => $recalculatedPublication,
            ];
        });
    }

    private function validateComponent(
        mixed $rawValue,
        bool $isEnabled,
        float $fullMarks,
        string $field,
        string $label,
    ): ?float {
        if (! $isEnabled) {
            return null;
        }

        if ($rawValue === null || $rawValue === '') {
            throw ValidationException::withMessages([
                $field => __(':label marks are required when status is Scored.', ['label' => $label]),
            ]);
        }

        if (! is_numeric($rawValue)) {
            throw ValidationException::withMessages([
                $field => __(':label marks must be a valid number.', ['label' => $label]),
            ]);
        }

        $value = round((float) $rawValue, 2);

        if ($value < 0 || $value > $fullMarks) {
            throw ValidationException::withMessages([
                $field => __(':label marks must be between 0 and :max.', [
                    'label' => $label,
                    'max' => ExamSubject::formatMark($fullMarks),
                ]),
            ]);
        }

        return $value;
    }

    private function marksDiffer(?float $old, ?float $new): bool
    {
        if ($old === null && $new === null) {
            return false;
        }

        if ($old === null || $new === null) {
            return true;
        }

        return abs($old - $new) > 0.001;
    }
}
