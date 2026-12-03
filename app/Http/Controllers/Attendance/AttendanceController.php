<?php

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\CorrectAttendanceAction;
use App\Actions\Attendance\RecordClassroomAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayDhaka = now('Asia/Dhaka')->toDateString();

        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $canManageAll = $user->can('attendance.manage-all');
        $canCorrect = $user->can('attendance.correct');

        $classroomsQuery = Classroom::query()
            ->with(['schoolClass', 'shift', 'section', 'classTeacher'])
            ->where('academic_year_id', $selectedYearId)
            ->where('is_active', true)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id');

        if (! $canManageAll) {
            $classroomsQuery->where('class_teacher_id', $user->id);
        }

        $classrooms = $classroomsQuery->get();

        $selectedClassroomId = $request->integer('classroom_id') ?: $classrooms->first()?->id;

        if ($selectedClassroomId && ! $classrooms->contains('id', $selectedClassroomId)) {
            abort(403, __('You are not authorized to take attendance for this classroom.'));
        }

        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId);

        $attendanceDate = (string) $request->string('attendance_date', $todayDhaka);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate) || $attendanceDate > $todayDhaka) {
            $attendanceDate = $todayDhaka;
        }

        $enrollments = collect();
        $attendancesByStudent = collect();
        $historicalAttendances = collect();
        $statuses = AttendanceStatus::cases();

        $summary = [
            'total' => 0,
            'present' => 0,
            'absent' => 0,
            'approved_leave' => 0,
            'unrecorded' => 0,
        ];

        if ($selectedClassroom) {
            $enrollments = Enrollment::query()
                ->with(['student'])
                ->where('academic_year_id', $selectedClassroom->academic_year_id)
                ->where('classroom_id', $selectedClassroom->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Studying->value))
                ->orderBy('class_roll')
                ->get();

            $activeStudentIds = $enrollments->pluck('student_id')->all();

            // Fetch all attendances for these students on this date (even if recorded before a transfer)
            $attendancesByStudent = Attendance::query()
                ->with(['recordedBy', 'lastCorrectedBy', 'classroom.schoolClass', 'classroom.shift', 'classroom.section'])
                ->where('attendance_date', $attendanceDate)
                ->whereIn('student_id', $activeStudentIds)
                ->get()
                ->keyBy('student_id');

            // Preserve historical records taken in this classroom for students who later transferred or left
            $historicalAttendances = Attendance::query()
                ->with(['student', 'recordedBy', 'lastCorrectedBy'])
                ->where('classroom_id', $selectedClassroom->id)
                ->where('attendance_date', $attendanceDate)
                ->when($activeStudentIds !== [], fn ($q) => $q->whereNotIn('student_id', $activeStudentIds))
                ->orderBy('id')
                ->get();

            $summary['total'] = $enrollments->count();

            foreach ($enrollments as $enrollment) {
                $record = $attendancesByStudent->get($enrollment->student_id);
                if (! $record) {
                    $summary['unrecorded']++;
                } elseif ($record->status === AttendanceStatus::Present) {
                    $summary['present']++;
                } elseif ($record->status === AttendanceStatus::Absent) {
                    $summary['absent']++;
                } elseif ($record->status === AttendanceStatus::ApprovedLeave) {
                    $summary['approved_leave']++;
                }
            }
        }

        return view('attendance.index', compact(
            'academicYears',
            'selectedYearId',
            'classrooms',
            'selectedClassroomId',
            'selectedClassroom',
            'attendanceDate',
            'todayDhaka',
            'enrollments',
            'attendancesByStudent',
            'historicalAttendances',
            'statuses',
            'summary',
            'canCorrect'
        ));
    }

    public function record(Request $request, RecordClassroomAttendanceAction $action): RedirectResponse
    {
        $todayDhaka = now('Asia/Dhaka')->toDateString();

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d', "before_or_equal:{$todayDhaka}"],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.status' => ['nullable', Rule::enum(AttendanceStatus::class)],
            'entries.*.remark' => ['nullable', 'string', 'max:255'],
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);

        if (! $this->teacherScope->canTakeAttendanceForClassroom($request->user(), $classroom)) {
            abort(403, __('You are not authorized to take attendance for this classroom.'));
        }

        $result = $action->execute(
            classroom: $classroom,
            attendanceDate: $validated['attendance_date'],
            entries: $validated['entries'],
            actor: $request->user()
        );

        $message = __('Attendance saved (:recorded recorded).', ['recorded' => $result['recorded']]);

        if ($result['skipped_existing'] > 0) {
            $message .= ' '.__(':skipped already-recorded entries were left unchanged.', [
                'skipped' => $result['skipped_existing'],
            ]);
        }

        return redirect()
            ->route('attendance.index', [
                'academic_year_id' => $classroom->academic_year_id,
                'classroom_id' => $classroom->id,
                'attendance_date' => $validated['attendance_date'],
            ])
            ->with('status', $message);
    }

    public function correct(Request $request, Attendance $attendance, CorrectAttendanceAction $action): RedirectResponse
    {
        $user = $request->user();

        if (! $user->can('attendance.correct')) {
            abort(403);
        }

        $attendance->loadMissing('classroom');

        // Restrict non-manage-all teachers to their own Class Teacher classrooms
        if (! $user->can('attendance.manage-all') && ! $this->teacherScope->canTakeAttendanceForClassroom($user, $attendance->classroom)) {
            abort(403, __('You are not authorized to correct attendance for this classroom.'));
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'remark' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $action->execute(
            attendance: $attendance,
            newStatus: AttendanceStatus::from($validated['status']),
            newRemark: $validated['remark'] ?? null,
            reason: $validated['reason'],
            actor: $user
        );

        return redirect()
            ->route('attendance.index', [
                'academic_year_id' => $attendance->academic_year_id,
                'classroom_id' => $attendance->classroom_id,
                'attendance_date' => $attendance->attendance_date->toDateString(),
            ])
            ->with('status', __('Attendance corrected and logged successfully.'));
    }

    public function logs(Request $request): View
    {
        $user = $request->user();
        $canManageAll = $user->can('attendance.manage-all');

        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classroomsQuery = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->where('academic_year_id', $selectedYearId)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id');

        if (! $canManageAll) {
            $classroomsQuery->where('class_teacher_id', $user->id);
        }

        $classrooms = $classroomsQuery->get();
        $allowedClassroomIds = $classrooms->pluck('id')->all();

        $selectedClassroomId = $request->integer('classroom_id') ?: null;
        if ($selectedClassroomId && ! $canManageAll && ! in_array($selectedClassroomId, $allowedClassroomIds, true)) {
            abort(403);
        }

        $fromDate = (string) $request->string('from_date');
        $toDate = (string) $request->string('to_date');
        $search = trim((string) $request->string('search'));

        $logs = AttendanceLog::query()
            ->with([
                'student',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'correctedBy',
            ])
            ->whereHas('classroom', fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when(! $canManageAll, fn ($q) => $q->whereIn('classroom_id', $allowedClassroomIds))
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($fromDate !== '', fn ($q) => $q->whereDate('attendance_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('attendance_date', '<=', $toDate))
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('student', function ($sq) use ($search): void {
                    $sq->where('student_id', 'like', "%{$search}%")
                        ->orWhere('student_name_en', 'like', "%{$search}%")
                        ->orWhere('student_name_bn', 'like', "%{$search}%");
                });
            })
            ->latest('corrected_at')
            ->paginate(25)
            ->withQueryString();

        return view('attendance.logs', compact(
            'academicYears',
            'selectedYearId',
            'classrooms',
            'selectedClassroomId',
            'fromDate',
            'toDate',
            'search',
            'logs'
        ));
    }
}
