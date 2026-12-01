<?php

namespace App\Http\Controllers\Marks;

use App\Actions\Marks\TransitionMarkSheetAction;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Services\MarkEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarkReviewController extends Controller
{
    public function __construct(
        private readonly MarkEligibilityService $eligibility
    ) {}

    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $exams = Exam::query()
            ->with('schoolClass')
            ->where('academic_year_id', $selectedYearId)
            ->orderBy('school_class_id')
            ->orderBy('id')
            ->get();

        $selectedExamId = $request->integer('exam_id') ?: null;
        $selectedStatus = (string) $request->string('status');
        $statuses = MarkWorkflowStatus::cases();

        $sheets = MarkSheet::query()
            ->with([
                'exam.schoolClass',
                'classroom.schoolClass',
                'classroom.shift',
                'classroom.section',
                'examSubject.academicSubject.subject',
                'submittedBy',
                'verifiedBy',
                'approvedBy',
            ])
            ->withCount([
                'marks as scored_count' => fn ($q) => $q->where('entry_state', MarkEntryState::Scored->value),
                'marks as absent_count' => fn ($q) => $q->where('entry_state', MarkEntryState::Absent->value),
                'marks as not_entered_count' => fn ($q) => $q->where('entry_state', MarkEntryState::NotEntered->value),
            ])
            ->whereHas('exam', fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedExamId, fn ($q) => $q->where('exam_id', $selectedExamId))
            ->when($selectedStatus !== '', fn ($q) => $q->where('status', $selectedStatus))
            ->orderByRaw("FIELD(status, 'submitted', 'verified', 'draft', 'approved')")
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('marks.review.index', compact(
            'academicYears',
            'selectedYearId',
            'exams',
            'selectedExamId',
            'selectedStatus',
            'statuses',
            'sheets'
        ));
    }

    public function show(MarkSheet $markSheet): View
    {
        $markSheet->load([
            'exam.academicYear',
            'exam.schoolClass',
            'classroom.schoolClass',
            'classroom.shift',
            'classroom.section',
            'examSubject.academicSubject.subject',
            'submittedBy',
            'verifiedBy',
            'approvedBy',
        ]);

        $enrollments = $this->eligibility->eligibleEnrollments(
            $markSheet->exam,
            $markSheet->classroom,
            $markSheet->examSubject
        );

        $marksByStudent = Mark::query()
            ->with('enteredBy')
            ->where('exam_id', $markSheet->exam_id)
            ->where('exam_subject_id', $markSheet->exam_subject_id)
            ->whereIn('student_id', $enrollments->pluck('student_id'))
            ->get()
            ->keyBy('student_id');

        return view('marks.review.show', compact(
            'markSheet',
            'enrollments',
            'marksByStudent'
        ));
    }

    public function verify(Request $request, MarkSheet $markSheet, TransitionMarkSheetAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $action->verify($markSheet, $request->user(), $validated['review_note'] ?? null);

        return redirect()
            ->route('marks.review.show', $markSheet)
            ->with('status', __('Mark sheet verified successfully. Ready for final approval.'));
    }

    public function approve(Request $request, MarkSheet $markSheet, TransitionMarkSheetAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $action->approve($markSheet, $request->user(), $validated['review_note'] ?? null);

        return redirect()
            ->route('marks.review.show', $markSheet)
            ->with('status', __('Mark sheet approved and locked successfully.'));
    }

    public function returnToDraft(Request $request, MarkSheet $markSheet, TransitionMarkSheetAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $action->returnToDraft($markSheet, $request->user(), $validated['review_note']);

        return redirect()
            ->route('marks.review.show', $markSheet)
            ->with('status', __('Mark sheet returned to draft with review feedback.'));
    }
}
