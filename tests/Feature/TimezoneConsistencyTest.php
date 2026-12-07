<?php

namespace Tests\Feature;

use App\Actions\Promotions\ExecutePromotionAction;
use App\Enums\ExamType;
use App\Enums\PromotionDecision;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TimezoneConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_business_date_follows_dhaka_calendar_at_utc_midnight_boundary(): void
    {
        // 20:30 UTC on 1 Jan is already 02:30 on 2 Jan in Dhaka.
        Carbon::setTestNow(Carbon::parse('2026-01-01 20:30:00', 'UTC'));

        $this->assertSame('2026-01-02', today_in_dhaka());
        $this->assertSame('2026-01-01', now()->toDateString());
    }

    public function test_promotion_enrollment_date_uses_dhaka_calendar(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 20:30:00', 'UTC'));

        $fixture = $this->makePromotionFixture();

        $promotion = app(ExecutePromotionAction::class)->execute(
            $fixture['enrollment'],
            [
                'decision' => PromotionDecision::Promoted->value,
                'target_academic_year_id' => $fixture['targetYear']->id,
                'target_classroom_id' => $fixture['targetClassroom']->id,
                'class_roll' => 1,
            ],
            $fixture['actor'],
        );

        $this->assertNotNull($promotion->target_enrollment_id);
        $this->assertSame(
            '2026-01-02',
            $promotion->targetEnrollment->enrolled_at->toDateString()
        );
    }

    /**
     * @return array{enrollment: Enrollment, targetYear: AcademicYear, targetClassroom: Classroom, actor: User}
     */
    private function makePromotionFixture(): array
    {
        $actor = User::factory()->create(['name' => 'Promotion Approver']);
        Role::findOrCreate('super-admin', 'web');
        $actor->assignRole('super-admin');

        $sourceYear = AcademicYear::create([
            'academic_year_name' => '2025-2026',
            'year' => 2025,
            'is_current' => true,
            'is_active' => true,
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
        ]);
        $targetYear = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => false,
            'is_active' => true,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $sourceClass = SchoolClass::create(['school_class_name' => 'Class 9', 'numeric_value' => 9]);
        $targetClass = SchoolClass::create(['school_class_name' => 'Class 10', 'numeric_value' => 10]);

        $shift = Shift::create(['shift_name' => 'Morning']);
        $section = Section::create(['section_name' => 'A']);

        $sourceClassroom = Classroom::create([
            'academic_year_id' => $sourceYear->id,
            'school_class_id' => $sourceClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
        ]);
        $targetClassroom = Classroom::create([
            'academic_year_id' => $targetYear->id,
            'school_class_id' => $targetClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
        ]);

        $studentUser = User::factory()->create(['name' => 'Promotion Student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-TZ-1',
            'admission_year' => $sourceYear->year,
            'admission_school_class_id' => $sourceClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'সময় শিক্ষার্থী',
            'student_name_en' => 'Timezone Student',
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'status' => 'studying',
        ]);

        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $sourceYear->id,
            'classroom_id' => $sourceClassroom->id,
            'class_roll' => 1,
            'status' => Enrollment::STATUS_ACTIVE,
            'enrolled_at' => '2025-01-01',
        ]);

        $exam = Exam::create([
            'academic_year_id' => $sourceYear->id,
            'school_class_id' => $sourceClass->id,
            'exam_type' => ExamType::Annual,
            'exam_name' => 'Annual Examination 2025',
        ]);

        $scheme = ResultScheme::create([
            'academic_year_id' => $sourceYear->id,
            'school_class_id' => $sourceClass->id,
            'scheme_name' => 'Annual Scheme 2025',
            'is_annual_result' => true,
        ]);

        ResultSchemeExam::create([
            'result_scheme_id' => $scheme->id,
            'exam_id' => $exam->id,
            'weight_percent' => 100,
            'is_primary' => true,
        ]);

        $publication = ResultPublication::create([
            'result_scheme_id' => $scheme->id,
            'academic_year_id' => $sourceYear->id,
            'school_class_id' => $sourceClass->id,
            'status' => ResultPublicationStatus::Published,
            'calculated_by' => $actor->id,
            'calculated_at' => now(),
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'published_by' => $actor->id,
            'published_at' => now(),
        ]);

        StudentResult::create([
            'result_publication_id' => $publication->id,
            'academic_year_id' => $sourceYear->id,
            'school_class_id' => $sourceClass->id,
            'shift_id' => $shift->id,
            'classroom_id' => $sourceClassroom->id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'class_roll_snapshot' => 1,
            'total_full_marks' => 100,
            'total_marks' => 80,
            'gpa' => 5.00,
            'letter_grade' => 'A+',
            'is_passed' => true,
        ]);

        return [
            'enrollment' => $enrollment,
            'targetYear' => $targetYear,
            'targetClassroom' => $targetClassroom,
            'actor' => $actor,
        ];
    }
}
