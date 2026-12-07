<?php

namespace Tests\Feature;

use App\Actions\Guardian\LinkGuardianToStudentAction;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuardianAccountRaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_guardian_account_creation_reuses_the_winning_account(): void
    {
        $actor = User::factory()->create(['name' => 'Super Admin']);
        $actor->assignRole(Role::findOrCreate('super-admin', 'web'));
        Role::findOrCreate('guardian', 'web');

        $year = AcademicYear::create(['academic_year_name' => '2026-2027', 'year' => 2026, 'is_current' => true]);
        $schoolClass = SchoolClass::create(['school_class_name' => 'Class 6', 'numeric_value' => 6]);
        $studentUser = User::factory()->create(['name' => 'Guardian Race Student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-GR-1',
            'admission_year' => $year->year,
            'admission_school_class_id' => $schoolClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'রেস শিক্ষার্থী',
            'student_name_en' => 'Guardian Race Student',
            'gender' => 'female',
            'date_of_birth' => '2015-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'status' => 'studying',
        ]);

        $phone = '01744444444';
        $createdByOtherRequest = false;

        User::creating(function () use (&$createdByOtherRequest, $phone): void {
            if ($createdByOtherRequest) {
                return;
            }

            $createdByOtherRequest = true;

            // Another request wins the race by inserting the same verified phone.
            User::withoutEvents(fn () => User::create([
                'name' => 'Concurrent Guardian',
                'email' => null,
                'phone' => $phone,
                'verified_phone' => $phone,
                'phone_verified_at' => now(),
                'password' => 'password',
                'is_active' => true,
                'auth_version' => 1,
            ]));
        });

        $result = app(LinkGuardianToStudentAction::class)->execute($student, [
            'name' => 'This Request Guardian',
            'phone' => $phone,
            'email' => null,
            'relationship' => 'father',
            'is_primary' => true,
        ], $actor);

        $this->assertFalse($result['created_new_account']);
        $this->assertNull($result['temporary_password']);
        $this->assertSame('Concurrent Guardian', $result['guardian']->user->name);
        $this->assertSame(3, User::query()->count());
        $this->assertTrue($student->guardians()->where('guardians.id', $result['guardian']->id)->exists());
    }
}
