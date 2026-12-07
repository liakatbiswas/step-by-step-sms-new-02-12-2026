<?php

namespace Tests\Feature;

use App\Enums\AcademicGroup;
use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'admission-review-super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
        $this->seed(RolesAndSuperAdminSeeder::class);
    }

    public function test_reviewing_an_application_as_selected_stores_shift_and_group(): void
    {
        $admin = $this->markContactsVerified(User::factory()->create(), '01777777777');
        $admin->assignRole('admin');

        $year = AcademicYear::create(['academic_year_name' => '2026-2027', 'year' => 2026, 'is_current' => true]);
        $schoolClass = SchoolClass::create([
            'school_class_name' => 'Class 9',
            'numeric_value' => 9,
            'has_group' => true,
        ]);
        $shift = Shift::create(['shift_name' => 'Morning']);

        $application = AdmissionApplication::create([
            'application_number' => 'NGHS-APP-2026-00001',
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'preferred_shift_id' => $shift->id,
            'student_name_bn' => 'শিক্ষার্থী',
            'student_name_en' => 'Applicant',
            'gender' => 'female',
            'date_of_birth' => '2012-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'guardian_name' => 'Guardian',
            'guardian_relation' => 'mother',
            'guardian_phone' => '01712345678',
            'status' => ApplicationStatus::Pending,
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.admissions.review', $application), [
                'status' => 'selected',
                'selected_shift_id' => $shift->id,
                'selected_group' => AcademicGroup::Science->value,
                'review_note' => 'Verified documents',
            ])
            ->assertRedirect();

        $application->refresh();

        $this->assertSame(ApplicationStatus::Selected, $application->status);
        $this->assertSame($shift->id, (int) $application->selected_shift_id);
        $this->assertSame(AcademicGroup::Science, $application->selected_group);
        $this->assertSame('Verified documents', $application->review_note);
    }
}
