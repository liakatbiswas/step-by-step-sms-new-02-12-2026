<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassroomRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'academic_year_id' => $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null,
            'school_class_id' => $request->filled('school_class_id') ? $request->integer('school_class_id') : null,
            'shift_id' => $request->filled('shift_id') ? $request->integer('shift_id') : null,
            'section_id' => $request->filled('section_id') ? $request->integer('section_id') : null,
        ];

        $classrooms = Classroom::query()
            ->select('classrooms.*')
            ->join('academic_years', 'academic_years.id', '=', 'classrooms.academic_year_id')
            ->join('school_classes', 'school_classes.id', '=', 'classrooms.school_class_id')
            ->join('shifts', 'shifts.id', '=', 'classrooms.shift_id')
            ->join('sections', 'sections.id', '=', 'classrooms.section_id')
            ->with(['academicYear', 'schoolClass', 'shift', 'section'])
            ->when($filters['academic_year_id'], fn ($q, $id) => $q->where('classrooms.academic_year_id', $id))
            ->when($filters['school_class_id'], fn ($q, $id) => $q->where('classrooms.school_class_id', $id))
            ->when($filters['shift_id'], fn ($q, $id) => $q->where('classrooms.shift_id', $id))
            ->when($filters['section_id'], fn ($q, $id) => $q->where('classrooms.section_id', $id))
            ->orderByDesc('academic_years.year')
            ->orderBy('school_classes.numeric_value')
            ->orderBy('shifts.shift_name')
            ->orderBy('sections.section_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.classrooms.index', [
            'classrooms' => $classrooms,
            'filters' => $filters,
            'academicYears' => AcademicYear::query()->ordered()->get(),
            'schoolClasses' => SchoolClass::query()->ordered()->get(),
            'shifts' => Shift::query()->ordered()->get(),
            'sections' => Section::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        $currentAcademicYearId = AcademicYear::query()->current()->value('id');

        return view('admin.classrooms.create', [
            'classroom' => new Classroom([
                'academic_year_id' => $currentAcademicYearId,
                'capacity' => 60,
                'is_active' => true,
            ]),
            'academicYears' => AcademicYear::query()->active()->ordered()->get(),
            'schoolClasses' => SchoolClass::query()->active()->ordered()->get(),
            'shifts' => Shift::query()->active()->ordered()->get(),
            'sections' => Section::query()->active()->ordered()->get(),
        ]);
    }

    public function store(ClassroomRequest $request): RedirectResponse
    {
        Classroom::create($request->validated());

        return redirect()
            ->route('admin.classrooms.index')
            ->with('status', __('Classroom created successfully.'));
    }

    public function edit(Classroom $classroom): View
    {
        return view('admin.classrooms.edit', [
            'classroom' => $classroom,
            'academicYears' => AcademicYear::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $classroom->academic_year_id))
                ->ordered()
                ->get(),
            'schoolClasses' => SchoolClass::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $classroom->school_class_id))
                ->ordered()
                ->get(),
            'shifts' => Shift::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $classroom->shift_id))
                ->ordered()
                ->get(),
            'sections' => Section::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $classroom->section_id))
                ->ordered()
                ->get(),
        ]);
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($request->validated());

        return redirect()
            ->route('admin.classrooms.index')
            ->with('status', __('Classroom updated successfully.'));
    }

    public function toggleStatus(Classroom $classroom): RedirectResponse
    {
        $classroom->update([
            'is_active' => ! $classroom->is_active,
        ]);

        return redirect()
            ->route('admin.classrooms.index')
            ->with('status', __('Classroom status updated successfully.'));
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        try {
            $classroom->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.classrooms.index')
                ->with('error', __('This classroom cannot be deleted because it is already in use.'));
        }

        return redirect()
            ->route('admin.classrooms.index')
            ->with('status', __('Classroom deleted successfully.'));
    }
}
