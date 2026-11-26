<?php

namespace Database\Seeders;

use App\Models\AdmissionOnOff;
use Illuminate\Database\Seeder;

class AdmissionSettingSeeder extends Seeder
{
    public function run(): void
    {
        AdmissionOnOff::firstOrCreate(
            ['id' => 1],
            ['is_on' => false, 'deadline' => null]
        );
    }
}
