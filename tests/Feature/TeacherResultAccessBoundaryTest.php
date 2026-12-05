<?php

namespace Tests\Feature;

use App\Enums\AcademicGroup;
use App\Enums\ResultPublicationStatus;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\ResultPublication;
use App\Models\ResultScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\MarksheetPdfService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherResultAccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $publisher;

    private AcademicYear $year;

    private AcademicYear $previousYear;

    private SchoolClass $schoolClass;

    private Classroom $assignedClassroom;

    private Classroom $outsideClassroom;

    private Classroom $previousYearClassroom;

    private AcademicSubject $physics;

    private StudentResult $scienceResult;

    private StudentResult $humanitiesResult;

    private StudentResult $outsideResult;

    private StudentResult $previousYearResult;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'teacher-access-super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
        $this->seed(RolesAndSuperAdminSeeder::class);

        $this->teacher = $this->markContactsVerified(
            User::factory()->create(['name' => 'Scope Teacher']),
            '01722222222'
        );
        $this->teacher->assignRole('teacher');

        $this->publisher = $this->markContactsVerified(
            User::factory()->create(['name' => 'Result Publisher']),
            '01733333333'
        );
        $this->publisher->assignRole('super-admin');

        $this->year = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => true,
        ]);
        $this->previousYear = AcademicYear::create([
            'academic_year_name' => '2025-2026',
            'year' => 2025,
            'is_current' => false,
        ]);

        $this->schoolClass = SchoolClass::create([
            'school_class_name' => 'Class 9',
            'numeric_value' => 9,
            'has_group' => true,
        ]);

        $shift = Shift::create(['shift_name' => 'Morning']);
        $sectionA = Section::create(['section_name' => 'A']);
        $sectionB = Section::create(['section_name' => 'B']);

        $this->assignedClassroom = Classroom::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $this->schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $sectionA->id,
        ]);
        $this->outsideClassroom = Classroom::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $this->schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $sectionB->id,
        ]);
        $this->previousYearClassroom = Classroom::create([
            'academic_year_id' => $this->previousYear->id,
            'school_class_id' => $this->schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $sectionA->id,
        ]);

        $subject = Subject::create(['subject_name' => 'Physics', 'subject_code' => 'ACCESS-PHY']);
        $this->physics = AcademicSubject::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $this->schoolClass->id,
            'subject_id' => $subject->id,
            'academic_group' => AcademicGroup::Science,
        ]);

        TeachingAssignment::create([
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->assignedClassroom->id,
            'academic_subject_id' => $this->physics->id,
            'teacher_user_id' => $this->teacher->id,
            'assigned_by' => $this->publisher->id,
        ]);

        $scienceEnrollment = $this->createEnrollment('STU-A9001', 'Science Student', $this->assignedClassroom, AcademicGroup::Science);
        $humanitiesEnrollment = $this->createEnrollment('STU-A9002', 'Humanities Student', $this->assignedClassroom, AcademicGroup::Humanities);
        $outsideEnrollment = $this->createEnrollment('STU-A9003', 'Outside Student', $this->outsideClassroom, AcademicGroup::Science);
        $previousEnrollment = $this->createEnrollment('STU-A9004', 'Previous Year Student', $this->previousYearClassroom, AcademicGroup::Science, $this->previousYear);

        // The same student is now enrolled in the teacher's current-year scope. The old
        // student-level check would wrongly expose last year's result because of this row.
        Enrollment::create([
            'student_id' => $previousEnrollment->student_id,
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->assignedClassroom->id,
            'class_roll' => 4,
            'academic_group' => AcademicGroup::Science->value,
            'status' => Enrollment::STATUS_ACTIVE,
            'enrolled_at' => now(),
        ]);

        $this->scienceResult = $this->publishResult($scienceEnrollment, $this->year, 'Science Annual');
        $this->humanitiesResult = $this->publishResult($humanitiesEnrollment, $this->year, 'Humanities Annual');
        $this->outsideResult = $this->publishResult($outsideEnrollment, $this->year, 'Outside Annual');
        $this->previousYearResult = $this->publishResult($previousEnrollment, $this->previousYear, 'Previous Annual');
    }

    public function test_teacher_can_view_published_result_of_an_assigned_group(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('teacher.results.show', $this->scienceResult))
            ->assertOk()
            ->assertSee('Science Student');
    }

    public function test_teacher_cannot_view_published_results_outside_assignment_scope(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('teacher.results.show', $this->humanitiesResult))
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->get(route('teacher.results.show', $this->outsideResult))
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->get(route('teacher.results.show', $this->previousYearResult))
            ->assertForbidden();
    }

    public function test_teacher_can_print_marksheet_of_an_assigned_group(): void
    {
        $this->assertTrue(app(MarksheetPdfService::class)->canAccess($this->teacher, $this->scienceResult));

        $this->actingAs($this->teacher)
            ->get(route('marksheets.print', $this->scienceResult))
            ->assertOk();
    }

    public function test_teacher_cannot_print_or_download_marksheets_outside_assignment_scope(): void
    {
        foreach ([$this->humanitiesResult, $this->outsideResult, $this->previousYearResult] as $result) {
            $this->assertFalse(app(MarksheetPdfService::class)->canAccess($this->teacher, $result));

            $this->actingAs($this->teacher)
                ->get(route('marksheets.print', $result))
                ->assertForbidden();

            $this->actingAs($this->teacher)
                ->get(route('marksheets.pdf', $result))
                ->assertForbidden();
        }
    }

    private function createEnrollment(
        string $studentId,
        string $name,
        Classroom $classroom,
        AcademicGroup $group,
        ?AcademicYear $year = null
    ): Enrollment {
        $year ??= $this->year;
        $user = User::factory()->create(['name' => $name]);
        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => $studentId,
            'admission_year' => $year->year,
            'admission_school_class_id' => $classroom->school_class_id,
            'admission_serial' => (int) substr($studentId, -1),
            'student_name_bn' => $name,
            'student_name_en' => $name,
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'status' => 'studying',
        ]);

        return Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'class_roll' => (int) substr($studentId, -1),
            'academic_group' => $group->value,
            'status' => Enrollment::STATUS_ACTIVE,
            'enrolled_at' => now(),
        ]);
    }

    private function publishResult(Enrollment $enrollment, AcademicYear $year, string $name): StudentResult
    {
        $scheme = ResultScheme::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $this->schoolClass->id,
            'scheme_name' => $name,
            'created_by' => $this->publisher->id,
        ]);

        $publication = ResultPublication::create([
            'result_scheme_id' => $scheme->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $this->schoolClass->id,
            'status' => ResultPublicationStatus::Published,
            'calculated_by' => $this->publisher->id,
            'calculated_at' => now(),
            'approved_by' => $this->publisher->id,
            'approved_at' => now(),
            'published_by' => $this->publisher->id,
            'published_at' => now(),
        ]);

        return StudentResult::create([
            'result_publication_id' => $publication->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $this->schoolClass->id,
            'shift_id' => $enrollment->classroom->shift_id,
            'classroom_id' => $enrollment->classroom_id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $enrollment->student_id,
            'academic_group' => $enrollment->academic_group?->value,
            'class_roll_snapshot' => $enrollment->class_roll,
            'is_passed' => true,
        ]);
    }
}
