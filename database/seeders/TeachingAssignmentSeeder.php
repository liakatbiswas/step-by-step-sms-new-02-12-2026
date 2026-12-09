<?php

namespace Database\Seeders;

use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class TeachingAssignmentSeeder extends Seeder
{
    /**
     * Assign active teachers to active academic subjects across current classrooms.
     * Local development only — never overwrite manual assignments.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $academicYear = AcademicYear::query()->current()->first();

        if (! $academicYear) {
            return;
        }

        $teachers = User::role('teacher')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($teachers->isEmpty()) {
            return;
        }

        $assignedBy = User::role('super-admin')->first() ?? $teachers->first();

        $classrooms = Classroom::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($classrooms->isEmpty()) {
            return;
        }

        $subjectsByClass = AcademicSubject::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('school_class_id');

        $teacherCount = $teachers->count();

        foreach ($classrooms as $classroomIndex => $classroom) {
            $classSubjects = $subjectsByClass->get($classroom->school_class_id, collect());

            foreach ($classSubjects as $subjectIndex => $academicSubject) {
                $alreadyAssigned = TeachingAssignment::query()
                    ->where('classroom_id', $classroom->id)
                    ->where('academic_subject_id', $academicSubject->id)
                    ->exists();

                if ($alreadyAssigned) {
                    continue;
                }

                $teacher = $teachers[($classroomIndex + $subjectIndex) % $teacherCount];

                TeachingAssignment::firstOrCreate(
                    [
                        'classroom_id' => $classroom->id,
                        'academic_subject_id' => $academicSubject->id,
                        'teacher_user_id' => $teacher->id,
                    ],
                    [
                        'academic_year_id' => $academicYear->id,
                        'is_active' => true,
                        'assigned_by' => $assignedBy?->id,
                    ]
                );
            }
        }
    }
}
