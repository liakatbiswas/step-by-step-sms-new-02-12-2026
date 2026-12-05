<?php

namespace Tests\Feature;

use App\Actions\Admission\ConfirmAdmissionAction;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdmissionActiveYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_confirmation_is_rejected_for_an_inactive_academic_year(): void
    {
        $year = AcademicYear::create([
            'academic_year_name' => 'Inactive Academic Year 2026',
            'year' => 2026,
            'is_current' => false,
            'is_active' => false,
        ]);

        $schoolClass = SchoolClass::create([
            'school_class_name' => 'Class 6',
            'numeric_value' => 6,
        ]);

        $shift = Shift::create(['shift_name' => 'Morning']);

        $application = AdmissionApplication::create([
            'application_number' => 'APP-INACTIVE-001',
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'preferred_shift_id' => $shift->id,
            'student_name_bn' => 'পরীক্ষার্থী',
            'student_name_en' => 'Applicant',
            'gender' => 'female',
            'date_of_birth' => '2012-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'guardian_name' => 'Guardian',
            'guardian_relation' => 'Parent',
            'guardian_phone' => '01700000000',
            'status' => AdmissionApplication::STATUS_SELECTED,
            'submitted_at' => now(),
        ]);

        try {
            app(ConfirmAdmissionAction::class)->execute(
                $application,
                ['classroom_id' => 999999, 'class_roll' => 1],
                User::factory()->create()
            );

            $this->fail('Expected admission confirmation to reject an inactive academic year.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('application', $exception->errors());
        }

        $this->assertDatabaseMissing('students', ['student_id' => '']);
        $this->assertSame(AdmissionApplication::STATUS_SELECTED, $application->fresh()->status);
    }
}
