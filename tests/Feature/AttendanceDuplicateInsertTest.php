<?php

namespace Tests\Feature;

use App\Actions\Attendance\RecordClassroomAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDuplicateInsertTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_duplicate_insert_is_counted_as_skipped_instead_of_failing(): void
    {
        $fixture = $this->makeFixture();
        $date = now('Asia/Dhaka')->toDateString();

        $insertedByConcurrentRequest = false;

        // Simulate another request committing the same row after our locked
        // lookup but before the insert by writing it from a model event.
        Attendance::creating(function () use (&$insertedByConcurrentRequest, $fixture, $date): void {
            if ($insertedByConcurrentRequest) {
                return;
            }

            $insertedByConcurrentRequest = true;

            Attendance::withoutEvents(fn () => Attendance::create([
                'academic_year_id' => $fixture['classroom']->academic_year_id,
                'classroom_id' => $fixture['classroom']->id,
                'enrollment_id' => $fixture['enrollment']->id,
                'student_id' => $fixture['student']->id,
                'attendance_date' => $date,
                'status' => AttendanceStatus::Present,
                'recorded_by' => $fixture['actor']->id,
                'recorded_at' => now(),
            ]));
        });

        $result = app(RecordClassroomAttendanceAction::class)->execute(
            $fixture['classroom'],
            $date,
            [
                $fixture['enrollment']->id => [
                    'status' => AttendanceStatus::Present->value,
                ],
            ],
            $fixture['actor'],
        );

        $this->assertSame(0, $result['recorded']);
        $this->assertSame(1, $result['skipped_existing']);
        $this->assertSame(1, Attendance::query()->count());
    }

    /**
     * @return array{classroom: Classroom, enrollment: Enrollment, student: Student, actor: User}
     */
    private function makeFixture(): array
    {
        $actor = User::factory()->create(['name' => 'Attendance Recorder']);

        $year = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => true,
            'is_active' => true,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $schoolClass = SchoolClass::create(['school_class_name' => 'Class 6', 'numeric_value' => 6]);
        $shift = Shift::create(['shift_name' => 'Morning']);
        $section = Section::create(['section_name' => 'A']);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'shift_id' => $shift->id,
            'section_id' => $section->id,
        ]);

        $studentUser = User::factory()->create(['name' => 'Attendance Student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-ATT-1',
            'admission_year' => $year->year,
            'admission_school_class_id' => $schoolClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'উপস্থিতি শিক্ষার্থী',
            'student_name_en' => 'Attendance Student',
            'gender' => 'female',
            'date_of_birth' => '2015-01-01',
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
            'enrolled_at' => '2026-01-01',
        ]);

        return [
            'classroom' => $classroom,
            'enrollment' => $enrollment,
            'student' => $student,
            'actor' => $actor,
        ];
    }
}
