<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ResultPublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentResult;
use App\Services\TeacherScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublishedResultController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope
    ) {}

    public function studentIndex(Request $request): View
    {
        $student = Student::where('user_id', $request->user()->id)->first();

        $results = $student
            ? StudentResult::query()
                ->with(['publication.resultScheme', 'academicYear', 'schoolClass', 'shift', 'classroom.section', 'student'])
                ->where('student_id', $student->id)
                ->whereHas('publication', fn ($q) => $q->where('status', ResultPublicationStatus::Published->value))
                ->orderByDesc('academic_year_id')
                ->latest('id')
                ->paginate(20)
            : collect();

        return view('portal.results.index', [
            'pageTitle' => __('My Published Results'),
            'pageSubtitle' => __('View your official published examination results.'),
            'results' => $results,
            'detailRouteName' => 'student.results.show',
            'wards' => collect(),
            'selectedStudentId' => null,
            'filterRoute' => route('student.results.index'),
        ]);
    }

    public function studentShow(Request $request, StudentResult $studentResult): View
    {
        $student = Student::where('user_id', $request->user()->id)->firstOrFail();

        $studentResult->loadMissing('publication');

        if (
            (int) $studentResult->student_id !== (int) $student->id
            || ! $studentResult->publication?->isPublished()
        ) {
            abort(403);
        }

        return $this->renderPortalDetail($studentResult, route('student.results.index'));
    }

    public function guardianIndex(Request $request): View
    {
        $guardian = Guardian::where('user_id', $request->user()->id)
            ->with('students')
            ->first();

        $wards = $guardian ? $guardian->students : collect();
        $wardIds = $wards->pluck('id')->all();
        $selectedStudentId = $request->integer('student_id') ?: null;

        if ($selectedStudentId !== null && ! in_array($selectedStudentId, $wardIds, true)) {
            abort(403);
        }

        $results = $wardIds !== []
            ? StudentResult::query()
                ->with(['publication.resultScheme', 'academicYear', 'schoolClass', 'shift', 'classroom.section', 'student'])
                ->whereIn('student_id', $selectedStudentId ? [$selectedStudentId] : $wardIds)
                ->whereHas('publication', fn ($q) => $q->where('status', ResultPublicationStatus::Published->value))
                ->orderByDesc('academic_year_id')
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : collect();

        return view('portal.results.index', [
            'pageTitle' => __('Ward Published Results'),
            'pageSubtitle' => __('View published examination results of your linked student(s).'),
            'results' => $results,
            'detailRouteName' => 'guardian.results.show',
            'wards' => $wards,
            'selectedStudentId' => $selectedStudentId,
            'filterRoute' => route('guardian.results.index'),
        ]);
    }

    public function guardianShow(Request $request, StudentResult $studentResult): View
    {
        $guardian = Guardian::where('user_id', $request->user()->id)->firstOrFail();
        $wardIds = $guardian->students()->pluck('students.id')->map(fn ($id) => (int) $id)->all();

        $studentResult->loadMissing('publication');

        if (
            ! in_array((int) $studentResult->student_id, $wardIds, true)
            || ! $studentResult->publication?->isPublished()
        ) {
            abort(403);
        }

        return $this->renderPortalDetail($studentResult, route('guardian.results.index'));
    }

    public function teacherIndex(Request $request): View
    {
        $user = $request->user();

        // Use the same snapshot-based scope as the detail action so a promoted,
        // transferred or left student does not lose results from the index but
        // remain reachable by direct URL (or vice versa).
        $results = $this->teacherScope
            ->scopeStudentResultsToAssignments(
                StudentResult::query()
                    ->whereHas('publication', fn ($q) => $q->where('status', ResultPublicationStatus::Published->value)),
                $user
            )
            ->with(['publication.resultScheme', 'academicYear', 'schoolClass', 'shift', 'classroom.section', 'student'])
            ->orderByDesc('academic_year_id')
            ->orderBy('school_class_id')
            ->orderBy('class_roll_snapshot')
            ->paginate(30)
            ->withQueryString();

        return view('portal.results.index', [
            'pageTitle' => __('Published Results (My Students)'),
            'pageSubtitle' => __('Published results scoped to your assigned classrooms and subjects.'),
            'results' => $results,
            'detailRouteName' => 'teacher.results.show',
            'wards' => collect(),
            'selectedStudentId' => null,
            'filterRoute' => route('teacher.results.index'),
        ]);
    }

    public function teacherShow(Request $request, StudentResult $studentResult): View
    {
        $studentResult->loadMissing(['publication', 'student']);

        if (
            ! $studentResult->publication?->isPublished()
            || ! $this->teacherScope->canViewStudentResult($request->user(), $studentResult)
        ) {
            abort(403);
        }

        return $this->renderPortalDetail($studentResult, route('teacher.results.index'));
    }

    private function renderPortalDetail(StudentResult $studentResult, string $backUrl): View
    {
        $studentResult->load([
            'publication.resultScheme',
            'academicYear',
            'schoolClass',
            'shift',
            'classroom.section',
            'student.parents',
            'subjects',
        ]);

        return view('portal.results.show', compact('studentResult', 'backUrl'));
    }
}
