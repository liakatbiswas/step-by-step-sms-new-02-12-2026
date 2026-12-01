<?php

namespace Database\Seeders;

use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentIdGenerator;
use Illuminate\Database\Seeder;

class DemoStudentSeeder extends Seeder
{
    private const DEMO_STUDENT_COUNT = 100;

    /**
     * Seed a few studying students so the daily attendance sheet is not empty.
     * Local development only — never create fake students in production.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $classrooms = Classroom::query()
            ->with(['academicYear', 'schoolClass'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($classrooms->isEmpty()) {
            return;
        }

        $generator = app(StudentIdGenerator::class);
        $count = max(1, self::DEMO_STUDENT_COUNT);
        $rollByClassroom = [];

        foreach ($classrooms as $classroom) {
            $rollByClassroom[$classroom->id] = (int) Enrollment::where('classroom_id', $classroom->id)->max('class_roll');
        }

        for ($i = 1; $i <= $count; $i++) {
            // Spread students evenly across all active classrooms (5 per class for 100/20).
            $classroom = $classrooms[($i - 1) % $classrooms->count()];
            $schoolClass = $classroom->schoolClass;

            if (! $schoolClass) {
                continue;
            }

            $admissionYear = (int) ($classroom->academicYear?->year ?? now('Asia/Dhaka')->year);
            $serial = 9000 + $i;
            $studentId = $generator->format($admissionYear, $schoolClass, $serial);
            $names = [
                'bn' => 'ডেমো শিক্ষার্থী '.$i,
                'en' => 'Demo Student '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            ];

            $student = Student::where('student_id', $studentId)->first();

            if (! $student) {
                $user = User::create([
                    'name' => $names['en'],
                    'email' => null,
                    'password' => 'password',
                    'is_active' => true,
                    'must_change_password' => false,
                ]);
                $user->assignRole('student');

                $student = Student::create([
                    'user_id' => $user->id,
                    'student_id' => $studentId,
                    'admission_year' => $admissionYear,
                    'admission_school_class_id' => $schoolClass->id,
                    'admission_serial' => $serial,
                    'student_name_bn' => $names['bn'],
                    'student_name_en' => $names['en'],
                    'gender' => 'female',
                    'date_of_birth' => now('Asia/Dhaka')->subYears(10)->toDateString(),
                    'religion' => 'Islam',
                    'present_address' => 'Demo address',
                    'status' => StudentStatus::Studying,
                    'admitted_at' => now('Asia/Dhaka'),
                ]);
            }

            Enrollment::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $classroom->academic_year_id,
                ],
                [
                    'class_roll' => $rollByClassroom[$classroom->id] + 1,
                    'status' => Enrollment::STATUS_ACTIVE,
                    'enrolled_at' => now('Asia/Dhaka')->toDateString(),
                ]
            );

            $rollByClassroom[$classroom->id]++;
        }
    }
}
