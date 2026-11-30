<?php

namespace App\Services;

use App\Models\Classroom;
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
}
