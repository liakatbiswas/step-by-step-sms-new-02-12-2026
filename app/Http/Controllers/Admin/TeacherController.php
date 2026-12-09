<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    /**
     * Directory of accounts holding the Teacher role, with their current
     * class-teacher and subject-assignment workload at a glance.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');
        $status = in_array($status, ['active', 'inactive'], true) ? $status : 'all';

        $teachers = User::query()
            ->role('teacher')
            ->withCount([
                'teachingAssignments as active_assignments_count' => fn ($q) => $q->where('is_active', true),
                'classTeacherClassrooms as class_teacher_classrooms_count',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Profile and current-year assignment detail for a single Teacher account.
     */
    public function show(Request $request, User $teacher): View
    {
        abort_unless($teacher->hasRole('teacher'), 404, __('Teacher not found.'));

        $teacher->loadCount([
            'teachingAssignments as active_assignments_count' => fn ($q) => $q->where('is_active', true),
            'classTeacherClassrooms as class_teacher_classrooms_count',
        ]);

        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classTeacherClassrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section', 'academicYear'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE),
            ])
            ->where('class_teacher_id', $teacher->id)
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $teachingAssignments = TeachingAssignment::query()
            ->with([
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'academicSubject.subject',
                'assignedBy',
            ])
            ->where('teacher_user_id', $teacher->id)
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderByDesc('is_active')
            ->orderBy('classroom_id')
            ->orderBy('academic_subject_id')
            ->get();

        return view('admin.teachers.show', compact(
            'teacher',
            'academicYears',
            'selectedYearId',
            'classTeacherClassrooms',
            'teachingAssignments'
        ));
    }
}
