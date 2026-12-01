<?php

namespace App\Services;

use App\Models\AcademicSubject;
use App\Models\Classroom;
use App\Models\TeachingAssignment;
use App\Models\User;

class TeacherScopeService
{
    /**
     * Determine whether a user may take/correct attendance for a given classroom.
     * Users with attendance.manage-all can access any classroom; everyone else
     * is restricted to classrooms where they are the assigned Class Teacher.
     */
    public function canTakeAttendanceForClassroom(User $user, Classroom $classroom): bool
    {
        if ($user->can('attendance.manage-all')) {
            return true;
        }

        return $classroom->class_teacher_id !== null
            && (int) $classroom->class_teacher_id === (int) $user->id;
    }

    /**
     * Determine whether a user may enter marks for a given classroom and subject.
     * Users with marks.manage-all can access any scope; everyone else is
     * restricted to their active teaching assignments.
     */
    public function canEnterMarksFor(User $user, Classroom $classroom, AcademicSubject $academicSubject): bool
    {
        if ($user->can('marks.manage-all')) {
            return true;
        }

        return TeachingAssignment::query()
            ->where('teacher_user_id', $user->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('classroom_id', $classroom->id)
            ->where('academic_subject_id', $academicSubject->id)
            ->where('is_active', true)
            ->exists();
    }
}
