<?php

namespace App\Actions\Marks;

use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\User;
use App\Services\MarkEligibilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveMarkSheetAction
{
    public function __construct(
        private readonly MarkEligibilityService $eligibility
    ) {}

    /**
     * @param  array<int|string, array{entry_state?: string, written_marks?: mixed, mcq_marks?: mixed, practical_marks?: mixed}>  $rows  Keyed by enrollment_id
     * @return array{sheet: MarkSheet, scored: int, absent: int, not_entered: int}
     */
    public function execute(
        Exam $exam,
        Classroom $classroom,
        ExamSubject $examSubject,
        array $rows,
        User $actor
    ): array {
        if (! $exam->is_active || ! $exam->is_mark_entry_open) {
            throw ValidationException::withMessages([
                'exam' => __('Mark entry is currently closed for this exam.'),
            ]);
        }

        $eligibleEnrollments = $this->eligibility
            ->eligibleEnrollments($exam, $classroom, $examSubject)
            ->keyBy('id');

        $hasWritten = $examSubject->hasWritten();
        $hasMcq = $examSubject->hasMcq();
        $hasPractical = $examSubject->hasPractical();

        $errors = [];
        $preparedRows = [];

        foreach ($eligibleEnrollments as $enrollmentId => $enrollment) {
            $input = $rows[$enrollmentId] ?? $rows[(string) $enrollmentId] ?? [];
            $state = MarkEntryState::tryFrom((string) ($input['entry_state'] ?? MarkEntryState::NotEntered->value));

            if (! $state) {
                $errors["rows.{$enrollmentId}"] = __('Invalid mark entry state for roll :roll.', ['roll' => $enrollment->class_roll]);

                continue;
            }

            if ($state !== MarkEntryState::Scored) {
                $preparedRows[$enrollmentId] = [
                    'enrollment' => $enrollment,
                    'entry_state' => $state,
                    'written_marks' => null,
                    'mcq_marks' => null,
                    'practical_marks' => null,
                    'total_marks' => null,
                ];

                continue;
            }

            $written = $this->parseComponent(
                $input['written_marks'] ?? null,
                $hasWritten,
                (float) $examSubject->written_full_marks,
                __('Written'),
                $enrollment->class_roll,
                $enrollmentId,
                $errors
            );

            $mcq = $this->parseComponent(
                $input['mcq_marks'] ?? null,
                $hasMcq,
                (float) $examSubject->mcq_full_marks,
                __('MCQ'),
                $enrollment->class_roll,
                $enrollmentId,
                $errors
            );

            $practical = $this->parseComponent(
                $input['practical_marks'] ?? null,
                $hasPractical,
                (float) $examSubject->practical_full_marks,
                __('Practical'),
                $enrollment->class_roll,
                $enrollmentId,
                $errors
            );

            $total = round(($written ?? 0) + ($mcq ?? 0) + ($practical ?? 0), 2);

            $preparedRows[$enrollmentId] = [
                'enrollment' => $enrollment,
                'entry_state' => MarkEntryState::Scored,
                'written_marks' => $written,
                'mcq_marks' => $mcq,
                'practical_marks' => $practical,
                'total_marks' => $total,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $now = now();
        $counts = ['scored' => 0, 'absent' => 0, 'not_entered' => 0];

        $sheet = DB::transaction(function () use (
            $exam,
            $classroom,
            $examSubject,
            $preparedRows,
            $actor,
            $now,
            &$counts
        ): MarkSheet {
            $sheet = MarkSheet::query()->firstOrCreate(
                [
                    'exam_id' => $exam->id,
                    'classroom_id' => $classroom->id,
                    'exam_subject_id' => $examSubject->id,
                ],
                [
                    'status' => MarkWorkflowStatus::Draft,
                ]
            );

            $sheet = MarkSheet::query()->lockForUpdate()->findOrFail($sheet->id);

            if ($sheet->status !== MarkWorkflowStatus::Draft) {
                throw ValidationException::withMessages([
                    'sheet' => __('This mark sheet is locked (:status) and cannot be edited.', [
                        'status' => $sheet->status->label(),
                    ]),
                ]);
            }

            foreach ($preparedRows as $payload) {
                $enrollment = $payload['enrollment'];
                /** @var MarkEntryState $state */
                $state = $payload['entry_state'];

                Mark::updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'exam_subject_id' => $examSubject->id,
                        'student_id' => $enrollment->student_id,
                    ],
                    [
                        'mark_sheet_id' => $sheet->id,
                        'classroom_id' => $classroom->id,
                        'enrollment_id' => $enrollment->id,
                        'entry_state' => $state,
                        'written_marks' => $payload['written_marks'],
                        'mcq_marks' => $payload['mcq_marks'],
                        'practical_marks' => $payload['practical_marks'],
                        'total_marks' => $payload['total_marks'],
                        'entered_by' => $actor->id,
                        'entered_at' => $now,
                    ]
                );

                $counts[$state->value]++;
            }

            return $sheet;
        });

        return [
            'sheet' => $sheet,
            'scored' => $counts['scored'],
            'absent' => $counts['absent'],
            'not_entered' => $counts['not_entered'],
        ];
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function parseComponent(
        mixed $rawValue,
        bool $isEnabled,
        float $fullMarks,
        string $componentLabel,
        int $roll,
        int $enrollmentId,
        array &$errors
    ): ?float {
        if (! $isEnabled) {
            return null;
        }

        if ($rawValue === null || $rawValue === '' || ! is_numeric($rawValue)) {
            $errors["rows.{$enrollmentId}"] = __('Roll :roll: :component mark is required for scored students.', [
                'roll' => $roll,
                'component' => $componentLabel,
            ]);

            return null;
        }

        $value = round((float) $rawValue, 2);

        if ($value < 0 || $value > $fullMarks) {
            $errors["rows.{$enrollmentId}"] = __('Roll :roll: :component mark must be between 0 and :max.', [
                'roll' => $roll,
                'component' => $componentLabel,
                'max' => ExamSubject::formatMark($fullMarks),
            ]);

            return null;
        }

        return $value;
    }
}
