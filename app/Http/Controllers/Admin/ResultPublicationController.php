<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Results\CalculateResultPublicationAction;
use App\Enums\AcademicGroup;
use App\Enums\AuditCategory;
use App\Enums\ResultPublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ResultPublication;
use App\Models\ResultScheme;
use App\Models\Shift;
use App\Models\StudentResult;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultPublicationController extends Controller
{
    public function calculate(
        Request $request,
        ResultScheme $resultScheme,
        CalculateResultPublicationAction $action
    ): RedirectResponse {
        $resultScheme->load('publication');

        if ($resultScheme->publication?->isPublished()) {
            return back()->with('error', __('Published results cannot be recalculated directly. Use the published result correction workflow instead.'));
        }

        $publication = $action->execute($resultScheme, $request->user());

        return redirect()
            ->route('admin.results.show', $publication)
            ->with('status', __('Results and merit positions calculated successfully.'));
    }

    public function show(Request $request, ResultPublication $resultPublication): View
    {
        $resultPublication->load([
            'resultScheme.schemeExams.exam',
            'academicYear',
            'schoolClass',
            'calculatedBy',
            'approvedBy',
            'publishedBy',
        ]);

        $shifts = Shift::query()->orderBy('id')->get();
        $classrooms = Classroom::query()
            ->with(['shift', 'section'])
            ->where('academic_year_id', $resultPublication->academic_year_id)
            ->where('school_class_id', $resultPublication->school_class_id)
            ->orderBy('shift_id')
            ->orderBy('section_id')
            ->get();
        $groups = AcademicGroup::cases();

        $selectedShiftId = $request->integer('shift_id') ?: null;
        $selectedClassroomId = $request->integer('classroom_id') ?: null;
        $selectedGroup = (string) $request->string('academic_group');
        $selectedOutcome = (string) $request->string('outcome');
        $search = trim((string) $request->string('search'));

        $baseQuery = StudentResult::query()
            ->where('result_publication_id', $resultPublication->id)
            ->when($selectedShiftId, fn ($q) => $q->where('shift_id', $selectedShiftId))
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($selectedGroup !== '', fn ($q) => $q->where('academic_group', $selectedGroup));

        $totalCount = (clone $baseQuery)->count();
        $passedCount = (clone $baseQuery)->where('is_passed', true)->count();
        $failedCount = $totalCount - $passedCount;
        $passRate = $totalCount > 0 ? round(($passedCount / $totalCount) * 100, 1) : 0;

        $studentResults = (clone $baseQuery)
            ->with(['student', 'shift', 'classroom.schoolClass', 'classroom.shift', 'classroom.section'])
            ->when($selectedOutcome === 'passed', fn ($q) => $q->where('is_passed', true))
            ->when($selectedOutcome === 'failed', fn ($q) => $q->where('is_passed', false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('class_roll_snapshot', $search)
                        ->orWhereHas('student', function ($sq) use ($search): void {
                            $sq->where('student_id', 'like', "%{$search}%")
                                ->orWhere('student_name_en', 'like', "%{$search}%")
                                ->orWhere('student_name_bn', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('is_passed')
            ->orderByRaw('CASE WHEN merit_position IS NULL THEN 999999 ELSE merit_position END ASC')
            ->orderByDesc('gpa')
            ->orderByDesc('total_marks')
            ->orderBy('class_roll_snapshot')
            ->paginate(40)
            ->withQueryString();

        return view('admin.results.show', compact(
            'resultPublication',
            'shifts',
            'classrooms',
            'groups',
            'selectedShiftId',
            'selectedClassroomId',
            'selectedGroup',
            'selectedOutcome',
            'search',
            'totalCount',
            'passedCount',
            'failedCount',
            'passRate',
            'studentResults'
        ));
    }

    public function studentResult(ResultPublication $resultPublication, StudentResult $studentResult): View
    {
        if ((int) $studentResult->result_publication_id !== (int) $resultPublication->id) {
            abort(404);
        }

        $studentResult->load([
            'publication.resultScheme',
            'academicYear',
            'schoolClass',
            'shift',
            'classroom.section',
            'student.parents',
            'subjects',
        ]);

        return view('admin.results.student', compact('resultPublication', 'studentResult'));
    }

    public function approve(Request $request, ResultPublication $resultPublication): RedirectResponse
    {
        abort_unless(
            $request->user()->hasRole('super-admin'),
            403,
            __('Only Super Admin can approve results.')
        );

        if ($resultPublication->status !== ResultPublicationStatus::Calculated) {
            return back()->with('error', __('Only calculated draft results can be approved.'));
        }

        if (! $resultPublication->studentResults()->exists()) {
            return back()->with('error', __('Cannot approve a result publication with no student results.'));
        }

        $resultPublication->update([
            'status' => ResultPublicationStatus::Approved,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLogger::record(
            category: AuditCategory::ResultCorrection,
            action: 'results_approved',
            description: __('Result publication :publication approved.', ['publication' => $resultPublication->id]),
            subject: $resultPublication,
            subjectLabel: (string) $resultPublication->id,
            newValues: ['status' => ResultPublicationStatus::Approved->value],
            actor: $request->user(),
        );

        return back()->with('status', __('Results approved successfully. You can now publish them.'));
    }

    public function publish(Request $request, ResultPublication $resultPublication): RedirectResponse
    {
        abort_unless(
            $request->user()->hasRole('super-admin'),
            403,
            __('Only Super Admin can publish results.')
        );

        if ($resultPublication->status !== ResultPublicationStatus::Approved) {
            return back()->with('error', __('Results must be approved before publishing.'));
        }

        $resultPublication->update([
            'status' => ResultPublicationStatus::Published,
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        AuditLogger::record(
            category: AuditCategory::ResultCorrection,
            action: 'results_published',
            description: __('Result publication :publication published.', ['publication' => $resultPublication->id]),
            subject: $resultPublication,
            subjectLabel: (string) $resultPublication->id,
            newValues: ['status' => ResultPublicationStatus::Published->value],
            actor: $request->user(),
        );

        return back()->with('status', __('Results published successfully! Students and guardians can now view them.'));
    }
}
