<?php

namespace App\Actions\Exams;

use App\Models\AcademicSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CopyExamSubjectsAction
{
    public function execute(Exam $targetExam, Exam $sourceExam): int
    {
        if ($targetExam->id === $sourceExam->id) {
            throw ValidationException::withMessages([
                'source_exam_id' => __('Choose a different exam to copy from.'),
            ]);
        }

        if ((int) $targetExam->school_class_id !== (int) $sourceExam->school_class_id) {
            throw ValidationException::withMessages([
                'source_exam_id' => __('You can only copy subject setup from an exam of the same class.'),
            ]);
        }

        $sourceItems = $sourceExam->examSubjects()
            ->with('academicSubject')
            ->get();

        if ($sourceItems->isEmpty()) {
            throw ValidationException::withMessages([
                'source_exam_id' => __('The selected source exam has no configured subjects.'),
            ]);
        }

        $targetAcademicSubjects = AcademicSubject::query()
            ->where('academic_year_id', $targetExam->academic_year_id)
            ->where('school_class_id', $targetExam->school_class_id)
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (AcademicSubject $as) => $as->subject_id.':'.$as->academic_group_key);

        $copied = 0;

        DB::transaction(function () use ($targetExam, $sourceItems, $targetAcademicSubjects, &$copied): void {
            foreach ($sourceItems as $sourceItem) {
                $sourceAs = $sourceItem->academicSubject;
                if (! $sourceAs) {
                    continue;
                }

                $lookupKey = $sourceAs->subject_id.':'.$sourceAs->academic_group_key;
                $targetAs = $targetAcademicSubjects->get($lookupKey);

                if (! $targetAs) {
                    continue;
                }

                $payload = [
                    'written_full_marks' => $sourceItem->written_full_marks,
                    'written_pass_marks' => $sourceItem->written_pass_marks,
                    'mcq_full_marks' => $sourceItem->mcq_full_marks,
                    'mcq_pass_marks' => $sourceItem->mcq_pass_marks,
                    'practical_full_marks' => $sourceItem->practical_full_marks,
                    'practical_pass_marks' => $sourceItem->practical_pass_marks,
                    'total_full_marks' => $sourceItem->total_full_marks,
                    'total_pass_marks' => $sourceItem->total_pass_marks,
                    'require_component_pass' => $sourceItem->require_component_pass,
                ];

                // Never silently overwrite the configuration of a subject that
                // already has marks entered in the target exam.
                $existing = ExamSubject::query()
                    ->where('exam_id', $targetExam->id)
                    ->where('academic_subject_id', $targetAs->id)
                    ->withCount('marks')
                    ->first();

                if ($existing && $existing->marks_count > 0 && $this->marksConfigurationDiffers($existing, $payload)) {
                    throw ValidationException::withMessages([
                        'source_exam_id' => __('Cannot overwrite the marks configuration of :subject because marks have already been entered for it in the target exam.', [
                            'subject' => $targetAs->subject?->displayName() ?? (string) $targetAs->id,
                        ]),
                    ]);
                }

                ExamSubject::updateOrCreate(
                    [
                        'exam_id' => $targetExam->id,
                        'academic_subject_id' => $targetAs->id,
                    ],
                    $payload
                );

                $copied++;
            }
        });

        return $copied;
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
