<?php

namespace Tests\Feature;

use App\Enums\AcademicGroup;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Database\Seeders\TeachingAssignmentPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Step20TeacherScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $manager;

    private AcademicYear $year;

    private Classroom $classSix;

    private Classroom $classNine;

    private Classroom $classOutside;

    private AcademicSubject $subjectSix;

    private AcademicSubject $subjectPhysics;

    private Student $classSixStudent;

    private Student $scienceStudent;

    private Student $humanitiesStudent;

    private Student $outsideStudent;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'step20-super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);

        $this->seed(RolesAndSuperAdminSeeder::class);
        $this->seed(TeachingAssignmentPermissionSeeder::class);

        Role::findByName('admin')->givePermissionTo(['teaching-assignments.manage', 'subjects.manage']);

        $this->manager = $this->markContactsVerified(
            User::factory()->create(['name' => 'Step Twenty Manager']),
            '01711111111'
        );
        $this->manager->assignRole('admin');

        $this->teacher = $this->markContactsVerified(
            User::factory()->create(['name' => 'Step Twenty Teacher']),
            '01722222222'
        );
        $this->teacher->assignRole('teacher');

        $this->year = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => true,
        ]);

        $classSixModel = SchoolClass::create(['school_class_name' => 'Class 6', 'numeric_value' => 6]);
        $classNineModel = SchoolClass::create(['school_class_name' => 'Class 9', 'numeric_value' => 9, 'has_group' => true]);

        $morning = Shift::create(['shift_name' => 'Morning']);
        $sectionA = Section::create(['section_name' => 'A']);
        $sectionB = Section::create(['section_name' => 'B']);
        $sectionC = Section::create(['section_name' => 'C']);

        $this->classSix = Classroom::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $classSixModel->id,
            'shift_id' => $morning->id,
            'section_id' => $sectionA->id,
        ]);

        $this->classNine = Classroom::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $classNineModel->id,
            'shift_id' => $morning->id,
            'section_id' => $sectionB->id,
        ]);

        $this->classOutside = Classroom::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $classNineModel->id,
            'shift_id' => $morning->id,
            'section_id' => $sectionC->id,
        ]);

        $bangla = Subject::create(['subject_name' => 'Bangla', 'subject_code' => 'BAN']);
        $physics = Subject::create(['subject_name' => 'Physics', 'subject_code' => 'PHY']);

        $this->subjectSix = AcademicSubject::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $classSixModel->id,
            'subject_id' => $bangla->id,
        ]);

        $this->subjectPhysics = AcademicSubject::create([
            'academic_year_id' => $this->year->id,
            'school_class_id' => $classNineModel->id,
            'subject_id' => $physics->id,
            'academic_group' => AcademicGroup::Science,
        ]);

        $this->classSixStudent = $this->createStudent('STU-6001', 'Class Six Visible Student', $classSixModel->id, 1);
        $this->createEnrollment($this->classSixStudent, $this->classSix, 1);

        $this->scienceStudent = $this->createStudent('STU-9001', 'Science Visible Student', $classNineModel->id, 2);
        $this->createEnrollment($this->scienceStudent, $this->classNine, 1, AcademicGroup::Science);

        $this->humanitiesStudent = $this->createStudent('STU-9002', 'Humanities Hidden Student', $classNineModel->id, 3);
        $this->createEnrollment($this->humanitiesStudent, $this->classNine, 2, AcademicGroup::Humanities);

        $this->outsideStudent = $this->createStudent('STU-9003', 'Outside Hidden Student', $classNineModel->id, 4);
        $this->createEnrollment($this->outsideStudent, $this->classOutside, 1, AcademicGroup::Science);
    }

    public function test_step20_permissions_are_created_and_teacher_role_gets_portal_access(): void
    {
        foreach (['teaching-assignments.manage', 'teacher.view-assigned'] as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name, 'guard_name' => 'web']);
            $this->assertTrue(Permission::findByName($name)->exists);
        }

        $this->assertTrue($this->teacher->fresh()->hasPermissionTo('teacher.view-assigned'));
        $this->assertFalse($this->teacher->fresh()->hasPermissionTo('teaching-assignments.manage'));
    }

    public function test_class_teacher_sync_assigns_only_active_teacher_users(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.class-teachers.sync'), [
            'academic_year_id' => $this->year->id,
            'assignments' => [$this->classSix->id => $this->teacher->id],
        ]);

        $response->assertRedirect(route('admin.class-teachers.index', ['academic_year_id' => $this->year->id]));
        $this->assertSame($this->teacher->id, (int) $this->classSix->fresh()->class_teacher_id);

        $notATeacher = User::factory()->create();

        $this->actingAs($this->manager)->post(route('admin.class-teachers.sync'), [
            'academic_year_id' => $this->year->id,
            'assignments' => [$this->classSix->id => $notATeacher->id],
        ])->assertSessionHasErrors("assignments.{$this->classSix->id}");
    }

    public function test_teaching_assignment_store_enforces_year_class_and_teacher_rules(): void
    {
        $payload = [
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->classNine->id,
            'teacher_user_id' => $this->teacher->id,
            'academic_subject_ids' => [$this->subjectPhysics->id],
        ];

        $this->actingAs($this->manager)
            ->post(route('admin.teaching-assignments.store'), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('teaching_assignments', [
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->classNine->id,
            'academic_subject_id' => $this->subjectPhysics->id,
            'teacher_user_id' => $this->teacher->id,
            'is_active' => 1,
            'assigned_by' => $this->manager->id,
        ]);

        $this->actingAs($this->manager)->post(route('admin.teaching-assignments.store'), [
            ...$payload,
            'academic_subject_ids' => [$this->subjectSix->id],
        ])->assertSessionHasErrors('academic_subject_ids');

        $nonTeacher = User::factory()->create();

        $this->actingAs($this->manager)->post(route('admin.teaching-assignments.store'), [
            ...$payload,
            'teacher_user_id' => $nonTeacher->id,
        ])->assertSessionHasErrors('teacher_user_id');
    }

    public function test_teacher_portal_scopes_students_by_class_teacher_and_subject_group(): void
    {
        $this->classSix->update(['class_teacher_id' => $this->teacher->id]);
        TeachingAssignment::create([
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->classNine->id,
            'academic_subject_id' => $this->subjectPhysics->id,
            'teacher_user_id' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.index', ['academic_year_id' => $this->year->id]))
            ->assertOk()
            ->assertSee('Class Six Visible Student')
            ->assertSee('Science Visible Student')
            ->assertDontSee('Humanities Hidden Student')
            ->assertDontSee('Outside Hidden Student');

        $this->actingAs($this->teacher)
            ->get(route('teacher.assignments.index', ['academic_year_id' => $this->year->id]))
            ->assertOk()
            ->assertSee('Class Teacher Responsibilities')
            ->assertSee('Subject Teaching Assignments');
    }

    public function test_unauthorized_classroom_and_student_urls_return_forbidden(): void
    {
        $this->classSix->update(['class_teacher_id' => $this->teacher->id]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.index', [
                'academic_year_id' => $this->year->id,
                'classroom_id' => $this->classOutside->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.show', $this->outsideStudent))
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.show', $this->classSixStudent))
            ->assertOk()
            ->assertSee('Class Six Visible Student');
    }

    public function test_deactivating_an_assignment_immediately_removes_its_students_from_scope(): void
    {
        $assignment = TeachingAssignment::create([
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->classNine->id,
            'academic_subject_id' => $this->subjectPhysics->id,
            'teacher_user_id' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.index', ['academic_year_id' => $this->year->id]))
            ->assertSee('Science Visible Student');

        $assignment->update(['is_active' => false]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.students.index', ['academic_year_id' => $this->year->id]))
            ->assertDontSee('Science Visible Student');
    }

    public function test_academic_subject_with_teaching_assignment_cannot_be_deleted(): void
    {
        TeachingAssignment::create([
            'academic_year_id' => $this->year->id,
            'classroom_id' => $this->classNine->id,
            'academic_subject_id' => $this->subjectPhysics->id,
            'teacher_user_id' => $this->teacher->id,
        ]);

        $this->actingAs($this->manager)
            ->delete(route('admin.academic-subjects.destroy', $this->subjectPhysics))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('academic_subjects', ['id' => $this->subjectPhysics->id]);
    }

    private function createStudent(string $studentId, string $name, int $schoolClassId, int $serial): Student
    {
        $user = User::factory()->create(['name' => $name]);

        return Student::create([
            'user_id' => $user->id,
            'student_id' => $studentId,
            'admission_year' => $this->year->year,
            'admission_school_class_id' => $schoolClassId,
            'admission_serial' => $serial,
            'student_name_bn' => $name,
            'student_name_en' => $name,
            'gender' => 'female',
            'date_of_birth' => '2012-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'status' => 'studying',
        ]);
    }

    private function createEnrollment(
        Student $student,
        Classroom $classroom,
        int $roll,
        ?AcademicGroup $group = null
    ): Enrollment {
        return Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'classroom_id' => $classroom->id,
            'class_roll' => $roll,
            'academic_group' => $group?->value,
            'status' => Enrollment::STATUS_ACTIVE,
            'enrolled_at' => now(),
        ]);
    }
}
