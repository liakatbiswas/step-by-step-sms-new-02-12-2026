<?php

namespace Tests\\Feature;

use App\\Actions\\Student\\ChangeStudentStatusAction;
use App\\Enums\\StudentStatus;
use App\\Models\\SchoolClass;
use App\\Models\\Student;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Validation\\ValidationException;
use Tests\\TestCase;

class StudentStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_left_student_cannot_return_to_studying_without_a_new_enrollment(): void
    {
        $schoolClass = SchoolClass::create([
            'school_class_name' => 'Class 8',
            'numeric_value' => 8,
        ]);

        $studentUser = User::factory()->create();
        $actor = User::factory()->create();

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-LEFT-001',
            'admission_year' => 2026,
            'admission_school_class_id' => $schoolClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'প্রাক্তন শিক্ষার্থী',
            'student_name_en' => 'Former Student',
            'gender' => 'female',
            'date_of_birth' => '2010-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
            'status' => StudentStatus::Left,
        ]);

        try {
            app(ChangeStudentStatusAction::class)->execute($student, [
                'status' => StudentStatus::Studying->value,
                'effective_date' => '2026-12-05',
                'reason' => 'Attempt to reactivate without enrollment',
            ], $actor);

            $this->fail('Expected a validation exception when reactivating a former student.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(StudentStatus::Left, $student->fresh()->status);
    }
}
