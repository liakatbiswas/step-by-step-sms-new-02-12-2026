<?php

namespace Tests\Feature;

use App\Enums\ExamType;
use App\Enums\ResultPublicationStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ResultPublication;
use App\Models\ResultScheme;
use App\Models\ResultSchemeExam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultSchemeEditGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'scheme-guard-super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
        $this->seed(RolesAndSuperAdminSeeder::class);

        $superAdmin = User::query()->where('email', 'scheme-guard-super@example.test')->firstOrFail();
        $superAdmin->forceFill(['must_change_password' => false])->saveQuietly();

        $this->admin = $this->markContactsVerified($superAdmin->fresh(), '01733333333');
    }

    public function test_approved_scheme_cannot_be_edited_via_update(): void
    {
        $fixture = $this->makeSchemeFixture(ResultPublicationStatus::Approved);

        $this->actingAs($this->admin)
            ->put(route('admin.result-schemes.update', $fixture['scheme']), $this->schemePayload($fixture))
            ->assertSessionHasErrors('scheme_name');

        $this->assertSame('Annual Scheme 2026', $fixture['scheme']->fresh()->scheme_name);
        $this->assertDatabaseHas('result_publications', ['id' => $fixture['publication']->id]);
    }

    public function test_published_scheme_cannot_be_edited_via_update(): void
    {
        $fixture = $this->makeSchemeFixture(ResultPublicationStatus::Published);

        $this->actingAs($this->admin)
            ->put(route('admin.result-schemes.update', $fixture['scheme']), $this->schemePayload($fixture))
            ->assertSessionHasErrors('scheme_name');

        $this->assertSame('Annual Scheme 2026', $fixture['scheme']->fresh()->scheme_name);
    }

    public function test_approved_scheme_edit_form_redirects_with_error(): void
    {
        $fixture = $this->makeSchemeFixture(ResultPublicationStatus::Approved);

        $this->actingAs($this->admin)
            ->get(route('admin.result-schemes.edit', $fixture['scheme']))
            ->assertRedirect(route('admin.result-schemes.index', ['academic_year_id' => $fixture['scheme']->academic_year_id]))
            ->assertSessionHas('error');
    }

    public function test_editing_scheme_with_calculated_results_discards_them(): void
    {
        $fixture = $this->makeSchemeFixture(ResultPublicationStatus::Calculated, withStudentResult: true);
        $this->assertSame(1, StudentResult::query()->count());

        $this->actingAs($this->admin)
            ->put(route('admin.result-schemes.update', $fixture['scheme']), $this->schemePayload($fixture))
            ->assertRedirect(route('admin.result-schemes.index', [
                'academic_year_id' => $fixture['scheme']->academic_year_id,
                'school_class_id' => $fixture['scheme']->school_class_id,
            ]))
            ->assertSessionHas('status');

        // The stale calculated publication (and its results) must be gone so it
        // can never be approved against the new configuration.
        $this->assertDatabaseMissing('result_publications', ['id' => $fixture['publication']->id]);
        $this->assertSame(0, StudentResult::query()->count());
        $this->assertSame('Annual Scheme 2026 Edited', $fixture['scheme']->fresh()->scheme_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function schemePayload(array $fixture): array
    {
        return [
            'academic_year_id' => $fixture['scheme']->academic_year_id,
            'school_class_id' => $fixture['scheme']->school_class_id,
            'scheme_name' => 'Annual Scheme 2026 Edited',
            'scheme_name_bn' => null,
            'is_annual_result' => 1,
            'paper_evaluation_mode' => 'separate',
            'is_active' => 1,
            'exams' => [
                $fixture['exam']->id => [
                    'enabled' => 1,
                    'weight_percent' => 100,
                ],
            ],
            'primary_exam_id' => $fixture['exam']->id,
        ];
    }

    /**
     * @return array{scheme: ResultScheme, exam: Exam, publication: ResultPublication}
     */
    private function makeSchemeFixture(ResultPublicationStatus $status, bool $withStudentResult = false): array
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

        $exam = Exam::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'exam_type' => ExamType::Annual,
            'exam_name' => 'Annual Examination 2026',
        ]);

        $scheme = ResultScheme::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'scheme_name' => 'Annual Scheme 2026',
        ]);

        ResultSchemeExam::create([
            'result_scheme_id' => $scheme->id,
            'exam_id' => $exam->id,
            'weight_percent' => 100,
            'is_primary' => true,
        ]);

        $publication = ResultPublication::create([
            'result_scheme_id' => $scheme->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'status' => $status,
            'calculated_by' => $this->admin->id,
            'calculated_at' => now(),
            'approved_by' => $status === ResultPublicationStatus::Calculated ? null : $this->admin->id,
            'approved_at' => $status === ResultPublicationStatus::Calculated ? null : now(),
            'published_by' => $status === ResultPublicationStatus::Published ? $this->admin->id : null,
            'published_at' => $status === ResultPublicationStatus::Published ? now() : null,
        ]);

        if ($withStudentResult) {
            $studentUser = User::factory()->create(['name' => 'Guard Student']);
            $student = Student::create([
                'user_id' => $studentUser->id,
                'student_id' => 'STU-GUARD-1',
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

            StudentResult::create([
                'result_publication_id' => $publication->id,
                'academic_year_id' => $year->id,
                'school_class_id' => $schoolClass->id,
                'shift_id' => $shift->id,
                'classroom_id' => $classroom->id,
                'enrollment_id' => $enrollment->id,
                'student_id' => $student->id,
                'class_roll_snapshot' => 1,
                'total_full_marks' => 100,
                'total_marks' => 80,
                'gpa' => 5.00,
                'letter_grade' => 'A+',
                'is_passed' => true,
            ]);
        }

        return [
            'scheme' => $scheme,
            'exam' => $exam,
            'publication' => $publication,
        ];
    }
}
