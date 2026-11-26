<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            [
                'shift_name' => 'Morning',
                'start_time' => '07:30:00',
                'end_time' => '11:45:00',
                'is_active' => true,
            ],
            [
                'shift_name' => 'Day',
                'start_time' => '12:00:00',
                'end_time' => '16:30:00',
                'is_active' => true,
            ],
        ];

        foreach ($shifts as $shiftData) {
            Shift::updateOrCreate(
                ['shift_name' => $shiftData['shift_name']],
                [
                    'start_time' => $shiftData['start_time'],
                    'end_time' => $shiftData['end_time'],
                    'is_active' => $shiftData['is_active'],
                ]
            );
        }
    }
}
