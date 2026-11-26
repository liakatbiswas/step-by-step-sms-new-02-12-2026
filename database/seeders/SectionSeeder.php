<?php

namespace Database\Seeders;

use App\Models\Section;
use Illuminate\Database\Seeder;

class SectionSeeder extends Seeder
{
    public function run(): void
    {
        $sections = ['A', 'B', 'C'];

        foreach ($sections as $sectionName) {
            Section::updateOrCreate(
                ['section_name' => $sectionName],
                ['is_active' => true]
            );
        }
    }
}
