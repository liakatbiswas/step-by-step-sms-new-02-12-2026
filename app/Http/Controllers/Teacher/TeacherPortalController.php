<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\TeacherScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope
    ) {}

    public function assignments(Request $request): View
    {
        $user = $request->user();
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classTeacherClassrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section', 'academicYear'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE),
            ])
            ->where('class_teacher_id', $user->id)
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $teachingAssignments = $this->teacherScope->activeTeachingAssignments($user, $selectedYearId);

        return view('teacher.assignments.index', compact(
            'academicYears',
            'selectedYearId',
            'classTeacherClassrooms',
            'teachingAssignments'
        ));
    }

    public function students(Request $request): View
    {
        $user = $request->user();
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $accessibleClassroomIds = $this->teacherScope->accessibleClassroomIds($user, $selectedYearId);

        $classrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->whereIn('id', $accessibleClassroomIds)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $selectedClassroomId = $request->integer('classroom_id') ?: null;

        // Enforce backend scope when a classroom_id is manually injected in the URL.
        if ($selectedClassroomId !== null && ! in_array($selectedClassroomId, $accessibleClassroomIds, true)) {
            abort(403, __('You are not assigned to the requested classroom.'));
        }

        $search = trim((string) $request->string('search'));

        $enrollments = $this->teacherScope
            ->accessibleEnrollmentsQuery($user, $selectedYearId)
            ->with([
                'student',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'fourthSubject.academicSubject.subject',
            ])
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('class_roll', $search)
                        ->orWhereHas('student', function ($sq) use ($search): void {
                            $sq->where('student_id', 'like', "%{$search}%")
                                ->orWhere('student_name_en', 'like', "%{$search}%")
                                ->orWhere('student_name_bn', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('classroom_id')
            ->orderBy('class_roll')
            ->paginate(30)
            ->withQueryString();

        return view('teacher.students.index', compact(
            'academicYears',
            'selectedYearId',
            'classrooms',
            'selectedClassroomId',
            'search',
            'enrollments'
        ));
    }

    public function showStudent(Request $request, Student $student): View
    {
        $user = $request->user();

        if (! $this->teacherScope->canViewStudent($user, $student)) {
            abort(403, __('You do not have permission to view this student.'));
        }

        $hasBroadAccess = $user->can('students.view')
            || $user->can('marks.manage-all')
            || $user->can('attendance.manage-all');

        $accessibleClassroomIds = $this->teacherScope->accessibleClassroomIds($user);

        $student->load([
            'parents',
            'guardians.user',
            'enrollments' => function ($query) use ($hasBroadAccess, $accessibleClassroomIds): void {
                if (! $hasBroadAccess) {
                    $query->whereIn('classroom_id', $accessibleClassroomIds);
                }
                $query->with([
                    'academicYear',
                    'classroom.schoolClass',
                    'classroom.shift',
                    'classroom.section',
                    'fourthSubject.academicSubject.subject',
                ])->orderByDesc('academic_year_id');
            },
        ]);

        return view('teacher.students.show', compact('student'));
    }
}
