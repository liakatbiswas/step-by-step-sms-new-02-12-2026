<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassTeacherController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $classrooms = Classroom::query()
            ->with(['schoolClass', 'shift', 'section', 'classTeacher'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE),
            ])
            ->where('academic_year_id', $selectedYearId)
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();

        $teachers = User::query()
            ->role('teacher')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        return view('admin.class-teachers.index', compact(
            'academicYears',
            'selectedYearId',
            'classrooms',
            'teachers'
        ));
    }

    public function sync(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'assignments' => ['required', 'array'],
            'assignments.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $yearId = (int) $validated['academic_year_id'];
        $assignments = $validated['assignments'];

        $classrooms = Classroom::query()
            ->where('academic_year_id', $yearId)
            ->whereIn('id', array_map('intval', array_keys($assignments)))
            ->get()
            ->keyBy('id');

        $selectedTeacherIds = array_values(array_unique(array_filter(
            array_map(fn ($id) => ($id === null || $id === '') ? null : (int) $id, $assignments)
        )));

        $validTeacherIds = User::query()
            ->role('teacher')
            ->where('is_active', true)
            ->whereIn('id', $selectedTeacherIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $errors = [];
        foreach ($assignments as $rawClassroomId => $rawTeacherId) {
            $classroomId = (int) $rawClassroomId;

            if (! $classrooms->has($classroomId)) {
                $errors["assignments.{$classroomId}"] = __('Invalid classroom for the selected academic year.');

                continue;
            }

            if ($rawTeacherId !== null && $rawTeacherId !== '' && ! in_array((int) $rawTeacherId, $validTeacherIds, true)) {
                $errors["assignments.{$classroomId}"] = __('Selected user must be an active Teacher.');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $updatedCount = 0;

        DB::transaction(function () use ($assignments, $classrooms, &$updatedCount): void {
            foreach ($assignments as $rawClassroomId => $rawTeacherId) {
                $classroom = $classrooms->get((int) $rawClassroomId);
                if (! $classroom) {
                    continue;
                }

                $newTeacherId = ($rawTeacherId === null || $rawTeacherId === '') ? null : (int) $rawTeacherId;

                if ((int) $classroom->class_teacher_id !== $newTeacherId) {
                    $classroom->update(['class_teacher_id' => $newTeacherId]);
                    $updatedCount++;
                }
            }
        });

        return redirect()
            ->route('admin.class-teachers.index', ['academic_year_id' => $yearId])
            ->with('status', __('Class teacher assignments updated (:count changed).', ['count' => $updatedCount]));
    }
}
