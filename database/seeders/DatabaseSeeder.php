<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Production seeds only permissions, roles and the Super Admin.
     * Reference data is for development/tests; demo records are opt-in.
     */
    public function run(): void
    {
        // Every environment: permissions, roles, default grants + Super Admin.
        $this->call(RolesAndSuperAdminSeeder::class);

        // Reference/lookup data for local development and tests only —
        // production installations manage this data themselves.
        if (! app()->isProduction()) {
            $this->call([
                NoticeSeeder::class,
                ContactSeeder::class,
                SiteSettingSeeder::class,
                SubjectCatalogSeeder::class,
                AdmissionSettingSeeder::class,
                SchoolClassSeeder::class,
                ShiftSeeder::class,
                SectionSeeder::class,
                AcademicYearSeeder::class,
                AcademicSubjectSeeder::class,
                ClassroomSeeder::class,
            ]);
        }

        // Demo students/teachers/results: local development + explicit opt-in.
        if (app()->isLocal() && config('app.seed_demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
