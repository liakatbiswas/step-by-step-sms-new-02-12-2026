<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $this->call([
            StaffAccountSeeder::class,
            ClassTeacherAssignmentSeeder::class,
            TeachingAssignmentSeeder::class,
            DemoStudentSeeder::class,
            DemoStudentGroupAndFourthSubjectSeeder::class,
            DemoParentAndGuardianSeeder::class,
            DemoAdmissionApplicationSeeder::class,
            DemoAttendanceSeeder::class,
            DemoExamAndMarksSeeder::class,
            DemoResultPublicationSeeder::class,
        ]);
    }
}
