<?php

namespace Tests\Feature;

use App\Enums\ResultPublicationStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\ResultPublication;
use App\Models\ResultScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\User;
use App\Services\MarksheetPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarksheetDataLoadTest extends TestCase
{
    use RefreshDatabase;

    public function test_marksheet_data_loads_the_published_by_relation(): void
    {
        $publisher = User::factory()->create(['name' => 'Result Publisher']);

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

        $studentUser = User::factory()->create(['name' => 'Result Student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_id' => 'STU-10001',
            'admission_year' => $year->year,
            'admission_school_class_id' => $schoolClass->id,
            'admission_serial' => 1,
            'student_name_bn' => 'Result Student BN',
            'student_name_en' => 'Result Student',
            'gender' => 'female',
            'date_of_birth' => '2011-01-01',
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

        $scheme = ResultScheme::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'scheme_name' => 'Annual 2026-27',
        ]);

        $publication = ResultPublication::create([
            'result_scheme_id' => $scheme->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'status' => ResultPublicationStatus::Published,
            'published_by' => $publisher->id,
            'published_at' => now(),
        ]);

        $studentResult = StudentResult::create([
            'result_publication_id' => $publication->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'shift_id' => $shift->id,
            'classroom_id' => $classroom->id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'class_roll_snapshot' => 1,
        ]);

        $data = app(MarksheetPdfService::class)->loadMarksheetData($studentResult);

        $this->assertSame('Result Publisher', $data['publication']->publishedBy->name);
        $this->assertSame('Result Student', $data['student']->student_name_en);
    }
}
