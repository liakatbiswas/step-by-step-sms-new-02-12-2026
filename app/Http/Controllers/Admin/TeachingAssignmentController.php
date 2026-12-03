<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeachingAssignmentRequest;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->where('academic_year_id', $selectedYearId)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $teachers = User::query()
            ->role('teacher')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        $selectedClassroomId = $request->integer('classroom_id') ?: null;
        $selectedTeacherId = $request->integer('teacher_user_id') ?: null;
        $status = (string) $request->string('status');

        $assignments = TeachingAssignment::query()
            ->with([
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'academicSubject.subject',
                'teacher',
            ])
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($selectedTeacherId, fn ($q) => $q->where('teacher_user_id', $selectedTeacherId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('classroom_id')
            ->orderBy('academic_subject_id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.teaching-assignments.index', compact(
            'assignments',
            'academicYears',
            'classrooms',
            'teachers',
            'selectedYearId',
            'selectedClassroomId',
            'selectedTeacherId',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->where('academic_year_id', $selectedYearId)
            ->where('is_active', true)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $academicSubjects = AcademicSubject::query()
            ->with('subject')
            ->where('academic_year_id', $selectedYearId)
            ->where('is_active', true)
            ->orderBy('school_class_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $teachers = User::query()
            ->role('teacher')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        $classroomClassMap = $classrooms->mapWithKeys(fn ($c) => [(string) $c->id => (int) $c->school_class_id]);

        $subjectsByClass = $academicSubjects
            ->groupBy('school_class_id')
            ->map(fn ($items) => $items->map(fn (AcademicSubject $as) => [
                'id' => $as->id,
                'code' => $as->subject?->subject_code,
                'name' => $as->subject?->displayName(),
                'group' => $as->groupLabel(),
            ])->values());

        return view('admin.teaching-assignments.create', compact(
            'academicYears',
            'selectedYearId',
            'classrooms',
            'teachers',
            'classroomClassMap',
            'subjectsByClass'
        ));
    }

    public function store(StoreTeachingAssignmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $subjectIds = array_values(array_unique(array_map('intval', $validated['academic_subject_ids'])));
        $created = 0;
        $reactivated = 0;

        DB::transaction(function () use ($validated, $subjectIds, $request, &$created, &$reactivated): void {
            foreach ($subjectIds as $academicSubjectId) {
                $existing = TeachingAssignment::query()
                    ->where('classroom_id', $validated['classroom_id'])
                    ->where('academic_subject_id', $academicSubjectId)
                    ->where('teacher_user_id', $validated['teacher_user_id'])
                    ->first();

                if ($existing) {
                    if (! $existing->is_active) {
                        $existing->update([
                            'is_active' => true,
                            'assigned_by' => $request->user()->id,
                        ]);
                        $reactivated++;
                    }

                    continue;
                }

                TeachingAssignment::create([
                    'academic_year_id' => $validated['academic_year_id'],
                    'classroom_id' => $validated['classroom_id'],
                    'academic_subject_id' => $academicSubjectId,
                    'teacher_user_id' => $validated['teacher_user_id'],
                    'is_active' => true,
                    'assigned_by' => $request->user()->id,
                ]);
                $created++;
            }
        });

        return redirect()
            ->route('admin.teaching-assignments.index', [
                'academic_year_id' => $validated['academic_year_id'],
                'classroom_id' => $validated['classroom_id'],
            ])
            ->with('status', __('Teaching assignments saved (:created created, :reactivated reactivated).', [
                'created' => $created,
                'reactivated' => $reactivated,
            ]));
    }

    public function toggleStatus(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $teachingAssignment->update([
            'is_active' => ! $teachingAssignment->is_active,
        ]);

        return back()->with('status', __('Teaching assignment status updated.'));
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $teachingAssignment->delete();

        return back()->with('status', __('Teaching assignment removed successfully.'));
    }
}
