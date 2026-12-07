<?php

namespace App\Actions\Exams;

use App\Models\AcademicSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncExamSubjectsAction
{
    /**
     * @param  array<int|string, array<string, mixed>>  $rows  Keyed by academic_subject_id
     * @return array{saved: int, removed: int}
     */
    public function execute(Exam $exam, array $rows): array
    {
        $academicSubjectIds = array_map('intval', array_keys($rows));

        $validSubjects = AcademicSubject::query()
            ->with('subject')
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('school_class_id', $exam->school_class_id)
            ->whereIn('id', $academicSubjectIds)
            ->get()
            ->keyBy('id');

        $errors = [];
        $preparedToSave = [];
        $enabledIds = [];

        foreach ($rows as $rawId => $row) {
            $academicSubjectId = (int) $rawId;
            $academicSubject = $validSubjects->get($academicSubjectId);

            if (! $academicSubject) {
                continue;
            }

            if (! filter_var($row['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $enabledIds[] = $academicSubjectId;
            $subjectLabel = $academicSubject->subject->displayName();

            $writtenFull = round((float) ($row['written_full_marks'] ?? 0), 2);
            $writtenPass = round((float) ($row['written_pass_marks'] ?? 0), 2);
            $mcqFull = round((float) ($row['mcq_full_marks'] ?? 0), 2);
            $mcqPass = round((float) ($row['mcq_pass_marks'] ?? 0), 2);
            $practicalFull = round((float) ($row['practical_full_marks'] ?? 0), 2);
            $practicalPass = round((float) ($row['practical_pass_marks'] ?? 0), 2);
            $requireComponentPass = filter_var($row['require_component_pass'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $totalFull = round($writtenFull + $mcqFull + $practicalFull, 2);
            $componentPassSum = round($writtenPass + $mcqPass + $practicalPass, 2);
            $totalPass = round((float) ($row['total_pass_marks'] ?? 0), 2);

            if ($writtenFull < 0 || $writtenPass < 0 || $mcqFull < 0 || $mcqPass < 0 || $practicalFull < 0 || $practicalPass < 0 || $totalPass < 0) {
                $errors["subjects.{$academicSubjectId}"] = __(':subject: Marks cannot be negative.', ['subject' => $subjectLabel]);

                continue;
            }

            if ($totalFull <= 0) {
                $errors["subjects.{$academicSubjectId}"] = __(':subject: At least one component must have full marks greater than 0.', ['subject' => $subjectLabel]);

                continue;
            }

            if ($writtenPass > $writtenFull || $mcqPass > $mcqFull || $practicalPass > $practicalFull) {
                $errors["subjects.{$academicSubjectId}"] = __(':subject: Pass marks cannot exceed full marks in any component.', ['subject' => $subjectLabel]);

                continue;
            }

            if ($totalPass > $totalFull) {
                $errors["subjects.{$academicSubjectId}"] = __(':subject: Total pass marks cannot exceed total full marks (:total).', [
                    'subject' => $subjectLabel,
                    'total' => ExamSubject::formatMark($totalFull),
                ]);

                continue;
            }

            if ($requireComponentPass && $totalPass < $componentPassSum) {
                $errors["subjects.{$academicSubjectId}"] = __(':subject: Total pass marks must be at least the sum of component pass marks (:sum).', [
                    'subject' => $subjectLabel,
                    'sum' => ExamSubject::formatMark($componentPassSum),
                ]);

                continue;
            }

            $preparedToSave[$academicSubjectId] = [
                'written_full_marks' => $writtenFull,
                'written_pass_marks' => $writtenFull > 0 ? $writtenPass : 0,
                'mcq_full_marks' => $mcqFull,
                'mcq_pass_marks' => $mcqFull > 0 ? $mcqPass : 0,
                'practical_full_marks' => $practicalFull,
                'practical_pass_marks' => $practicalFull > 0 ? $practicalPass : 0,
                'total_full_marks' => $totalFull,
                'total_pass_marks' => $totalPass,
                'require_component_pass' => $requireComponentPass,
            ];
        }

        // Once marks exist for a subject, its full/pass configuration is locked:
        // changing it would silently invalidate percentages already entered.
        if ($preparedToSave !== []) {
            $existingSubjects = ExamSubject::query()
                ->where('exam_id', $exam->id)
                ->whereIn('academic_subject_id', array_keys($preparedToSave))
                ->withCount('marks')
                ->get()
                ->keyBy('academic_subject_id');

            foreach ($preparedToSave as $academicSubjectId => $payload) {
                $existing = $existingSubjects->get($academicSubjectId);

                if ($existing && $existing->marks_count > 0 && $this->marksConfigurationDiffers($existing, $payload)) {
                    $errors["subjects.{$academicSubjectId}"] = __(':subject: Marks configuration cannot be changed after marks have been entered for this subject.', [
                        'subject' => $validSubjects->get($academicSubjectId)?->subject?->displayName() ?? (string) $academicSubjectId,
                    ]);
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $saved = 0;
        $removed = 0;

        DB::transaction(function () use ($exam, $preparedToSave, $enabledIds, &$saved, &$removed): void {
            foreach ($preparedToSave as $academicSubjectId => $payload) {
                ExamSubject::updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'academic_subject_id' => $academicSubjectId,
                    ],
                    $payload
                );
                $saved++;
            }

            $toRemove = ExamSubject::query()
                ->where('exam_id', $exam->id)
                ->when($enabledIds !== [], fn ($q) => $q->whereNotIn('academic_subject_id', $enabledIds))
                ->get();

            foreach ($toRemove as $item) {
                if ($item->marks()->exists()) {
                    throw ValidationException::withMessages([
                        "subjects.{$item->academic_subject_id}" => __('Cannot remove a subject that already has marks recorded.'),
                    ]);
                }

                $item->delete();
                $removed++;
            }
        });

        return [
            'saved' => $saved,
            'removed' => $removed,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function marksConfigurationDiffers(ExamSubject $existing, array $payload): bool
    {
        foreach (['written_full_marks', 'written_pass_marks', 'mcq_full_marks', 'mcq_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'total_full_marks', 'total_pass_marks'] as $field) {
            if ((float) $existing->{$field} !== (float) ($payload[$field] ?? 0)) {
                return true;
            }
        }

        return (bool) $existing->require_component_pass !== (bool) ($payload['require_component_pass'] ?? false);
    }
}
