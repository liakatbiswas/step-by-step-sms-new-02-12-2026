<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        $this->call([
            RolesAndSuperAdminSeeder::class,
            AttendancePermissionSeeder::class,
            TeachingAssignmentPermissionSeeder::class,
            AuditAndReportPermissionSeeder::class,
            StaffAccountSeeder::class,
            SubjectCatalogSeeder::class,
            AdmissionSettingSeeder::class,
            SchoolClassSeeder::class,
            ShiftSeeder::class,
            SectionSeeder::class,
            AcademicYearSeeder::class,
            AcademicSubjectSeeder::class,
            ClassroomSeeder::class,
            ClassTeacherAssignmentSeeder::class,
            DemoStudentSeeder::class,
        ]);

    }
}
