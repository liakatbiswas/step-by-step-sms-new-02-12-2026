<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academics\SyncClassroomFourthSubjectsAction;
use App\Enums\AcademicGroup;
use App\Http\Controllers\Controller;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FourthSubjectController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();

        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->where('academic_year_id', $selectedYearId)
            ->whereHas('schoolClass', fn ($q) => $q->where('has_group', true))
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $selectedClassroomId = $request->integer('classroom_id') ?: $classrooms->first()?->id;
        $selectedGroup = (string) $request->string('academic_group');
        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId);
        $groups = AcademicGroup::cases();

        $enrollments = collect();
        $eligibleSubjects = collect();

        if ($selectedClassroom) {
            $enrollments = Enrollment::query()
                ->with(['student', 'fourthSubject.academicSubject.subject'])
                ->where('academic_year_id', $selectedYearId)
                ->where('classroom_id', $selectedClassroom->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->when($selectedGroup !== '', fn ($q) => $q->where('academic_group', $selectedGroup))
                ->orderBy('class_roll')
                ->get();

            $eligibleSubjects = AcademicSubject::query()
                ->with('subject')
                ->where('academic_year_id', $selectedClassroom->academic_year_id)
                ->where('school_class_id', $selectedClassroom->school_class_id)
                ->where('is_active', true)
                ->where('is_fourth_subject_eligible', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return view('admin.fourth-subjects.index', compact(
            'academicYears',
            'classrooms',
            'groups',
            'selectedYearId',
            'selectedClassroomId',
            'selectedClassroom',
            'selectedGroup',
            'enrollments',
            'eligibleSubjects'
        ));
    }

    public function sync(Request $request, SyncClassroomFourthSubjectsAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'academic_group' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:255'],
            'selections' => ['required', 'array'],
            'selections.*' => ['nullable', 'integer', 'exists:academic_subjects,id'],
        ]);

        $classroom = Classroom::with('schoolClass')->findOrFail($validated['classroom_id']);

        $result = $action->execute(
            classroom: $classroom,
            selections: $validated['selections'],
            actor: $request->user(),
            note: $validated['note'] ?? null,
        );

        return redirect()
            ->route('admin.fourth-subjects.index', array_filter([
                'academic_year_id' => $classroom->academic_year_id,
                'classroom_id' => $classroom->id,
                'academic_group' => $validated['academic_group'] ?? null,
            ]))
            ->with('status', __('Fourth subject assignments updated (:saved saved, :cleared cleared).', [
                'saved' => $result['saved'],
                'cleared' => $result['cleared'],
            ]));
    }
}
