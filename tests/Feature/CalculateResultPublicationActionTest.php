<?php

namespace Tests\Feature;

use App\Actions\Results\CalculateResultPublicationAction;
use App\Actions\Results\CorrectPublishedMarkAction;
use App\Enums\ExamType;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Enums\ResultPublicationStatus;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\ResultScheme;
use App\Models\ResultSchemeExam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentFourthSubject;
use App\Models\StudentResult;
use App\Models\StudentResultSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CalculateResultPublicationActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_gpa_grade_pass_status_and_merit_for_a_single_student(): void
    {
        $fixture = $this->makeCalculationFixture();
        $publication = app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);

        $result = StudentResult::where('enrollment_id', $fixture['enrollments']->first()->id)->firstOrFail();

        $this->assertSame($publication->id, $result->result_publication_id);
        $this->assertTrue((bool) $result->is_passed);
        $this->assertSame(0, (int) $result->failed_compulsory_count);
        $this->assertSame(5.00, (float) $result->gpa);
        $this->assertSame(5.00, (float) $result->gpa_without_fourth);
        $this->assertSame('A+', $result->letter_grade);
        $this->assertSame(0.00, (float) $result->fourth_subject_bonus_gp);
        $this->assertSame(80.00, (float) $result->total_marks);
        $this->assertSame(1, (int) $result->merit_position);
        $this->assertSame(1, StudentResultSubject::where('student_result_id', $result->id)->count());
    }

    public function test_applies_fourth_subject_bonus_only_to_the_optional_subject(): void
    {
        $fixture = $this->makeCalculationFixture([80], 70);

        app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);

        $result = StudentResult::where('enrollment_id', $fixture['enrollments']->first()->id)->firstOrFail();

        $this->assertTrue((bool) $result->is_passed);
        $this->assertSame(5.00, (float) $result->gpa_without_fourth);
        $this->assertSame(2.00, (float) $result->fourth_subject_bonus_gp);
        $this->assertSame(5.00, (float) $result->gpa);
        $this->assertSame('A+', $result->letter_grade);

        $compulsory = StudentResultSubject::where('student_result_id', $result->id)
            ->where('academic_subject_id', $fixture['mainAcademicSubject']->id)->firstOrFail();
        $optional = StudentResultSubject::where('student_result_id', $result->id)
            ->where('academic_subject_id', $fixture['fourthAcademicSubject']->id)->firstOrFail();

        $this->assertFalse((bool) $compulsory->is_fourth_subject);
        $this->assertTrue((bool) $compulsory->is_passed);
        $this->assertSame(5.00, (float) $compulsory->grade_point);
        $this->assertTrue((bool) $optional->is_fourth_subject);
        $this->assertTrue((bool) $optional->is_passed);
        $this->assertSame(4.00, (float) $optional->grade_point);
    }

    public function test_failed_fourth_subject_does_not_fail_the_student_and_gives_no_bonus(): void
    {
        $fixture = $this->makeCalculationFixture([80], 30);

        app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);

        $result = StudentResult::where('enrollment_id', $fixture['enrollments']->first()->id)->firstOrFail();

        $this->assertTrue((bool) $result->is_passed);
        $this->assertSame(0.00, (float) $result->fourth_subject_bonus_gp);
        $this->assertSame(5.00, (float) $result->gpa);

        $optional = StudentResultSubject::where('student_result_id', $result->id)
            ->where('academic_subject_id', $fixture['fourthAcademicSubject']->id)->firstOrFail();

        $this->assertTrue((bool) $optional->is_fourth_subject);
        $this->assertFalse((bool) $optional->is_passed);
    }

    public function test_fourth_subject_bonus_is_added_to_the_average_gpa_not_divided_by_subject_count(): void
    {
        // Three compulsory subjects at GP 3.00 (50 marks) plus a fourth subject at
        // GP 4.00 (bonus 2.00): expected 5.00, not (9 + 2) / 3 = 3.67.
        $fixture = $this->makeCalculationFixture([50], 70, 3);

        app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);

        $result = StudentResult::where('enrollment_id', $fixture['enrollments']->first()->id)->firstOrFail();

        $this->assertSame(3.00, (float) $result->gpa_without_fourth);
        $this->assertSame(2.00, (float) $result->fourth_subject_bonus_gp);
        $this->assertSame(5.00, (float) $result->gpa);
        $this->assertSame('A+', $result->letter_grade);
    }

    public function test_merit_positions_follow_gpa_then_total_marks(): void
    {
        $fixture = $this->makeCalculationFixture([80, 60]);

        app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);

        $top = StudentResult::where('enrollment_id', $fixture['enrollments'][0]->id)->firstOrFail();
        $second = StudentResult::where('enrollment_id', $fixture['enrollments'][1]->id)->firstOrFail();

        $this->assertSame(1, (int) $top->merit_position);
        $this->assertSame(5.00, (float) $top->gpa);
        $this->assertSame('A+', $top->letter_grade);

        $this->assertSame(2, (int) $second->merit_position);
        $this->assertSame(3.50, (float) $second->gpa);
        $this->assertSame('A-', $second->letter_grade);
        $this->assertSame(60.00, (float) $second->total_marks);
    }

    public function test_published_mark_correction_creates_revision_and_requires_reapproval(): void
    {
        $fixture = $this->makeCalculationFixture();
        $publication = app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);
        $originalResult = StudentResult::where('enrollment_id', $fixture['enrollments']->first()->id)->firstOrFail();

        $publication->update([
            'status' => ResultPublicationStatus::Published,
            'approved_by' => $fixture['actor']->id,
            'approved_at' => now(),
            'published_by' => $fixture['actor']->id,
            'published_at' => now(),
        ]);

        // Simulate a later change to the student's live enrollment identity. The correction
        // must recalculate marks without rewriting the original published class/shift/roll.
        $newShift = Shift::create(['shift_name' => 'Evening']);
        $newSection = Section::create(['section_name' => 'B']);
        $newClassroom = Classroom::create([
            'academic_year_id' => $fixture['scheme']->academic_year_id,
            'school_class_id' => $fixture['scheme']->school_class_id,
            'shift_id' => $newShift->id,
            'section_id' => $newSection->id,
        ]);

        $fixture['enrollments']->first()->update([
            'classroom_id' => $newClassroom->id,
            'class_roll' => 99,
        ]);
        MarkSheet::query()->update(['classroom_id' => $newClassroom->id]);
        Mark::query()->update(['classroom_id' => $newClassroom->id]);

        // This ability is deliberately hard-bound to the Super Admin role in
        // AppServiceProvider; a standalone permission grant must not bypass it.
        $superAdminRole = Role::findOrCreate('super-admin', 'web');
        $fixture['actor']->assignRole($superAdminRole);

        $mark = Mark::query()->firstOrFail();
        $corrected = app(CorrectPublishedMarkAction::class)->execute(
            publication: $publication->fresh(),
            mark: $mark,
            payload: [
                'entry_state' => MarkEntryState::Scored->value,
                'written_marks' => 81,
                'reason' => 'Verified script recheck',
            ],
            actor: $fixture['actor'],
        );

        $this->assertSame(ResultPublicationStatus::Calculated, $corrected['publication']->fresh()->status);
        $this->assertNull($corrected['publication']->fresh()->approved_by);
        $this->assertNull($corrected['publication']->fresh()->published_by);

        $revision = $corrected['publication']->revisions()->firstOrFail();
        $this->assertSame('published', $revision->previous_status);
        $this->assertSame(1, $revision->revision_number);
        $this->assertSame(
            (float) $originalResult->total_marks,
            (float) $revision->snapshot['students'][0]['result']['total_marks']
        );

        $updatedResult = StudentResult::query()
            ->where('result_publication_id', $corrected['publication']->id)
            ->where('student_id', $mark->student_id)
            ->firstOrFail();

        $this->assertSame(81.00, (float) $updatedResult->total_marks);
        $this->assertSame($originalResult->classroom_id, $updatedResult->classroom_id);
        $this->assertSame($originalResult->shift_id, $updatedResult->shift_id);
        $this->assertSame($originalResult->class_roll_snapshot, $updatedResult->class_roll_snapshot);
        $this->assertNotSame($newClassroom->id, $updatedResult->classroom_id);
    }

    public function test_repeated_corrections_create_sequential_revision_numbers(): void
    {
        $fixture = $this->makeCalculationFixture();
        $publication = app(CalculateResultPublicationAction::class)->execute($fixture['scheme'], $fixture['actor']);
        $publication->update([
            'status' => ResultPublicationStatus::Published,
            'approved_by' => $fixture['actor']->id,
            'approved_at' => now(),
            'published_by' => $fixture['actor']->id,
            'published_at' => now(),
        ]);

        $fixture['actor']->assignRole(Role::findOrCreate('super-admin', 'web'));
        $mark = Mark::query()->firstOrFail();

        foreach ([81, 82] as $index => $writtenMark) {
            app(CorrectPublishedMarkAction::class)->execute(
                publication: $publication->fresh(),
                mark: $mark,
                payload: [
                    'entry_state' => MarkEntryState::Scored->value,
                    'written_marks' => $writtenMark,
                    'reason' => 'Revision sequence check '.($index + 1),
                ],
                actor: $fixture['actor'],
            );
        }

        $this->assertSame(
            [2, 1],
            $publication->fresh()->revisions()->pluck('revision_number')->all()
        );
        $this->assertSame(1, StudentResult::query()->count());
    }

    /**
     * @param  list<int>  $mainMarks
     * @return array{
     *     scheme: ResultScheme,
     *     actor: User,
     *     enrollments: Collection<int, Enrollment>,
     *     mainAcademicSubject: AcademicSubject,
     *     fourthAcademicSubject: ?AcademicSubject
     * }
     */
    private function makeCalculationFixture(array $mainMarks = [80], ?int $fourthMark = null, int $compulsorySubjectCount = 1): array
    {
        $actor = User::factory()->create(['name' => 'Result Calculator']);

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

        $scheme = ResultScheme::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'scheme_name' => 'Annual Calculation 2026-27',
        ]);

        $exam = Exam::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'exam_type' => ExamType::Annual,
            'exam_name' => 'Annual Examination 2026',
        ]);

        ResultSchemeExam::create([
            'result_scheme_id' => $scheme->id,
            'exam_id' => $exam->id,
            'weight_percent' => 100,
            'is_primary' => true,
        ]);

        $compulsoryAcademicSubjects = [];
        for ($i = 1; $i <= $compulsorySubjectCount; $i++) {
            $mainSubject = Subject::create([
                'subject_name' => 'Compulsory '.$i,
                'subject_code' => 'CALC-COMP-'.$i,
            ]);
            $compulsoryAcademicSubjects[] = AcademicSubject::create([
                'academic_year_id' => $year->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $mainSubject->id,
                'is_compulsory' => true,
                'sort_order' => $i,
            ]);
        }
        $mainAcademicSubject = $compulsoryAcademicSubjects[0];

        $fourthAcademicSubject = null;
        if ($fourthMark !== null) {
            $fourthSubject = Subject::create([
                'subject_name' => 'Information Technology',
                'subject_code' => 'CALC-ICT',
            ]);
            $fourthAcademicSubject = AcademicSubject::create([
                'academic_year_id' => $year->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $fourthSubject->id,
                'is_compulsory' => false,
                'is_fourth_subject_eligible' => true,
                'sort_order' => 1,
            ]);
        }

        $subjects = $compulsoryAcademicSubjects;
        if ($fourthAcademicSubject !== null) {
            $subjects[] = $fourthAcademicSubject;
        }

        $examSubjects = [];
        foreach ($subjects as $academicSubject) {
            $examSubjects[] = ExamSubject::create([
                'exam_id' => $exam->id,
                'academic_subject_id' => $academicSubject->id,
                'written_full_marks' => 100,
                'written_pass_marks' => 33,
                'total_pass_marks' => 33,
                'require_component_pass' => false,
            ]);
        }

        foreach ($examSubjects as $examSubject) {
            MarkSheet::create([
                'exam_id' => $exam->id,
                'classroom_id' => $classroom->id,
                'exam_subject_id' => $examSubject->id,
                'status' => MarkWorkflowStatus::Approved,
            ]);
        }

        $enrollments = collect();
        foreach ($mainMarks as $index => $mainMark) {
            $studentUser = User::factory()->create(['name' => 'Calculation Student '.($index + 1)]);
            $student = Student::create([
                'user_id' => $studentUser->id,
                'student_id' => 'STU-200'.($index + 1),
                'admission_year' => $year->year,
                'admission_school_class_id' => $schoolClass->id,
                'admission_serial' => $index + 1,
                'student_name_bn' => 'গণনা শিক্ষার্থী '.($index + 1),
                'student_name_en' => 'Calculation Student '.($index + 1),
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
                'class_roll' => $index + 1,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => now(),
            ]);
            $enrollments->push($enrollment);

            foreach ($examSubjects as $examSubjectIndex => $examSubject) {
                $obtained = $examSubjectIndex < $compulsorySubjectCount ? $mainMark : $fourthMark;

                Mark::create([
                    'mark_sheet_id' => MarkSheet::where('exam_subject_id', $examSubject->id)->firstOrFail()->id,
                    'exam_id' => $exam->id,
                    'exam_subject_id' => $examSubject->id,
                    'classroom_id' => $classroom->id,
                    'enrollment_id' => $enrollment->id,
                    'student_id' => $student->id,
                    'entry_state' => MarkEntryState::Scored,
                    'written_marks' => $obtained,
                    'total_marks' => $obtained,
                ]);
            }

            if ($fourthAcademicSubject !== null && $index === 0) {
                StudentFourthSubject::create([
                    'enrollment_id' => $enrollment->id,
                    'academic_subject_id' => $fourthAcademicSubject->id,
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ]);
            }
        }

        return [
            'scheme' => $scheme,
            'actor' => $actor,
            'enrollments' => $enrollments,
            'mainAcademicSubject' => $mainAcademicSubject,
            'fourthAcademicSubject' => $fourthAcademicSubject,
        ];
    }
}
