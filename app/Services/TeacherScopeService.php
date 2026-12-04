<?php

namespace App\Services;

use App\Models\AcademicSubject;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TeacherScopeService
{
    /**
     * @return list<int>
     */
    public function classTeacherClassroomIds(User $user, ?int $academicYearId = null): array
    {
        return Classroom::query()
            ->where('class_teacher_id', $user->id)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return Collection<int, TeachingAssignment>
     */
    public function activeTeachingAssignments(User $user, ?int $academicYearId = null): Collection
    {
        return TeachingAssignment::query()
            ->with([
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'academicSubject.subject',
                'academicYear',
            ])
            ->where('teacher_user_id', $user->id)
            ->where('is_active', true)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->get();
    }

    /**
     * @return list<int>
     */
    public function accessibleClassroomIds(User $user, ?int $academicYearId = null): array
    {
        $classTeacherIds = $this->classTeacherClassroomIds($user, $academicYearId);

        $teachingIds = TeachingAssignment::query()
            ->where('teacher_user_id', $user->id)
            ->where('is_active', true)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->pluck('classroom_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($classTeacherIds, $teachingIds)));
    }

    /**
     * Strictly scoped Enrollment query for the teacher's responsibilities.
     * Class Teacher assignments cover every student of the classroom; subject
     * assignments only cover students of the subject's academic group.
     *
     * @return Builder<Enrollment>
     */
    public function accessibleEnrollmentsQuery(User $user, ?int $academicYearId = null): Builder
    {
        $query = Enrollment::query()
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId));

        if ($this->hasBroadStudentAccess($user)) {
            return $query;
        }

        $classTeacherClassroomIds = $this->classTeacherClassroomIds($user, $academicYearId);
        $assignments = $this->activeTeachingAssignments($user, $academicYearId);

        $query->where(function (Builder $outer) use ($classTeacherClassroomIds, $assignments): void {
            $hasCondition = false;

            if ($classTeacherClassroomIds !== []) {
                $outer->whereIn('classroom_id', $classTeacherClassroomIds);
                $hasCondition = true;
            }

            foreach ($assignments as $assignment) {
                $groupValue = $assignment->academicSubject?->academic_group?->value;
                $method = $hasCondition ? 'orWhere' : 'where';

                $outer->{$method}(function (Builder $nested) use ($assignment, $groupValue): void {
                    $nested->where('classroom_id', $assignment->classroom_id);

                    if ($groupValue !== null) {
                        $nested->where('academic_group', $groupValue);
                    }
                });

                $hasCondition = true;
            }

            if (! $hasCondition) {
                $outer->whereRaw('1 = 0');
            }
        });

        return $query;
    }

    public function canViewStudent(User $user, Student $student): bool
    {
        if ($this->hasBroadStudentAccess($user)) {
            return true;
        }

        return $this->accessibleEnrollmentsQuery($user)
            ->where('student_id', $student->id)
            ->exists();
    }

    /**
     * Scope published results to the teacher's own assignments, matching the
     * result's enrollment and academic year snapshots (not the student's
     * current enrollment). This prevents a current-year teacher from reading
     * a different year's result for the same student.
     *
     * @param  Builder<StudentResult>  $query
     * @return Builder<StudentResult>
     */
    public function scopeStudentResultsToAssignments(Builder $query, User $user): Builder
    {
        if ($this->hasBroadStudentAccess($user)) {
            return $query;
        }

        $query->where(function (Builder $outer) use ($user): void {
            // Class Teacher of the classroom recorded on the result, in that exact year.
            $outer->whereExists(function ($sub) use ($user): void {
                $sub->selectRaw(1)
                    ->from('enrollments')
                    ->join('classrooms', 'classrooms.id', '=', 'enrollments.classroom_id')
                    ->whereColumn('enrollments.id', 'student_results.enrollment_id')
                    ->whereColumn('enrollments.academic_year_id', 'student_results.academic_year_id')
                    ->whereColumn('classrooms.id', 'student_results.classroom_id')
                    ->where('classrooms.class_teacher_id', $user->id);
            });

            // Active Teaching Assignment for that classroom/year, honoring academic groups.
            foreach ($this->activeTeachingAssignments($user) as $assignment) {
                $groupValue = $assignment->academicSubject?->academic_group?->value;

                $outer->orWhereExists(function ($sub) use ($assignment, $groupValue): void {
                    $sub->selectRaw(1)
                        ->from('enrollments')
                        ->whereColumn('enrollments.id', 'student_results.enrollment_id')
                        ->whereColumn('enrollments.academic_year_id', 'student_results.academic_year_id')
                        ->whereColumn('enrollments.classroom_id', 'student_results.classroom_id')
                        ->where('enrollments.classroom_id', $assignment->classroom_id)
                        ->where('enrollments.academic_year_id', $assignment->academic_year_id);

                    if ($groupValue !== null) {
                        $sub->where('enrollments.academic_group', $groupValue);
                    }
                });
            }
        });

        return $query;
    }

    public function canViewStudentResult(User $user, StudentResult $studentResult): bool
    {
        return $this->scopeStudentResultsToAssignments(StudentResult::query(), $user)
            ->whereKey($studentResult->id)
            ->exists();
    }

    public function canTakeAttendanceForClassroom(User $user, Classroom $classroom): bool
    {
        if ($user->can('attendance.manage-all')) {
            return true;
        }

        return $classroom->class_teacher_id !== null
            && (int) $classroom->class_teacher_id === (int) $user->id;
    }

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

    private function hasBroadStudentAccess(User $user): bool
    {
        return $user->can('students.view')
            || $user->can('marks.manage-all')
            || $user->can('attendance.manage-all');
    }
}
