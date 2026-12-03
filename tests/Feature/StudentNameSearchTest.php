<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StudentNameSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_log_search_matches_the_student_name_columns(): void
    {
        Permission::firstOrCreate(['name' => 'attendance.manage-all', 'guard_name' => 'web']);

        $manager = $this->markContactsVerified(User::factory()->create(), '01733333333');
        $manager->givePermissionTo('attendance.manage-all');

        $year = AcademicYear::create(['academic_year_name' => '2026-2027', 'year' => 2026, 'is_current' => true]);
        $schoolClass = SchoolClass::create(['school_class_name' => 'Class 8', 'numeric_value' => 8]);
        $shift = Shift::create(['shift_name' => 'Morning']);
        $section = Section::create(['section_name' => 'A']);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
        ]);

        $studentUser = User::factory()->create(['name' => 'Searchable Student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-8001',
            'admission_year' => $year->year,
            'admission_school_class_id' => $schoolClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'Searchable Student BN',
            'student_name_en' => 'Searchable Student',
            'gender' => 'female',
            'date_of_birth' => '2013-01-01',
            'religion' => 'Islam',
            'present_address' => 'Mymensingh',
        ]);

        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'class_roll' => 1,
            'status' => Enrollment::STATUS_ACTIVE,
            'enrolled_at' => now(),
        ]);

        $attendance = Attendance::create([
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'recorded_by' => $manager->id,
        ]);

        AttendanceLog::create([
            'attendance_id' => $attendance->id,
            'student_id' => $student->id,
            'classroom_id' => $classroom->id,
            'attendance_date' => $attendance->attendance_date,
            'old_status' => 'absent',
            'new_status' => 'present',
            'reason' => 'Verified late arrival.',
            'corrected_by' => $manager->id,
            'corrected_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('attendance.logs', ['search' => 'Searchable Student']))
            ->assertOk()
            ->assertSee('Searchable Student');
    }
}
