<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicSubjectRequest;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicSubjectController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->orderBy('numeric_value')->get();
        $groups = AcademicGroup::cases();

        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);
        $selectedClassId = $request->integer('school_class_id') ?: null;
        $selectedGroup = (string) $request->string('academic_group');

        $academicSubjects = AcademicSubject::query()
            ->with(['academicYear', 'schoolClass', 'subject'])
            ->withCount('studentFourthSubjects')
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->when($selectedGroup === 'common', fn ($q) => $q->whereNull('academic_group'))
            ->when(
                $selectedGroup !== '' && $selectedGroup !== 'common',
                fn ($q) => $q->where('academic_group', $selectedGroup)
            )
            ->orderBy('school_class_id')
            ->orderBy('academic_group_key')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.academic-subjects.index', compact(
            'academicSubjects',
            'academicYears',
            'schoolClasses',
            'groups',
            'selectedYearId',
            'selectedClassId',
            'selectedGroup'
        ));
    }

    public function create(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->where('is_active', true)->orderBy('numeric_value')->get();
        $subjects = Subject::query()->active()->ordered()->get();
        $groups = AcademicGroup::cases();

        $defaultYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);
        $defaultClassId = $request->integer('school_class_id') ?: null;

        return view('admin.academic-subjects.create', compact(
            'academicYears',
            'schoolClasses',
            'subjects',
            'groups',
            'defaultYearId',
            'defaultClassId'
        ));
    }

    public function store(AcademicSubjectRequest $request): RedirectResponse
    {
        $academicSubject = AcademicSubject::create($request->validated());

        return redirect()
            ->route('admin.academic-subjects.index', [
                'academic_year_id' => $academicSubject->academic_year_id,
                'school_class_id' => $academicSubject->school_class_id,
            ])
            ->with('status', __('Academic subject assigned successfully.'));
    }

    public function edit(AcademicSubject $academicSubject): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->orderBy('numeric_value')->get();
        $subjects = Subject::query()->ordered()->get();
        $groups = AcademicGroup::cases();

        return view('admin.academic-subjects.edit', compact(
            'academicSubject',
            'academicYears',
            'schoolClasses',
            'subjects',
            'groups'
        ));
    }

    public function update(AcademicSubjectRequest $request, AcademicSubject $academicSubject): RedirectResponse
    {
        $academicSubject->update($request->validated());

        return redirect()
            ->route('admin.academic-subjects.index', [
                'academic_year_id' => $academicSubject->academic_year_id,
                'school_class_id' => $academicSubject->school_class_id,
            ])
            ->with('status', __('Academic subject updated successfully.'));
    }

    public function destroy(AcademicSubject $academicSubject): RedirectResponse
    {
        if ($academicSubject->studentFourthSubjects()->exists()) {
            return back()->with('error', __('Cannot delete this academic subject because it is assigned as a fourth subject to students.'));
        }

        if ($academicSubject->examSubjects()->exists()) {
            return back()->with('error', __('Cannot delete this academic subject because it is configured in one or more exams.'));
        }

        if ($academicSubject->teachingAssignments()->exists()) {
            return back()->with('error', __('Cannot delete this academic subject because it has teaching assignments.'));
        }

        $yearId = $academicSubject->academic_year_id;
        $classId = $academicSubject->school_class_id;

        $academicSubject->delete();

        return redirect()
            ->route('admin.academic-subjects.index', [
                'academic_year_id' => $yearId,
                'school_class_id' => $classId,
            ])
            ->with('status', __('Academic subject removed successfully.'));
    }
}
