<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'academic_year_id' => $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null,
            'school_class_id' => $request->filled('school_class_id') ? $request->integer('school_class_id') : null,
            'shift_id' => $request->filled('shift_id') ? $request->integer('shift_id') : null,
            'section_id' => $request->filled('section_id') ? $request->integer('section_id') : null,
            'status' => trim((string) $request->string('status')),
        ];

        $students = Student::query()
            ->with([
                'user',
                'admissionSchoolClass',
                'activeEnrollment.academicYear',
                'activeEnrollment.classroom.schoolClass',
                'activeEnrollment.classroom.shift',
                'activeEnrollment.classroom.section',
            ])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $term = $filters['search'];
                $query->where(function ($sub) use ($term) {
                    $sub->where('student_id', 'like', "%{$term}%")
                        ->orWhere('student_name_en', 'like', "%{$term}%")
                        ->orWhere('student_name_bn', 'like', "%{$term}%");
                });
            })
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when(
                $filters['academic_year_id'] || $filters['school_class_id'] || $filters['shift_id'] || $filters['section_id'],
                function ($query) use ($filters) {
                    $query->whereHas('activeEnrollment', function ($enrollmentQuery) use ($filters) {
                        $enrollmentQuery
                            ->when($filters['academic_year_id'], fn ($q, $id) => $q->where('academic_year_id', $id))
                            ->whereHas('classroom', function ($classroomQuery) use ($filters) {
                                $classroomQuery
                                    ->when($filters['school_class_id'], fn ($q, $id) => $q->where('school_class_id', $id))
                                    ->when($filters['shift_id'], fn ($q, $id) => $q->where('shift_id', $id))
                                    ->when($filters['section_id'], fn ($q, $id) => $q->where('section_id', $id));
                            });
                    });
                }
            )
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'filters' => $filters,
            'academicYears' => AcademicYear::query()->ordered()->get(),
            'schoolClasses' => SchoolClass::query()->ordered()->get(),
            'shifts' => Shift::query()->ordered()->get(),
            'sections' => Section::query()->ordered()->get(),
            'statuses' => StudentStatus::options(),
        ]);
    }

    public function show(Student $student): Response
    {
        $student->load([
            'user',
            'admissionSchoolClass',
            'admissionApplication',
            'parents',
            'guardians.user',
            'enrollments' => fn ($q) => $q->with([
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'capacityOverrideBy',
                'fourthSubject.academicSubject.subject',
            ])->latest('id'),
            'enrollmentHistories' => fn ($q) => $q->with([
                'academicYear',
                'fromClassroom.schoolClass',
                'fromClassroom.shift',
                'fromClassroom.section',
                'toClassroom.schoolClass',
                'toClassroom.shift',
                'toClassroom.section',
                'performer',
            ])->latest('id'),
        ]);

        $currentEnrollment = $student->enrollments->firstWhere('status', Enrollment::STATUS_ACTIVE);

        $response = response()->view('admin.students.show', [
            'student' => $student,
            'currentEnrollment' => $currentEnrollment,
        ]);

        if (session()->has('temporary_credentials') || session()->has('guardian_temporary_credentials')) {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
