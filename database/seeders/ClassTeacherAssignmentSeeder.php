<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClassTeacherAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', StaffAccountSeeder::DEMO_TEACHER['email'])->first();

        if (! $teacher || ! $teacher->hasRole('teacher')) {
            return;
        }

        // Never overwrite a Class Teacher assigned manually.
        foreach (Classroom::query()->where('is_active', true)->orderBy('id')->get() as $classroom) {
            if ($classroom->class_teacher_id === null) {
                $classroom->update(['class_teacher_id' => $teacher->id]);
            }
        }
    }
}
