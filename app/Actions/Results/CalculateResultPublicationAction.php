<?php

namespace App\Actions\Results;

use App\Enums\AuditCategory;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Enums\PaperEvaluationMode;
use App\Enums\ResultPublicationStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicSubject;
use App\Models\Enrollment;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\ResultPublication;
use App\Models\ResultScheme;
use App\Models\ResultSchemeExam;
use App\Models\StudentResult;
use App\Models\StudentResultSubject;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\BangladeshGrading;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalculateResultPublicationAction
{
    public function execute(
        ResultScheme $scheme,
        User $actor,
        ?string $note = null,
        bool $allowPublishedRecalculation = false,
        bool $preservePublishedSnapshot = false,
    ): ResultPublication {
        $scheme->load([
            'academicYear',
            'schoolClass',
            'schemeExams.exam',
            'publication',
        ]);

        if (
            ! $allowPublishedRecalculation
            && $scheme->publication?->status === ResultPublicationStatus::Published
        ) {
            throw ValidationException::withMessages([
                'result_scheme' => __('Published results cannot be recalculated directly. Use the published result correction workflow instead.'),
            ]);
        }

        if ($scheme->schemeExams->isEmpty()) {
            throw ValidationException::withMessages([
                'scheme' => __('This result scheme has no exams attached.'),
            ]);
        }

        $weightSumCents = $scheme->schemeExams->sum(fn (ResultSchemeExam $se) => (int) round(((float) $se->weight_percent) * 100));
        if ($weightSumCents !== 10000) {
            throw ValidationException::withMessages([
                'scheme' => __('Total exam weight in this result scheme must equal 100%.'),
            ]);
        }

        $examIds = $scheme->schemeExams->pluck('exam_id')->all();

        // Guard: Ensure no unapproved mark sheets exist for the included exams
        $unapprovedCount = MarkSheet::query()
            ->whereIn('exam_id', $examIds)
            ->where('status', '!=', MarkWorkflowStatus::Approved->value)
            ->count();

        if ($unapprovedCount > 0) {
            throw ValidationException::withMessages([
                'scheme' => __('Cannot calculate results: :count mark sheet(s) in the included exams are not yet Approved.', [
                    'count' => $unapprovedCount,
                ]),
            ]);
        }

        $approvedSheets = MarkSheet::query()
            ->whereIn('exam_id', $examIds)
            ->where('status', MarkWorkflowStatus::Approved->value)
            ->get(['id', 'exam_id', 'exam_subject_id', 'classroom_id']);

        $approvedSheetIds = $approvedSheets->pluck('id')->all();

        if ($approvedSheetIds === []) {
            throw ValidationException::withMessages([
                'scheme' => __('No approved mark sheets were found for the exams in this scheme.'),
            ]);
        }

        $primarySchemeExam = $scheme->schemeExams->firstWhere('is_primary', true)
            ?? $scheme->schemeExams->sortByDesc('weight_percent')->first();
        $isSingleExam = $scheme->schemeExams->count() === 1;

        // Index ExamSubjects by [exam_id][academic_subject_id]
        $examSubjectsByExam = [];
        foreach ($scheme->schemeExams as $se) {
            foreach ($se->exam->examSubjects as $es) {
                $examSubjectsByExam[$se->exam_id][$es->academic_subject_id] = $es;
            }
        }

        $primaryExamSubjects = $examSubjectsByExam[$primarySchemeExam->exam_id] ?? [];
        if ($primaryExamSubjects === []) {
            throw ValidationException::withMessages([
                'scheme' => __('The primary exam in this scheme has no configured exam subjects.'),
            ]);
        }

        // During a post-publication correction, the original published cohort is authoritative.
        // Never add students who enrolled later, and never replace historical identity with live
        // enrollment identity for students whose enrollment details have since changed.
        $snapshotResultsByStudent = $preservePublishedSnapshot
            ? ($scheme->publication?->studentResults()->with('subjects')->get() ?? collect())->keyBy('student_id')
            : collect();

        $enrollments = Enrollment::query()
            ->with(['student', 'classroom', 'fourthSubject'])
            ->where('academic_year_id', $scheme->academic_year_id)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->whereHas('classroom', fn ($q) => $q->where('school_class_id', $scheme->school_class_id))
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Studying->value))
            ->when($preservePublishedSnapshot, fn ($q) => $q->whereIn('student_id', $snapshotResultsByStudent->keys()))
            ->get();

        if ($enrollments->isEmpty() && ! ($preservePublishedSnapshot && $snapshotResultsByStudent->isNotEmpty())) {
            throw ValidationException::withMessages([
                'scheme' => __('No active studying enrollments found for this class and academic year.'),
            ]);
        }

        // Load all approved marks for these students across scheme exams
        $marks = Mark::query()
            ->whereIn('mark_sheet_id', $approvedSheetIds)
            ->whereIn('student_id', $enrollments->pluck('student_id'))
            ->get();

        // Index marks by [student_id][exam_id][exam_subject_id]
        $marksIndex = [];
        foreach ($marks as $mark) {
            $marksIndex[$mark->student_id][$mark->exam_id][$mark->exam_subject_id] = $mark;
        }

        // Index approved sheets by [exam_id][exam_subject_id][classroom_id]
        $approvedSheetsIndex = [];
        foreach ($approvedSheets as $sheet) {
            $approvedSheetsIndex[$sheet->exam_id][$sheet->exam_subject_id][$sheet->classroom_id][] = (int) $sheet->id;
        }

        if ($enrollments->isNotEmpty()) {
            $this->assertCalculationDataIsComplete(
                $scheme,
                $enrollments,
                $primaryExamSubjects,
                $examSubjectsByExam,
                $approvedSheetsIndex,
                $marksIndex
            );
        }

        return DB::transaction(function () use (
            $scheme,
            $actor,
            $primarySchemeExam,
            $isSingleExam,
            $examSubjectsByExam,
            $primaryExamSubjects,
            $enrollments,
            $marksIndex,
            $note,
            $preservePublishedSnapshot,
            $snapshotResultsByStudent
        ): ResultPublication {
            // Every correction invalidates the previous approval/publication. The previous
            // published cohort is retained below as immutable row data for restoration.
            $publicationData = [
                'academic_year_id' => $scheme->academic_year_id,
                'school_class_id' => $scheme->school_class_id,
                'status' => ResultPublicationStatus::Calculated,
                'calculated_by' => $actor->id,
                'calculated_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'published_by' => null,
                'published_at' => null,
            ];

            if ($note !== null) {
                $publicationData['note'] = mb_substr($note, 0, 500);
            }

            $previousPublicationStatus = $scheme->publication?->status?->value
                ?? ResultPublicationStatus::Calculated->value;
            $previousApproval = [
                'status' => $previousPublicationStatus,
                'calculated_by' => $scheme->publication?->calculated_by,
                'calculated_at' => $scheme->publication?->calculated_at?->toISOString(),
                'approved_by' => $scheme->publication?->approved_by,
                'approved_at' => $scheme->publication?->approved_at?->toISOString(),
                'published_by' => $scheme->publication?->published_by,
                'published_at' => $scheme->publication?->published_at?->toISOString(),
                'note' => $scheme->publication?->note,
            ];

            $publication = ResultPublication::query()->updateOrCreate(
                ['result_scheme_id' => $scheme->id],
                $publicationData
            );

            // Keep a complete immutable copy of the previous result before replacing rows.
            // This preserves the exact published revision, including subject-level snapshots.
            $snapshotResults = $snapshotResultsByStudent;

            if ($preservePublishedSnapshot && $snapshotResults->isNotEmpty()) {
                // Two concurrent corrections must not compute the same next revision
                // number. Locking the publication row serializes this section; the
                // unique (publication, revision_number) index remains the last guard.
                DB::table('result_publications')
                    ->where('id', $publication->id)
                    ->lockForUpdate()
                    ->first();

                $revisionNumber = (int) DB::table('result_publication_revisions')
                    ->where('result_publication_id', $publication->id)
                    ->max('revision_number') + 1;

                DB::table('result_publication_revisions')->insert([
                    'result_publication_id' => $publication->id,
                    'revision_number' => $revisionNumber,
                    'previous_status' => $previousPublicationStatus,
                    'captured_by' => $actor->id,
                    'captured_at' => now(),
                    'reason' => $note,
                    'snapshot' => json_encode([
                        'publication' => $previousApproval,
                        'students' => $snapshotResults->map(fn (StudentResult $result) => [
                            'result' => $result->getAttributes(),
                            'subjects' => $result->subjects->map(fn (StudentResultSubject $subject) => $subject->getAttributes())->all(),
                        ])->values()->all(),
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Clear current calculated rows only after the immutable revision is stored.
            $publication->studentResults()->delete();

            $createdResults = collect();

            foreach ($enrollments as $enrollment) {
                // Determine eligible primary ExamSubjects for this student
                $studentPrimarySubjects = $this->eligiblePrimaryExamSubjects($enrollment, $primaryExamSubjects);

                if ($studentPrimarySubjects->isEmpty()) {
                    continue;
                }

                // A student's fourth subject is optional; eligiblePrimaryExamSubjects()
                // already excludes unassigned fourth-subject exam subjects.
                $fourthAcademicSubjectId = $enrollment->fourthSubject?->academic_subject_id;

                // Evaluate each raw subject (single exam or weighted across scheme exams)
                $rawSubjectEvaluations = [];

                foreach ($studentPrimarySubjects as $primaryEs) {
                    $as = $primaryEs->academicSubject;
                    $isFourth = $fourthAcademicSubjectId !== null && (int) $fourthAcademicSubjectId === (int) $as->id;

                    $rawSubjectEvaluations[] = $this->evaluateSingleAcademicSubject(
                        enrollment: $enrollment,
                        primaryEs: $primaryEs,
                        scheme: $scheme,
                        primarySchemeExam: $primarySchemeExam,
                        isSingleExam: $isSingleExam,
                        examSubjectsByExam: $examSubjectsByExam,
                        marksIndex: $marksIndex,
                        isFourth: $isFourth
                    );
                }

                // Apply Paper 1 & Paper 2 evaluation mode (§43)
                $finalSubjectRows = $scheme->paper_evaluation_mode === PaperEvaluationMode::Combined
                    ? $this->combinePairedPapers($rawSubjectEvaluations, $isSingleExam)
                    : $this->finalizeSeparatePapers($rawSubjectEvaluations);

                // Calculate totals, compulsory pass check, 4th subject bonus GPA
                $compulsoryRows = collect($finalSubjectRows)->where('is_fourth_subject', false);
                $fourthRow = collect($finalSubjectRows)->firstWhere('is_fourth_subject', true);

                $failedCompulsoryCount = $compulsoryRows->where('is_passed', false)->count();
                $isPassed = $compulsoryRows->isNotEmpty() && $failedCompulsoryCount === 0;

                $totalFull = round(collect($finalSubjectRows)->sum('full_marks'), 2);
                $compulsoryTotal = round($compulsoryRows->sum('obtained_marks'), 2);
                $grandTotal = round(collect($finalSubjectRows)->sum('obtained_marks'), 2);

                $gpaWithoutFourth = 0.00;
                $fourthBonusGp = 0.00;
                $finalGpa = 0.00;

                if ($isPassed) {
                    $compulsoryGpSum = $compulsoryRows->sum('grade_point');
                    $compulsoryCount = $compulsoryRows->count();
                    $gpaWithoutFourth = round($compulsoryGpSum / $compulsoryCount, 2);

                    if ($fourthRow && $fourthRow['is_passed'] && $fourthRow['grade_point'] > 2.00) {
                        $fourthBonusGp = round($fourthRow['grade_point'] - 2.00, 2);
                    }

                    // NCTB practice: add the fourth-subject bonus to the averaged GPA,
                    // not to the grade-point total before dividing by the subject count.
                    $finalGpa = min(5.00, round($gpaWithoutFourth + $fourthBonusGp, 2));
                }

                $letterGrade = BangladeshGrading::letterGradeFromGpa($finalGpa, $isPassed);

                $originalSnapshot = $preservePublishedSnapshot
                    ? $snapshotResults->get($enrollment->student_id)
                    : null;

                $studentResult = StudentResult::create([
                    'result_publication_id' => $publication->id,
                    'academic_year_id' => $originalSnapshot?->academic_year_id ?? $scheme->academic_year_id,
                    'school_class_id' => $originalSnapshot?->school_class_id ?? $scheme->school_class_id,
                    'shift_id' => $originalSnapshot?->shift_id ?? $enrollment->classroom->shift_id,
                    'classroom_id' => $originalSnapshot?->classroom_id ?? $enrollment->classroom_id,
                    'enrollment_id' => $originalSnapshot?->enrollment_id ?? $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'academic_group' => $originalSnapshot?->getRawOriginal('academic_group') ?? $enrollment->academic_group?->value,
                    'class_roll_snapshot' => $originalSnapshot?->class_roll_snapshot ?? $enrollment->class_roll,
                    'total_full_marks' => $totalFull,
                    'compulsory_total_marks' => $compulsoryTotal,
                    'total_marks' => $grandTotal,
                    'gpa_without_fourth' => $gpaWithoutFourth,
                    'fourth_subject_bonus_gp' => $fourthBonusGp,
                    'gpa' => $finalGpa,
                    'letter_grade' => $letterGrade,
                    'is_passed' => $isPassed,
                    'failed_compulsory_count' => $failedCompulsoryCount,
                    'merit_position' => null,
                ]);

                foreach ($finalSubjectRows as $idx => $row) {
                    StudentResultSubject::create([
                        'student_result_id' => $studentResult->id,
                        'academic_subject_id' => $row['academic_subject_id'],
                        'subject_code_snapshot' => $row['subject_code'],
                        'subject_name_snapshot' => $row['subject_name'],
                        'subject_name_bn_snapshot' => $row['subject_name_bn'],
                        'paper_group_code' => $row['paper_group_code'],
                        'is_combined_paper' => $row['is_combined_paper'],
                        'is_fourth_subject' => $row['is_fourth_subject'],
                        'is_absent' => $row['is_absent'],
                        'full_marks' => $row['full_marks'],
                        'pass_marks' => $row['pass_marks'],
                        'written_marks' => $row['written_marks'],
                        'mcq_marks' => $row['mcq_marks'],
                        'practical_marks' => $row['practical_marks'],
                        'obtained_marks' => $row['obtained_marks'],
                        'percentage' => $row['percentage'],
                        'letter_grade' => $row['letter_grade'],
                        'grade_point' => $row['grade_point'],
                        'is_passed' => $row['is_passed'],
                        'paper_breakdown' => $row['paper_breakdown'],
                        'sort_order' => $idx + 1,
                    ]);
                }

                $createdResults->push($studentResult);
            }

            // Only currently recalculated members participate in a new merit calculation.
            // Departed/promoted cohort members retain their previously published merit position.
            $recalculatedResults = $createdResults->values();

            if ($preservePublishedSnapshot && $snapshotResults->isNotEmpty()) {
                $recalculatedStudentIds = $recalculatedResults
                    ->map(fn (StudentResult $result) => (int) $result->student_id)
                    ->all();

                foreach ($snapshotResults as $snapshot) {
                    if (in_array((int) $snapshot->student_id, $recalculatedStudentIds, true)) {
                        continue;
                    }

                    // Restore students who left or were promoted since publication so the
                    // published result never loses a row during correction.
                    $restored = $snapshot->replicate();
                    $restored->result_publication_id = $publication->id;
                    $restored->save();

                    foreach ($snapshot->subjects as $snapshotSubject) {
                        $restoredSubject = $snapshotSubject->replicate();
                        $restoredSubject->student_result_id = $restored->id;
                        $restoredSubject->save();
                    }

                    $createdResults->push($restored);
                }
            }

            // Compute Merit Positions (§49 & §50): same year + class + shift (+ group for 9-10) across all sections
            $this->assignMeritPositions($recalculatedResults, (bool) $scheme->schoolClass->has_group);

            AuditLogger::record(
                category: AuditCategory::ResultCorrection,
                action: 'results_calculated',
                description: __('Results calculated for scheme :scheme.', ['scheme' => $scheme->scheme_name]),
                subject: $publication,
                subjectLabel: $scheme->scheme_name,
                newValues: [
                    'status' => $publication->status->value,
                    'student_result_count' => $createdResults->count(),
                    'preserved_published_snapshot' => $preservePublishedSnapshot,
                ],
                reason: $note,
                actor: $actor,
            );

            return $publication;
        });
    }

    /**
     * @param  array<int, ExamSubject>  $primaryExamSubjects
     * @return Collection<int, ExamSubject>
     */
    private function eligiblePrimaryExamSubjects(Enrollment $enrollment, array $primaryExamSubjects): Collection
    {
        $fourthAcademicSubjectId = $enrollment->fourthSubject?->academic_subject_id;

        return collect($primaryExamSubjects)
            ->filter(function (ExamSubject $es) use ($enrollment, $fourthAcademicSubjectId): bool {
                /** @var AcademicSubject $as */
                $as = $es->academicSubject;
                if (! $as->matchesGroup($enrollment->academic_group)) {
                    return false;
                }
                if (! $as->is_compulsory && $as->is_fourth_subject_eligible) {
                    return $fourthAcademicSubjectId !== null && (int) $fourthAcademicSubjectId === (int) $as->id;
                }

                return true;
            })
            ->sortBy(fn (ExamSubject $es) => [$es->academicSubject->sort_order, $es->academicSubject->subject->display_order, $es->id])
            ->values();
    }

    /**
     * Fail before writing anything when the scheme is missing exam subjects or approved marks.
     * Without this check the calculation silently treats gaps as absence or excludes a subject
     * from the pass check.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  array<int, array<int, ExamSubject>>  $examSubjectsByExam
     * @param  array<int, array<int, array<int, int>>>  $approvedSheetsIndex
     * @param  array<int, array<int, array<int, Mark>>>  $marksIndex
     */
    private function assertCalculationDataIsComplete(
        ResultScheme $scheme,
        Collection $enrollments,
        array $primaryExamSubjects,
        array $examSubjectsByExam,
        array $approvedSheetsIndex,
        array $marksIndex
    ): void {
        $gaps = [];

        foreach ($enrollments as $enrollment) {
            $studentId = (int) $enrollment->student_id;
            $studentLabel = $enrollment->student?->student_id ?: '#'.$studentId;
            $expectedSubjects = $this->eligiblePrimaryExamSubjects($enrollment, $primaryExamSubjects);

            if ($expectedSubjects->isEmpty()) {
                continue;
            }

            foreach ($scheme->schemeExams as $schemeExam) {
                $examLabel = $schemeExam->exam->exam_name ?: '#'.$schemeExam->exam_id;

                foreach ($expectedSubjects as $primaryEs) {
                    /** @var AcademicSubject $as */
                    $as = $primaryEs->academicSubject;
                    $subjectLabel = $as->subject?->subject_code ?: '#'.$as->id;

                    /** @var ExamSubject|null $examSubject */
                    $examSubject = $examSubjectsByExam[$schemeExam->exam_id][$as->id] ?? null;

                    if (! $examSubject || (float) $examSubject->total_full_marks <= 0) {
                        $gaps[] = __('Exam :exam has no configured subject :subject.', [
                            'exam' => $examLabel,
                            'subject' => $subjectLabel,
                        ]);

                        continue;
                    }

                    $sheetIds = $approvedSheetsIndex[$schemeExam->exam_id][$examSubject->id][$enrollment->classroom_id] ?? [];

                    if ($sheetIds === []) {
                        $gaps[] = __('Student :student has no approved mark sheet for :subject in :exam.', [
                            'student' => $studentLabel,
                            'subject' => $subjectLabel,
                            'exam' => $examLabel,
                        ]);

                        continue;
                    }

                    /** @var Mark|null $mark */
                    $mark = $marksIndex[$studentId][$schemeExam->exam_id][$examSubject->id] ?? null;

                    if (! $mark || ! in_array($mark->entry_state, [MarkEntryState::Scored, MarkEntryState::Absent], true)) {
                        $gaps[] = __('Student :student has no Scored/Absent mark for :subject in :exam.', [
                            'student' => $studentLabel,
                            'subject' => $subjectLabel,
                            'exam' => $examLabel,
                        ]);
                    }
                }
            }
        }

        if ($gaps === []) {
            return;
        }

        $gaps = array_values(array_unique($gaps));
        $preview = implode(' ', array_slice($gaps, 0, 8));
        if (count($gaps) > 8) {
            $preview .= ' …';
        }

        throw ValidationException::withMessages([
            'scheme' => __('Cannot calculate results: :count data gap(s) found. :gaps', [
                'count' => count($gaps),
                'gaps' => $preview,
            ]),
        ]);
    }

    private function evaluateSingleAcademicSubject(
        Enrollment $enrollment,
        ExamSubject $primaryEs,
        ResultScheme $scheme,
        ResultSchemeExam $primarySchemeExam,
        bool $isSingleExam,
        array $examSubjectsByExam,
        array $marksIndex,
        bool $isFourth
    ): array {
        $as = $primaryEs->academicSubject;
        $subject = $as->subject;
        $baseFull = (float) $primaryEs->total_full_marks;
        $basePass = (float) $primaryEs->total_pass_marks;

        if ($isSingleExam) {
            /** @var Mark|null $mark */
            $mark = $marksIndex[$enrollment->student_id][$primarySchemeExam->exam_id][$primaryEs->id] ?? null;
            $isAbsent = ! $mark || $mark->entry_state !== MarkEntryState::Scored;

            $written = $isAbsent ? null : ($mark->written_marks !== null ? (float) $mark->written_marks : null);
            $mcq = $isAbsent ? null : ($mark->mcq_marks !== null ? (float) $mark->mcq_marks : null);
            $practical = $isAbsent ? null : ($mark->practical_marks !== null ? (float) $mark->practical_marks : null);
            $obtained = $isAbsent ? 0.00 : round((float) $mark->total_marks, 2);

            $componentPassed = true;
            if (! $isAbsent && $primaryEs->require_component_pass) {
                if ($primaryEs->hasWritten() && ($written ?? 0) < (float) $primaryEs->written_pass_marks) {
                    $componentPassed = false;
                }
                if ($primaryEs->hasMcq() && ($mcq ?? 0) < (float) $primaryEs->mcq_pass_marks) {
                    $componentPassed = false;
                }
                if ($primaryEs->hasPractical() && ($practical ?? 0) < (float) $primaryEs->practical_pass_marks) {
                    $componentPassed = false;
                }
            }

            $passed = ! $isAbsent && $componentPassed && $obtained >= $basePass;

            return [
                'academic_subject_id' => $as->id,
                'subject_code' => $subject->subject_code,
                'subject_name' => $subject->subject_name,
                'subject_name_bn' => $subject->subject_name_bn,
                'paper_number' => $subject->paper_number,
                'paper_group_code' => $subject->paper_group_code,
                'is_fourth_subject' => $isFourth,
                'is_absent' => $isAbsent,
                'full_marks' => $baseFull,
                'pass_marks' => $basePass,
                'require_component_pass' => (bool) $primaryEs->require_component_pass,
                'written_full' => (float) $primaryEs->written_full_marks,
                'written_pass' => (float) $primaryEs->written_pass_marks,
                'mcq_full' => (float) $primaryEs->mcq_full_marks,
                'mcq_pass' => (float) $primaryEs->mcq_pass_marks,
                'practical_full' => (float) $primaryEs->practical_full_marks,
                'practical_pass' => (float) $primaryEs->practical_pass_marks,
                'written_marks' => $written,
                'mcq_marks' => $mcq,
                'practical_marks' => $practical,
                'obtained_marks' => $obtained,
                'component_passed' => $componentPassed,
                'is_passed' => $passed,
                'exam_breakdown' => null,
            ];
        }

        // Weighted multi-exam calculation (§42)
        $weightedTotal = 0.00;
        $primaryAbsent = false;
        $componentPassed = true;
        $componentRequired = false;
        $componentTotals = [
            'written' => ['full' => 0.0, 'pass' => 0.0, 'marks' => 0.0, 'defined' => false],
            'mcq' => ['full' => 0.0, 'pass' => 0.0, 'marks' => 0.0, 'defined' => false],
            'practical' => ['full' => 0.0, 'pass' => 0.0, 'marks' => 0.0, 'defined' => false],
        ];
        $examBreakdown = [];

        foreach ($scheme->schemeExams as $se) {
            /** @var ExamSubject|null $es */
            $es = $examSubjectsByExam[$se->exam_id][$as->id] ?? null;
            $weight = (float) $se->weight_percent;

            if (! $es || (float) $es->total_full_marks <= 0) {
                $examBreakdown[] = [
                    'exam_id' => $se->exam_id,
                    'exam_name' => $se->exam->exam_name,
                    'weight_percent' => $weight,
                    'obtained' => 0,
                    'full' => 0,
                    'weighted' => 0,
                    'absent' => true,
                ];
                if ($se->id === $primarySchemeExam->id) {
                    $primaryAbsent = true;
                }

                continue;
            }

            /** @var Mark|null $mark */
            $mark = $marksIndex[$enrollment->student_id][$se->exam_id][$es->id] ?? null;
            $absentInThisExam = ! $mark || $mark->entry_state !== MarkEntryState::Scored;

            if ($se->id === $primarySchemeExam->id && $absentInThisExam) {
                $primaryAbsent = true;
            }

            // Component minimums are defined per exam; use the raw marks of that exam so a
            // high weighted total cannot hide a failed written/MCQ/practical component.
            foreach (['written' => $es->hasWritten(), 'mcq' => $es->hasMcq(), 'practical' => $es->hasPractical()] as $component => $isDefined) {
                if (! $isDefined) {
                    continue;
                }

                $componentTotals[$component]['defined'] = true;
                $componentTotals[$component]['full'] += (float) $es->{$component.'_full_marks'};
                $componentTotals[$component]['pass'] += (float) $es->{$component.'_pass_marks'};

                if (! $absentInThisExam && $mark->{$component.'_marks'} !== null) {
                    $componentTotals[$component]['marks'] += (float) $mark->{$component.'_marks'};
                }

                if ($es->require_component_pass && (float) $es->{$component.'_pass_marks'} > 0) {
                    $componentRequired = true;
                    $rawMarks = (! $absentInThisExam && $mark->{$component.'_marks'} !== null)
                        ? (float) $mark->{$component.'_marks'}
                        : 0.0;

                    if ($rawMarks < (float) $es->{$component.'_pass_marks'}) {
                        $componentPassed = false;
                    }
                }
            }

            $examObtained = $absentInThisExam ? 0.00 : (float) $mark->total_marks;
            $examFull = (float) $es->total_full_marks;
            $scaledContribution = ($examObtained / $examFull) * $baseFull * ($weight / 100.0);
            $weightedTotal += $scaledContribution;

            $examBreakdown[] = [
                'exam_id' => $se->exam_id,
                'exam_name' => $se->exam->exam_name,
                'weight_percent' => $weight,
                'obtained' => round($examObtained, 2),
                'full' => round($examFull, 2),
                'weighted' => round($scaledContribution, 2),
                'absent' => $absentInThisExam,
            ];
        }

        $obtained = round($weightedTotal, 2);
        $passed = ! $primaryAbsent && $componentPassed && $obtained >= $basePass;

        return [
            'academic_subject_id' => $as->id,
            'subject_code' => $subject->subject_code,
            'subject_name' => $subject->subject_name,
            'subject_name_bn' => $subject->subject_name_bn,
            'paper_number' => $subject->paper_number,
            'paper_group_code' => $subject->paper_group_code,
            'is_fourth_subject' => $isFourth,
            'is_absent' => $primaryAbsent,
            'full_marks' => $baseFull,
            'pass_marks' => $basePass,
            'require_component_pass' => $componentRequired,
            'written_full' => round($componentTotals['written']['full'], 2),
            'written_pass' => round($componentTotals['written']['pass'], 2),
            'mcq_full' => round($componentTotals['mcq']['full'], 2),
            'mcq_pass' => round($componentTotals['mcq']['pass'], 2),
            'practical_full' => round($componentTotals['practical']['full'], 2),
            'practical_pass' => round($componentTotals['practical']['pass'], 2),
            'written_marks' => $componentTotals['written']['defined'] ? round($componentTotals['written']['marks'], 2) : null,
            'mcq_marks' => $componentTotals['mcq']['defined'] ? round($componentTotals['mcq']['marks'], 2) : null,
            'practical_marks' => $componentTotals['practical']['defined'] ? round($componentTotals['practical']['marks'], 2) : null,
            'obtained_marks' => $obtained,
            'component_passed' => $componentPassed,
            'is_passed' => $passed,
            'exam_breakdown' => $examBreakdown,
        ];
    }

    private function finalizeSeparatePapers(array $rawEvaluations): array
    {
        $rows = [];

        foreach ($rawEvaluations as $item) {
            $rawPercentage = $item['full_marks'] > 0 ? ($item['obtained_marks'] / $item['full_marks']) * 100 : 0.00;
            $pct = round($rawPercentage, 2);
            $grading = $item['is_passed']
                ? BangladeshGrading::fromPercentage($rawPercentage)
                : ['grade' => 'F', 'point' => 0.00];

            $rows[] = [
                'academic_subject_id' => $item['academic_subject_id'],
                'subject_code' => $item['subject_code'],
                'subject_name' => $item['subject_name'],
                'subject_name_bn' => $item['subject_name_bn'],
                'paper_group_code' => $item['paper_group_code'],
                'is_combined_paper' => false,
                'is_fourth_subject' => $item['is_fourth_subject'],
                'is_absent' => $item['is_absent'],
                'full_marks' => $item['full_marks'],
                'pass_marks' => $item['pass_marks'],
                'written_marks' => $item['written_marks'],
                'mcq_marks' => $item['mcq_marks'],
                'practical_marks' => $item['practical_marks'],
                'obtained_marks' => $item['obtained_marks'],
                'percentage' => $pct,
                'letter_grade' => $grading['grade'],
                'grade_point' => $grading['point'],
                'is_passed' => $item['is_passed'] && $grading['point'] > 0,
                'paper_breakdown' => $item['exam_breakdown'] ? ['exams' => $item['exam_breakdown']] : null,
            ];
        }

        return $rows;
    }

    private function combinePairedPapers(array $rawEvaluations, bool $isSingleExam): array
    {
        $grouped = [];

        foreach ($rawEvaluations as $item) {
            $key = filled($item['paper_group_code'])
                ? 'PAIR:'.$item['paper_group_code']
                : 'SINGLE:'.$item['academic_subject_id'];
            $grouped[$key][] = $item;
        }

        $rows = [];

        foreach ($grouped as $items) {
            if (count($items) === 1) {
                $rows = array_merge($rows, $this->finalizeSeparatePapers($items));

                continue;
            }

            usort($items, fn ($a, $b) => ($a['paper_number'] ?? 0) <=> ($b['paper_number'] ?? 0));

            $first = $items[0];
            // Absence is per paper: only a fully absent group is an absent combined subject,
            // and the marks actually scored in the other paper must be preserved.
            $allAbsent = collect($items)->every(fn ($item) => (bool) $item['is_absent']);
            $isFourth = collect($items)->contains('is_fourth_subject', true);
            $fullMarks = round(collect($items)->sum('full_marks'), 2);
            $passMarks = round(collect($items)->sum('pass_marks'), 2);
            $obtained = round(collect($items)->sum('obtained_marks'), 2);

            $writtenSum = collect($items)->contains(fn ($i) => $i['written_marks'] !== null)
                ? round(collect($items)->sum(fn ($i) => $i['written_marks'] ?? 0), 2)
                : null;
            $mcqSum = collect($items)->contains(fn ($i) => $i['mcq_marks'] !== null)
                ? round(collect($items)->sum(fn ($i) => $i['mcq_marks'] ?? 0), 2)
                : null;
            $practicalSum = collect($items)->contains(fn ($i) => $i['practical_marks'] !== null)
                ? round(collect($items)->sum(fn ($i) => $i['practical_marks'] ?? 0), 2)
                : null;

            $componentPassed = collect($items)->every(fn ($item) => $item['component_passed'] ?? true);
            $requireComponent = $isSingleExam && collect($items)->contains('require_component_pass', true);

            if (! $allAbsent && $requireComponent) {
                $writtenPassSum = collect($items)->sum('written_pass');
                $mcqPassSum = collect($items)->sum('mcq_pass');
                $practicalPassSum = collect($items)->sum('practical_pass');

                if ($writtenPassSum > 0 && ($writtenSum ?? 0) < $writtenPassSum) {
                    $componentPassed = false;
                }
                if ($mcqPassSum > 0 && ($mcqSum ?? 0) < $mcqPassSum) {
                    $componentPassed = false;
                }
                if ($practicalPassSum > 0 && ($practicalSum ?? 0) < $practicalPassSum) {
                    $componentPassed = false;
                }
            }

            $passed = ! $allAbsent && $componentPassed && $obtained >= $passMarks;
            $rawPercentage = $fullMarks > 0 ? ($obtained / $fullMarks) * 100 : 0.00;
            $pct = round($rawPercentage, 2);
            $grading = $passed
                ? BangladeshGrading::fromPercentage($rawPercentage)
                : ['grade' => 'F', 'point' => 0.00];

            $codes = collect($items)->pluck('subject_code')->implode(' + ');
            $baseNameEn = preg_replace('/\s*(1st|2nd)\s*Paper\s*/i', '', $first['subject_name']) ?: $first['paper_group_code'];
            $baseNameBn = $first['subject_name_bn']
                ? (preg_replace('/\s*(১ম|২য়)\s*পত্র\s*/u', '', $first['subject_name_bn']) ?: $first['subject_name_bn'])
                : null;

            $rows[] = [
                'academic_subject_id' => $first['academic_subject_id'],
                'subject_code' => $codes,
                'subject_name' => trim($baseNameEn).' (1st & 2nd Paper)',
                'subject_name_bn' => $baseNameBn ? trim($baseNameBn).' (১ম ও ২য় পত্র)' : null,
                'paper_group_code' => $first['paper_group_code'],
                'is_combined_paper' => true,
                'is_fourth_subject' => $isFourth,
                'is_absent' => $allAbsent,
                'full_marks' => $fullMarks,
                'pass_marks' => $passMarks,
                'written_marks' => $writtenSum,
                'mcq_marks' => $mcqSum,
                'practical_marks' => $practicalSum,
                'obtained_marks' => $obtained,
                'percentage' => $pct,
                'letter_grade' => $grading['grade'],
                'grade_point' => $grading['point'],
                'is_passed' => $passed && $grading['point'] > 0,
                'paper_breakdown' => [
                    'papers' => collect($items)->map(fn ($i) => [
                        'code' => $i['subject_code'],
                        'name' => $i['subject_name'],
                        'name_bn' => $i['subject_name_bn'],
                        'full' => $i['full_marks'],
                        'obtained' => $i['obtained_marks'],
                        'written' => $i['written_marks'],
                        'mcq' => $i['mcq_marks'],
                        'practical' => $i['practical_marks'],
                        'absent' => $i['is_absent'],
                    ])->values()->all(),
                ],
            ];
        }

        return $rows;
    }

    /**
     * Merit ranking scope (§49–50): same year + class + shift (+ group for 9–10) across all sections.
     * Priority: Passed first -> Higher GPA -> Higher Total Marks -> Same rank on tie. Never alters Class Roll.
     *
     * @param  Collection<int, StudentResult>  $results
     */
    private function assignMeritPositions(Collection $results, bool $hasGroup): void
    {
        $groupedByScope = $results->groupBy(function (StudentResult $result) use ($hasGroup): string {
            return $hasGroup
                ? $result->shift_id.':'.($result->academic_group?->value ?? 'none')
                : (string) $result->shift_id;
        });

        foreach ($groupedByScope as $scopeResults) {
            $passed = $scopeResults
                ->where('is_passed', true)
                ->sort(function (StudentResult $a, StudentResult $b): int {
                    $gpaCmp = (float) $b->gpa <=> (float) $a->gpa;
                    if ($gpaCmp !== 0) {
                        return $gpaCmp;
                    }

                    return (float) $b->total_marks <=> (float) $a->total_marks;
                })
                ->values();

            $position = 0;
            $previousKey = null;

            foreach ($passed as $index => $studentResult) {
                $tieKey = number_format((float) $studentResult->gpa, 2, '.', '')
                    .'|'.number_format((float) $studentResult->total_marks, 2, '.', '');

                if ($tieKey !== $previousKey) {
                    $position = $index + 1; // Standard competition ranking: 1, 2, 2, 4
                    $previousKey = $tieKey;
                }

                $studentResult->update(['merit_position' => $position]);
            }
        }
    }
}
