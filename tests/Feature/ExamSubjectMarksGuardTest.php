<?php

namespace Tests\Feature;

use App\Actions\Exams\CopyExamSubjectsAction;
use App\Actions\Exams\SyncExamSubjectsAction;
use App\Enums\ExamType;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExamSubjectMarksGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_full_marks_after_marks_entered_is_rejected(): void
    {
        $fixture = $this->makeFixture(withMark: true);

        try {
            app(SyncExamSubjectsAction::class)->execute(
                $fixture['exam'],
                $this->syncPayload($fixture['academicSubject'], writtenFull: 50, writtenPass: 17, totalPass: 17),
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('subjects.'.$fixture['academicSubject']->id, $exception->errors());
        }

        $this->assertSame(100.00, (float) $fixture['examSubject']->fresh()->written_full_marks);
    }

    public function test_unchanged_configuration_with_marks_is_allowed(): void
    {
        $fixture = $this->makeFixture(withMark: true);

        $result = app(SyncExamSubjectsAction::class)->execute(
            $fixture['exam'],
            $this->syncPayload($fixture['academicSubject']),
        );

        $this->assertSame(1, $result['saved']);
        $this->assertSame(100.00, (float) $fixture['examSubject']->fresh()->written_full_marks);
    }

    public function test_changing_configuration_without_any_mark_is_allowed(): void
    {
        $fixture = $this->makeFixture(withMark: false);

        $result = app(SyncExamSubjectsAction::class)->execute(
            $fixture['exam'],
            $this->syncPayload($fixture['academicSubject'], writtenFull: 50, writtenPass: 17, totalPass: 17),
        );

        $this->assertSame(1, $result['saved']);
        $this->assertSame(50.00, (float) $fixture['examSubject']->fresh()->written_full_marks);
    }

    public function test_copy_cannot_overwrite_subject_with_marks(): void
    {
        $fixture = $this->makeFixture(withMark: true);
        $sourceExam = $this->makeSourceExam($fixture);

        try {
            app(CopyExamSubjectsAction::class)->execute($fixture['exam'], $sourceExam);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('source_exam_id', $exception->errors());
        }

        $this->assertSame(100.00, (float) $fixture['examSubject']->fresh()->written_full_marks);
    }

    public function test_copy_overwrites_subject_without_marks(): void
    {
        $fixture = $this->makeFixture(withMark: false);
        $sourceExam = $this->makeSourceExam($fixture);

        $copied = app(CopyExamSubjectsAction::class)->execute($fixture['exam'], $sourceExam);

        $this->assertSame(1, $copied);
        $this->assertSame(50.00, (float) $fixture['examSubject']->fresh()->written_full_marks);
    }

    /**
     * @return array<string, mixed>
     */
    private function syncPayload(AcademicSubject $academicSubject, float $writtenFull = 100, float $writtenPass = 33, float $totalPass = 33): array
    {
        return [
            $academicSubject->id => [
                'enabled' => true,
                'written_full_marks' => $writtenFull,
                'written_pass_marks' => $writtenPass,
                'mcq_full_marks' => 0,
                'mcq_pass_marks' => 0,
                'practical_full_marks' => 0,
                'practical_pass_marks' => 0,
                'total_pass_marks' => $totalPass,
                'require_component_pass' => false,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $fixture
     */
    private function makeSourceExam(array $fixture): Exam
    {
        $sourceExam = Exam::create([
            'academic_year_id' => $fixture['exam']->academic_year_id,
            'school_class_id' => $fixture['exam']->school_class_id,
            'exam_type' => ExamType::HalfYearly,
            'exam_name' => 'Half Yearly Examination 2026',
        ]);

        ExamSubject::create([
            'exam_id' => $sourceExam->id,
            'academic_subject_id' => $fixture['academicSubject']->id,
            'written_full_marks' => 50,
            'written_pass_marks' => 17,
            'total_pass_marks' => 17,
            'require_component_pass' => false,
        ]);

        return $sourceExam;
    }

    /**
     * @return array{exam: Exam, examSubject: ExamSubject, academicSubject: AcademicSubject}
     */
    private function makeFixture(bool $withMark): array
    {
        $year = AcademicYear::create(['academic_year_name' => '2026-2027', 'year' => 2026, 'is_current' => true]);
        $schoolClass = SchoolClass::create(['school_class_name' => 'Class 10', 'numeric_value' => 10]);
        $shift = Shift::create(['shift_name' => 'Morning']);
        $section = Section::create(['section_name' => 'A']);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
        ]);

        $subject = Subject::create(['subject_name' => 'Bangla', 'subject_code' => 'GUARD-BAN']);
        $academicSubject = AcademicSubject::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'is_compulsory' => true,
            'sort_order' => 1,
        ]);

        $exam = Exam::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'exam_type' => ExamType::Annual,
            'exam_name' => 'Annual Examination 2026',
        ]);

        $examSubject = ExamSubject::create([
            'exam_id' => $exam->id,
            'academic_subject_id' => $academicSubject->id,
            'written_full_marks' => 100,
            'written_pass_marks' => 33,
            'total_pass_marks' => 33,
            'require_component_pass' => false,
        ]);

        if ($withMark) {
            $markSheet = MarkSheet::create([
                'exam_id' => $exam->id,
                'classroom_id' => $classroom->id,
                'exam_subject_id' => $examSubject->id,
                'status' => MarkWorkflowStatus::Draft,
            ]);

            $studentUser = User::factory()->create(['name' => 'Guard Student']);
            $student = Student::create([
                'user_id' => $studentUser->id,
                'student_id' => 'STU-GUARD-2',
                'admission_year' => $year->year,
                'admission_school_class_id' => $schoolClass->id,
                'admission_serial' => 1,
                'student_name_bn' => 'গার্ড শিক্ষার্থী',
                'student_name_en' => 'Guard Student',
                'gender' => 'female',
                'date_of_birth' => '2011-01-01',
                'religion' => 'Islam',
                'present_address' => 'Mymensingh',
                'status' => 'studying',
            ]);

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'classroom_id' => $classroom->id,
                'class_roll' => 1,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => now(),
            ]);

            Mark::create([
                'mark_sheet_id' => $markSheet->id,
                'exam_id' => $exam->id,
                'exam_subject_id' => $examSubject->id,
                'classroom_id' => $classroom->id,
                'enrollment_id' => $enrollment->id,
                'student_id' => $student->id,
                'entry_state' => MarkEntryState::Scored,
                'written_marks' => 80,
                'total_marks' => 80,
            ]);
        }

        return [
            'exam' => $exam,
            'examSubject' => $examSubject,
            'academicSubject' => $academicSubject,
        ];
    }
}
