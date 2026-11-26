<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        $currentYear = (int) now('Asia/Dhaka')->year;
        $hasCurrentAlready = AcademicYear::query()->where('is_current', true)->exists();

        $years = [
            [
                'academic_year_name' => (string) $currentYear,
                'year' => $currentYear,
                'start_date' => "{$currentYear}-01-01",
                'end_date' => "{$currentYear}-12-31",
                'is_current' => ! $hasCurrentAlready,
                'is_active' => true,
            ],
            [
                'academic_year_name' => (string) ($currentYear + 1),
                'year' => $currentYear + 1,
                'start_date' => ($currentYear + 1).'-01-01',
                'end_date' => ($currentYear + 1).'-12-31',
                'is_current' => false,
                'is_active' => true,
            ],
        ];

        foreach ($years as $yearData) {
            $existing = AcademicYear::query()->where('year', $yearData['year'])->first();

            if ($existing) {
                continue;
            }

            AcademicYear::create($yearData);
        }
    }
}
