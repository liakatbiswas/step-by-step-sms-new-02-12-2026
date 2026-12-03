<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicGroup;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $baseQuery = $this->buildQuery($filters);

        $totalMatched = (clone $baseQuery)->count();
        $studyingCount = (clone $baseQuery)->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Studying))->count();
        $leftCount = (clone $baseQuery)->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Left))->count();
        $completedCount = (clone $baseQuery)->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Completed))->count();

        $enrollments = $baseQuery
            ->with([
                'student.parents',
                'student.guardians.user',
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
            ])
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports.students', [
            'enrollments' => $enrollments,
            'filters' => $filters,
            'academicYears' => AcademicYear::query()->orderByDesc('year')->get(),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('numeric_value')->get(),
            'shifts' => Shift::query()->where('is_active', true)->orderBy('id')->get(),
            'classrooms' => $this->loadClassroomsForFilter($filters),
            'academicGroups' => AcademicGroup::cases(),
            'statuses' => StudentStatus::cases(),
            'summary' => [
                'total' => $totalMatched,
                'studying' => $studyingCount,
                'left' => $leftCount,
                'completed' => $completedCount,
            ],
        ]);
    }

    public function print(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $enrollments = $this->buildQuery($filters)
            ->with([
                'student.parents',
                'student.guardians.user',
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
            ])
            ->get();

        return view('admin.reports.students-print', [
            'enrollments' => $enrollments,
            'filters' => $filters,
            'selectedYear' => $filters['academic_year_id'] ? AcademicYear::query()->find($filters['academic_year_id']) : null,
            'selectedClass' => $filters['school_class_id'] ? SchoolClass::query()->find($filters['school_class_id']) : null,
            'selectedShift' => $filters['shift_id'] ? Shift::query()->find($filters['shift_id']) : null,
            'selectedClassroom' => $filters['classroom_id']
                ? Classroom::query()->with(['schoolClass', 'shift', 'section'])->find($filters['classroom_id'])
                : null,
            'generatedAt' => now()->timezone('Asia/Dhaka'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->resolveFilters($request);

        $enrollments = $this->buildQuery($filters)
            ->with([
                'student.parents',
                'student.guardians.user',
                'academicYear',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
            ])
            ->get();

        $filename = 'NGHS-Student-Report-'.now()->timezone('Asia/Dhaka')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($enrollments) {
            $handle = fopen('php://output', 'w');

            // Write UTF-8 BOM so Bengali characters render cleanly in Microsoft Excel on Windows
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Student ID',
                'Academic Year',
                'Class',
                'Shift',
                'Section',
                'Academic Group',
                'Class Roll',
                'Student Name (EN)',
                'Student Name (BN)',
                "Father's Name (EN)",
                "Father's Name (BN)",
                "Mother's Name (EN)",
                "Mother's Name (BN)",
                'Primary Guardian Phone',
                'Status',
            ]);

            foreach ($enrollments as $enrollment) {
                $student = $enrollment->student;
                $parents = $student?->parents;
                $guardianPhone = $this->resolvePrimaryGuardianPhone($enrollment);

                fputcsv($handle, array_map([$this, 'neutralizeCsvCell'], [
                    $student?->student_id ?? '',
                    $enrollment->academicYear?->academic_year_name ?? '',
                    $enrollment->classroom?->schoolClass?->school_class_name ?? '',
                    $enrollment->classroom?->shift?->shift_name ?? '',
                    $enrollment->classroom?->section?->section_name ?? '',
                    $enrollment->academic_group?->label() ?? '',
                    $enrollment->class_roll ?? '',
                    $student?->student_name_en ?? '',
                    $student?->student_name_bn ?? '',
                    $parents?->father_name_en ?? '',
                    $parents?->father_name_bn ?? '',
                    $parents?->mother_name_en ?? '',
                    $parents?->mother_name_bn ?? '',
                    $guardianPhone,
                    $student?->status?->label() ?? '',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{
     *     academic_year_id: ?int,
     *     school_class_id: ?int,
     *     shift_id: ?int,
     *     classroom_id: ?int,
     *     academic_group: string,
     *     status: string,
     *     search: string
     * }
     */
    private function resolveFilters(Request $request): array
    {
        $academicYearId = $request->has('academic_year_id')
            ? ($request->integer('academic_year_id') ?: null)
            : (AcademicYear::query()->where('is_current', true)->value('id')
                ?? AcademicYear::query()->orderByDesc('year')->value('id'));

        $status = $request->has('status')
            ? trim((string) $request->string('status'))
            : StudentStatus::Studying->value;

        return [
            'academic_year_id' => $academicYearId,
            'school_class_id' => $request->integer('school_class_id') ?: null,
            'shift_id' => $request->integer('shift_id') ?: null,
            'classroom_id' => $request->integer('classroom_id') ?: null,
            'academic_group' => trim((string) $request->string('academic_group')),
            'status' => $status,
            'search' => trim((string) $request->string('search')),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildQuery(array $filters): Builder
    {
        $query = Enrollment::query()
            ->join('classrooms', 'enrollments.classroom_id', '=', 'classrooms.id')
            ->join('school_classes', 'classrooms.school_class_id', '=', 'school_classes.id')
            ->select('enrollments.*')
            ->orderBy('school_classes.numeric_value')
            ->orderBy('classrooms.shift_id')
            ->orderBy('classrooms.section_id')
            ->orderBy('enrollments.class_roll');

        if ($filters['academic_year_id']) {
            $query->where('enrollments.academic_year_id', $filters['academic_year_id']);
        }

        if ($filters['school_class_id']) {
            $query->where('classrooms.school_class_id', $filters['school_class_id']);
        }

        if ($filters['shift_id']) {
            $query->where('classrooms.shift_id', $filters['shift_id']);
        }

        if ($filters['classroom_id']) {
            $query->where('enrollments.classroom_id', $filters['classroom_id']);
        }

        if ($filters['academic_group'] !== '' && AcademicGroup::tryFrom($filters['academic_group'])) {
            $query->where('enrollments.academic_group', $filters['academic_group']);
        }

        if ($filters['status'] !== '' && $filters['status'] !== 'all' && StudentStatus::tryFrom($filters['status'])) {
            $query->whereHas('student', fn ($sq) => $sq->where('status', $filters['status']));
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->whereHas('student', function ($sq) use ($search) {
                $sq->where('student_id', 'like', "%{$search}%")
                    ->orWhere('student_name_en', 'like', "%{$search}%")
                    ->orWhere('student_name_bn', 'like', "%{$search}%")
                    ->orWhereHas('parents', function ($pq) use ($search) {
                        $pq->where('father_name_en', 'like', "%{$search}%")
                            ->orWhere('father_name_bn', 'like', "%{$search}%")
                            ->orWhere('mother_name_en', 'like', "%{$search}%")
                            ->orWhere('mother_name_bn', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function loadClassroomsForFilter(array $filters)
    {
        $query = Classroom::query()
            ->with(['schoolClass', 'shift', 'section'])
            ->orderBy('school_class_id')
            ->orderBy('shift_id')
            ->orderBy('section_id');

        if ($filters['academic_year_id']) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        if ($filters['school_class_id']) {
            $query->where('school_class_id', $filters['school_class_id']);
        }

        return $query->get();
    }

    private function resolvePrimaryGuardianPhone(Enrollment $enrollment): string
    {
        $guardians = $enrollment->student?->guardians;
        if (! $guardians || $guardians->isEmpty()) {
            return '';
        }

        $primary = $guardians
            ->sortByDesc(fn ($g) => (bool) ($g->pivot->is_primary ?? false))
            ->first();

        return (string) ($primary?->user?->verified_phone ?? $primary?->user?->phone ?? '');
    }

    /**
     * Guard exported CSV values against Excel formula injection.
     */
    private function neutralizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }
}
