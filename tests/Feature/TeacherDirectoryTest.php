<?php

namespace Tests\Feature;

use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.name' => 'Test Super Admin',
            'permissions.super_admin.email' => 'super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.teachers.index'))->assertRedirect('/login');
    }

    public function test_a_teacher_without_management_permissions_cannot_view_the_directory(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $teacher = $this->verifiedUser(['name' => 'Setara Khatun']);
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('admin.teachers.index'))
            ->assertForbidden();
    }

    public function test_an_admin_can_view_teacher_accounts_and_search_them(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $anima = User::factory()->create([
            'name' => 'Anima Akter',
            'email' => 'anima@example.test',
            'phone' => '01711111112',
        ]);
        $anima->assignRole('teacher');

        $sumaiya = User::factory()->create([
            'name' => 'Sumaiya Islam',
            'email' => 'sumaiya@example.test',
            'phone' => '01711111113',
        ]);
        $sumaiya->assignRole('teacher');

        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertSee('Teacher List')
            ->assertSee('Anima Akter')
            ->assertSee('Sumaiya Islam');

        $this->actingAs($admin)
            ->get(route('admin.teachers.index', ['search' => 'Anima']))
            ->assertOk()
            ->assertSee('Anima Akter')
            ->assertDontSee('Sumaiya Islam');
    }

    public function test_only_teachers_are_listed_and_status_filter_applies(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $activeTeacher = User::factory()->create(['name' => 'Active Teacher']);
        $activeTeacher->assignRole('teacher');

        $inactiveTeacher = User::factory()->create([
            'name' => 'Inactive Teacher',
            'is_active' => false,
        ]);
        $inactiveTeacher->assignRole('teacher');

        $nonTeacher = User::factory()->create(['name' => 'Office Clerk']);
        $nonTeacher->assignRole('clerk');

        $this->actingAs($admin)
            ->get(route('admin.teachers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inactive Teacher')
            ->assertDontSee('Active Teacher')
            ->assertDontSee('Office Clerk');
    }

    public function test_admin_can_view_a_teacher_profile_with_class_and_subject_assignments(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $teacher = User::factory()->create([
            'name' => 'Anima Akter',
            'email' => 'anima@example.test',
            'phone' => '01711111112',
        ]);
        $teacher->assignRole('teacher');

        $year = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => true,
        ]);
        $schoolClass = SchoolClass::create([
            'school_class_name' => 'Class Nine',
            'numeric_value' => 9,
        ]);
        $shift = Shift::create(['shift_name' => 'Morning']);
        $section = Section::create(['section_name' => 'A']);
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
            'class_teacher_id' => $teacher->id,
        ]);
        $subject = Subject::create([
            'subject_name' => 'Science',
            'subject_code' => 'SCI',
        ]);
        $academicSubject = AcademicSubject::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'is_compulsory' => true,
        ]);
        TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $academicSubject->id,
            'teacher_user_id' => $teacher->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.show', $teacher))
            ->assertOk()
            ->assertSee('Anima Akter')
            ->assertSee('Class Teacher Responsibilities')
            ->assertSee('Subject Teaching Assignments')
            ->assertSee('Morning')
            ->assertSee('Science');
    }

    public function test_non_teacher_user_has_no_teacher_profile(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $clerk = User::factory()->create(['name' => 'Office Clerk']);
        $clerk->assignRole('clerk');

        $this->actingAs($admin)
            ->get(route('admin.teachers.show', $clerk))
            ->assertNotFound();
    }

    public function test_a_teacher_without_management_permissions_cannot_view_another_profile(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $viewer = $this->verifiedUser(['name' => 'Setara Khatun']);
        $viewer->assignRole('teacher');

        $target = User::factory()->create(['name' => 'Anima Akter']);
        $target->assignRole('teacher');

        $this->actingAs($viewer)
            ->get(route('admin.teachers.show', $target))
            ->assertForbidden();
    }
}
