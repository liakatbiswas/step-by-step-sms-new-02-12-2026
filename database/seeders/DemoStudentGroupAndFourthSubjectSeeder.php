<?php

namespace Database\Seeders;

use App\Enums\AcademicGroup;
use App\Models\AcademicSubject;
use App\Models\Enrollment;
use App\Models\StudentFourthSubject;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoStudentGroupAndFourthSubjectSeeder extends Seeder
{
    /**
     * Assign academic groups (Science / Humanities / Business Studies) and eligible
     * 4th subjects to active Class 9-10 enrollments for local development and GPA testing.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $assignedBy = User::role('super-admin')->first();
        $groups = [
            AcademicGroup::Science,
            AcademicGroup::Humanities,
            AcademicGroup::BusinessStudies,
        ];

        $enrollments = Enrollment::query()
            ->with(['classroom.schoolClass', 'fourthSubject'])
            ->active()
            ->whereHas('classroom.schoolClass', fn ($query) => $query->where('has_group', true))
            ->orderBy('id')
            ->get();

        if ($enrollments->isEmpty()) {
            return;
        }

        $fourthSubjectCache = [];
        $now = now('Asia/Dhaka');

        foreach ($enrollments as $index => $enrollment) {
            $schoolClass = $enrollment->classroom?->schoolClass;

            if (! $schoolClass) {
                continue;
            }

            $group = $enrollment->academic_group;

            if ($group === null) {
                $group = $groups[$index % count($groups)];
                $enrollment->update(['academic_group' => $group]);
            }

            if ($enrollment->fourthSubject !== null) {
                continue;
            }

            $cacheKey = "{$enrollment->academic_year_id}:{$schoolClass->id}:{$group->value}";

            if (! array_key_exists($cacheKey, $fourthSubjectCache)) {
                $fourthSubjectCache[$cacheKey] = AcademicSubject::query()
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->where('school_class_id', $schoolClass->id)
                    ->where('academic_group', $group->value)
                    ->where('is_fourth_subject_eligible', true)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }

            $eligibleSubjects = $fourthSubjectCache[$cacheKey];

            if ($eligibleSubjects->isEmpty()) {
                continue;
            }

            $chosen = $eligibleSubjects[$index % $eligibleSubjects->count()];

            StudentFourthSubject::firstOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'academic_subject_id' => $chosen->id,
                    'assigned_by' => $assignedBy?->id,
                    'assigned_at' => $now,
                    'note' => 'Demo seeded 4th subject assignment',
                ]
            );
        }
    }
}
