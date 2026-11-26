<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $academicYear = AcademicYear::query()->current()->first();

        if (! $academicYear) {
            return;
        }

        $schoolClasses = SchoolClass::query()
            ->whereBetween('numeric_value', [6, 10])
            ->ordered()
            ->get();

        $shifts = Shift::query()
            ->whereIn('shift_name', ['Morning', 'Day'])
            ->ordered()
            ->get();

        $sections = Section::query()
            ->whereIn('section_name', ['A', 'B'])
            ->ordered()
            ->get();

        foreach ($schoolClasses as $schoolClass) {
            foreach ($shifts as $shift) {
                foreach ($sections as $section) {
                    Classroom::updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'school_class_id' => $schoolClass->id,
                            'shift_id' => $shift->id,
                            'section_id' => $section->id,
                        ],
                        [
                            'capacity' => 60,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
