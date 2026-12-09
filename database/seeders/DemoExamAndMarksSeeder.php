<?php

namespace Database\Seeders;

use App\Enums\ExamType;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\MarkEligibilityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoExamAndMarksSeeder extends Seeder
{
    /** Subject codes with Written (50) + MCQ (25) + Practical (25) = 100 in Classes 9-10. */
    private const PRACTICAL_SUBJECT_CODES = ['136', '137', '138', '126', '134', '151'];

    /** Subject codes with Written (100) only (no MCQ/Practical). */
    private const WRITTEN_ONLY_CODES = ['102', '107', '108'];

    /**
     * Seed Half-yearly (Approved mark sheets ready for result calculation) and Annual
     * (mixed Draft/Submitted/Verified/Approved mark sheets for mark workflow testing)
     * exams, exam subjects, mark sheets, and student marks for local development.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $academicYear = AcademicYear::query()->current()->first();

        if (! $academicYear) {
            return;
        }

        $superAdmin = User::role('super-admin')->first();
        $admin = User::where('email', 'office-admin@example.com')->first() ?? $superAdmin;
        $teacher = User::where('email', StaffAccountSeeder::DEMO_TEACHER['email'])->first()
            ?? User::role('teacher')->first()
            ?? $superAdmin;

        $eligibility = app(MarkEligibilityService::class);
        $year = (int) $academicYear->year;
        $yearBn = strtr((string) $year, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        $now = now('Asia/Dhaka');

        $schoolClasses = SchoolClass::query()
            ->whereBetween('numeric_value', [6, 10])
            ->ordered()
            ->get();

        foreach ($schoolClasses as $schoolClass) {
            $classrooms = Classroom::query()
                ->where('academic_year_id', $academicYear->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($classrooms->isEmpty()) {
                continue;
            }

            // Include compulsory subjects, 4th-subject-eligible options (Classes 9-10),
            // and Islam Education (111) since demo students have religion = Islam.
            $academicSubjects = AcademicSubject::query()
                ->with('subject')
                ->where('academic_year_id', $academicYear->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where('is_compulsory', true)
                        ->orWhere('is_fourth_subject_eligible', true)
                        ->orWhereHas('subject', fn ($sub) => $sub->where('subject_code', '111'));
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($academicSubjects->isEmpty()) {
                continue;
            }

            // 1. Half-yearly Examination (all mark sheets Approved -> ready for result calculation)
            $halfYearly = Exam::firstOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'school_class_id' => $schoolClass->id,
                    'exam_name' => "Half-yearly Examination {$year}",
                ],
                [
                    'exam_type' => ExamType::HalfYearly,
                    'exam_name_bn' => "অর্ধবার্ষিক পরীক্ষা {$yearBn}",
                    'start_date' => "{$year}-06-05",
                    'end_date' => "{$year}-06-22",
                    'is_active' => true,
                    'is_mark_entry_open' => false,
                    'created_by' => $superAdmin?->id,
                ]
            );

            foreach ($academicSubjects as $academicSubject) {
                $examSubject = $this->seedExamSubject($halfYearly, $academicSubject, (int) $schoolClass->numeric_value);

                foreach ($classrooms as $classroom) {
                    $eligibleEnrollments = $eligibility->eligibleEnrollments($halfYearly, $classroom, $examSubject);

                    if ($eligibleEnrollments->isEmpty()) {
                        continue;
                    }

                    $sheet = MarkSheet::firstOrCreate(
                        [
                            'exam_id' => $halfYearly->id,
                            'classroom_id' => $classroom->id,
                            'exam_subject_id' => $examSubject->id,
                        ],
                        [
                            'status' => MarkWorkflowStatus::Approved,
                            'submitted_by' => $classroom->class_teacher_id ?? $teacher?->id,
                            'submitted_at' => $now->copy()->subDays(12),
                            'verified_by' => $admin?->id,
                            'verified_at' => $now->copy()->subDays(11),
                            'approved_by' => $superAdmin?->id,
                            'approved_at' => $now->copy()->subDays(10),
                            'review_note' => 'Verified and approved for Half-yearly result publication.',
                        ]
                    );

                    foreach ($eligibleEnrollments as $enrollment) {
                        $this->seedStudentMark(
                            $sheet,
                            $halfYearly,
                            $examSubject,
                            $classroom,
                            $enrollment->id,
                            $enrollment->student_id,
                            $classroom->class_teacher_id ?? $teacher?->id,
                            $now->copy()->subDays(13),
                            seedOffset: 0
                        );
                    }
                }
            }

            // 2. Annual Examination for Classes 9 & 10 with mixed MarkSheet workflow states
            // so Mark Entry (Draft) and Mark Verification (Submitted / Verified / Approved) can be tested live.
            if ($schoolClass->numeric_value >= 9) {
                $annual = Exam::firstOrCreate(
                    [
                        'academic_year_id' => $academicYear->id,
                        'school_class_id' => $schoolClass->id,
                        'exam_name' => "Annual Examination {$year}",
                    ],
                    [
                        'exam_type' => ExamType::Annual,
                        'exam_name_bn' => "বার্ষিক পরীক্ষা {$yearBn}",
                        'start_date' => "{$year}-11-15",
                        'end_date' => "{$year}-11-30",
                        'is_active' => true,
                        'is_mark_entry_open' => true,
                        'created_by' => $superAdmin?->id,
                    ]
                );

                $workflowCycle = [
                    MarkWorkflowStatus::Draft,
                    MarkWorkflowStatus::Submitted,
                    MarkWorkflowStatus::Verified,
                    MarkWorkflowStatus::Approved,
                ];

                $sheetIndex = 0;

                foreach ($academicSubjects->take(5) as $academicSubject) {
                    $examSubject = $this->seedExamSubject($annual, $academicSubject, (int) $schoolClass->numeric_value);

                    foreach ($classrooms->take(2) as $classroom) {
                        $eligibleEnrollments = $eligibility->eligibleEnrollments($annual, $classroom, $examSubject);

                        if ($eligibleEnrollments->isEmpty()) {
                            continue;
                        }

                        $status = $workflowCycle[$sheetIndex % count($workflowCycle)];
                        $sheetIndex++;

                        $isSubmitted = in_array($status, [MarkWorkflowStatus::Submitted, MarkWorkflowStatus::Verified, MarkWorkflowStatus::Approved], true);
                        $isVerified = in_array($status, [MarkWorkflowStatus::Verified, MarkWorkflowStatus::Approved], true);
                        $isApproved = $status === MarkWorkflowStatus::Approved;

                        $sheet = MarkSheet::firstOrCreate(
                            [
                                'exam_id' => $annual->id,
                                'classroom_id' => $classroom->id,
                                'exam_subject_id' => $examSubject->id,
                            ],
                            [
                                'status' => $status,
                                'submitted_by' => $isSubmitted ? ($classroom->class_teacher_id ?? $teacher?->id) : null,
                                'submitted_at' => $isSubmitted ? $now->copy()->subDays(3) : null,
                                'verified_by' => $isVerified ? $admin?->id : null,
                                'verified_at' => $isVerified ? $now->copy()->subDays(2) : null,
                                'approved_by' => $isApproved ? $superAdmin?->id : null,
                                'approved_at' => $isApproved ? $now->copy()->subDay() : null,
                                'review_note' => $isVerified ? 'Checked against answer scripts.' : null,
                            ]
                        );

                        foreach ($eligibleEnrollments as $enrollment) {
                            $this->seedStudentMark(
                                $sheet,
                                $annual,
                                $examSubject,
                                $classroom,
                                $enrollment->id,
                                $enrollment->student_id,
                                $classroom->class_teacher_id ?? $teacher?->id,
                                $now->copy()->subDays(4),
                                seedOffset: 7
                            );
                        }
                    }
                }
            }
        }
    }

    private function seedExamSubject(Exam $exam, AcademicSubject $academicSubject, int $classNumeric): ExamSubject
    {
        $code = (string) ($academicSubject->subject?->subject_code ?? '');

        if ($code === '154') {
            // ICT: 50 marks (Written 25 + MCQ 25)
            $config = [
                'written_full_marks' => 25,
                'written_pass_marks' => 8,
                'mcq_full_marks' => 25,
                'mcq_pass_marks' => 8,
                'practical_full_marks' => 0,
                'practical_pass_marks' => 0,
                'total_full_marks' => 50,
                'total_pass_marks' => 17,
                'require_component_pass' => true,
            ];
        } elseif ($classNumeric >= 9 && in_array($code, self::PRACTICAL_SUBJECT_CODES, true)) {
            // Science / Practical subject: Written 50 + MCQ 25 + Practical 25 = 100
            $config = [
                'written_full_marks' => 50,
                'written_pass_marks' => 17,
                'mcq_full_marks' => 25,
                'mcq_pass_marks' => 8,
                'practical_full_marks' => 25,
                'practical_pass_marks' => 8,
                'total_full_marks' => 100,
                'total_pass_marks' => 33,
                'require_component_pass' => true,
            ];
        } elseif (in_array($code, self::WRITTEN_ONLY_CODES, true)) {
            // English 1st/2nd Paper, Bangla 2nd Paper: Written 100
            $config = [
                'written_full_marks' => 100,
                'written_pass_marks' => 33,
                'mcq_full_marks' => 0,
                'mcq_pass_marks' => 0,
                'practical_full_marks' => 0,
                'practical_pass_marks' => 0,
                'total_full_marks' => 100,
                'total_pass_marks' => 33,
                'require_component_pass' => false,
            ];
        } else {
            // Standard Written 70 + MCQ 30 = 100
            $config = [
                'written_full_marks' => 70,
                'written_pass_marks' => 23,
                'mcq_full_marks' => 30,
                'mcq_pass_marks' => 10,
                'practical_full_marks' => 0,
                'practical_pass_marks' => 0,
                'total_full_marks' => 100,
                'total_pass_marks' => 33,
                'require_component_pass' => true,
            ];
        }

        return ExamSubject::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'academic_subject_id' => $academicSubject->id,
            ],
            $config
        );
    }

    private function seedStudentMark(
        MarkSheet $sheet,
        Exam $exam,
        ExamSubject $examSubject,
        Classroom $classroom,
        int $enrollmentId,
        int $studentId,
        ?int $enteredBy,
        Carbon $enteredAt,
        int $seedOffset = 0,
    ): void {
        // Deterministic realistic score band per student + subject so results span A+ to F & Absent.
        $hash = ($studentId * 31 + $examSubject->id * 17 + $seedOffset * 13) % 100;

        // Roughly 2% absent entries on non-first students so absent handling is visible in marksheets.
        if ($studentId % 23 === 0 && $hash < 8) {
            Mark::firstOrCreate(
                [
                    'exam_id' => $exam->id,
                    'exam_subject_id' => $examSubject->id,
                    'student_id' => $studentId,
                ],
                [
                    'mark_sheet_id' => $sheet->id,
                    'classroom_id' => $classroom->id,
                    'enrollment_id' => $enrollmentId,
                    'entry_state' => MarkEntryState::Absent,
                    'written_marks' => null,
                    'mcq_marks' => null,
                    'practical_marks' => null,
                    'total_marks' => null,
                    'entered_by' => $enteredBy,
                    'entered_at' => $enteredAt,
                ]
            );

            return;
        }

        // Map student profile into realistic percentage bands (A+, A, A-, B, C, and occasional fail).
        $studentBand = $studentId % 10;
        $basePercent = match ($studentBand) {
            1, 2 => 84, // A+
            3, 4 => 74, // A
            5, 6 => 64, // A-
            7, 8 => 54, // B
            9 => 44,    // C
            default => ($hash < 25 ? 26 : 58), // Occasional fail in 1-2 subjects
        };

        $percent = max(20, min(96, $basePercent + (($hash % 13) - 6)));
        $ratio = $percent / 100;

        $written = $examSubject->hasWritten()
            ? round((float) $examSubject->written_full_marks * $ratio)
            : null;
        $mcq = $examSubject->hasMcq()
            ? round((float) $examSubject->mcq_full_marks * $ratio)
            : null;
        $practical = $examSubject->hasPractical()
            ? round((float) $examSubject->practical_full_marks * min(0.96, $ratio + 0.08))
            : null;

        $total = round(($written ?? 0) + ($mcq ?? 0) + ($practical ?? 0), 2);

        Mark::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'exam_subject_id' => $examSubject->id,
                'student_id' => $studentId,
            ],
            [
                'mark_sheet_id' => $sheet->id,
                'classroom_id' => $classroom->id,
                'enrollment_id' => $enrollmentId,
                'entry_state' => MarkEntryState::Scored,
                'written_marks' => $written,
                'mcq_marks' => $mcq,
                'practical_marks' => $practical,
                'total_marks' => $total,
                'entered_by' => $enteredBy,
                'entered_at' => $enteredAt,
            ]
        );
    }
}
