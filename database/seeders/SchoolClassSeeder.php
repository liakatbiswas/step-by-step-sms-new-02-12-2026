<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class SchoolClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classes = [
            [
                'school_class_name' => 'Class 6',
                'numeric_value' => 6,
                'has_group' => false,
                'is_active' => true,
            ],
            [
                'school_class_name' => 'Class 7',
                'numeric_value' => 7,
                'has_group' => false,
                'is_active' => true,
            ],
            [
                'school_class_name' => 'Class 8',
                'numeric_value' => 8,
                'has_group' => false,
                'is_active' => true,
            ],
            [
                'school_class_name' => 'Class 9',
                'numeric_value' => 9,
                'has_group' => true,
                'is_active' => true,
            ],
            [
                'school_class_name' => 'Class 10',
                'numeric_value' => 10,
                'has_group' => true,
                'is_active' => true,
            ],
        ];

        foreach ($classes as $classData) {
            SchoolClass::updateOrCreate(
                ['numeric_value' => $classData['numeric_value']],
                [
                    'school_class_name' => $classData['school_class_name'],
                    'has_group' => $classData['has_group'],
                    'is_active' => $classData['is_active'],
                ]
            );
        }
    }
}
