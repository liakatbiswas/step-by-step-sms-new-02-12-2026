<?php

namespace App\Http\Controllers\Marks;

use App\Actions\Marks\SaveMarkSheetAction;
use App\Actions\Marks\TransitionMarkSheetAction;
use App\Enums\MarkEntryState;
use App\Enums\MarkWorkflowStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\MarkSheet;
use App\Models\TeachingAssignment;
use App\Services\MarkEligibilityService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarkEntryController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope,
        private readonly MarkEligibilityService $eligibility
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageAll = $user->can('marks.manage-all');

        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);

        $exams = Exam::query()
            ->with('schoolClass')
            ->where('academic_year_id', $selectedYearId)
            ->where('is_active', true)
            ->has('examSubjects')
            ->orderBy('school_class_id')
            ->orderBy('id')
            ->get();

        $selectedExamId = $request->integer('exam_id') ?: $exams->first()?->id;
        $selectedExam = $exams->firstWhere('id', $selectedExamId);

        $slots = collect();

        if ($selectedExam) {
            $examSubjects = $selectedExam->examSubjects()
                ->with('academicSubject.subject')
                ->get()
                ->keyBy('academic_subject_id');

            $existingSheets = MarkSheet::query()
                ->where('exam_id', $selectedExam->id)
                ->withCount([
                    'marks as scored_count' => fn ($q) => $q->where('entry_state', MarkEntryState::Scored->value),
                    'marks as absent_count' => fn ($q) => $q->where('entry_state', MarkEntryState::Absent->value),
                    'marks as not_entered_count' => fn ($q) => $q->where('entry_state', MarkEntryState::NotEntered->value),
                ])
                ->get()
                ->keyBy(fn (MarkSheet $ms) => $ms->classroom_id.':'.$ms->exam_subject_id);

            if ($canManageAll) {
                $classrooms = Classroom::query()
                    ->with(['schoolClass', 'shift', 'section'])
                    ->where('academic_year_id', $selectedExam->academic_year_id)
                    ->where('school_class_id', $selectedExam->school_class_id)
                    ->where('is_active', true)
                    ->orderBy('shift_id')
                    ->orderBy('section_id')
                    ->get();

                foreach ($classrooms as $classroom) {
                    foreach ($examSubjects as $examSubject) {
                        $sheet = $existingSheets->get($classroom->id.':'.$examSubject->id);
                        $slots->push([
                            'classroom' => $classroom,
                            'exam_subject' => $examSubject,
                            'sheet' => $sheet,
                        ]);
                    }
                }
            } else {
                $assignments = TeachingAssignment::query()
                    ->with(['classroom.schoolClass', 'classroom.shift', 'classroom.section'])
                    ->where('teacher_user_id', $user->id)
                    ->where('academic_year_id', $selectedExam->academic_year_id)
                    ->where('is_active', true)
                    ->whereIn('academic_subject_id', $examSubjects->keys())
                    ->get();

                foreach ($assignments as $assignment) {
                    $examSubject = $examSubjects->get($assignment->academic_subject_id);
                    if (! $examSubject || ! $assignment->classroom) {
                        continue;
                    }

                    $sheet = $existingSheets->get($assignment->classroom_id.':'.$examSubject->id);
                    $slots->push([
                        'classroom' => $assignment->classroom,
                        'exam_subject' => $examSubject,
                        'sheet' => $sheet,
                    ]);
                }
            }
        }

        return view('marks.index', compact(
            'academicYears',
            'selectedYearId',
            'exams',
            'selectedExamId',
            'selectedExam',
            'slots',
            'canManageAll'
        ));
    }

    public function entry(Request $request, Exam $exam, Classroom $classroom, ExamSubject $examSubject): View
    {
        $this->authorizeScope($request->user(), $exam, $classroom, $examSubject);

        $exam->load(['academicYear', 'schoolClass']);
        $classroom->load(['schoolClass', 'shift', 'section']);
        $examSubject->load(['academicSubject.subject']);

        $sheet = MarkSheet::query()
            ->with(['submittedBy', 'verifiedBy', 'approvedBy'])
            ->where('exam_id', $exam->id)
            ->where('classroom_id', $classroom->id)
            ->where('exam_subject_id', $examSubject->id)
            ->first();

        $enrollments = $this->eligibility->eligibleEnrollments($exam, $classroom, $examSubject);

        $marksByStudent = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('exam_subject_id', $examSubject->id)
            ->whereIn('student_id', $enrollments->pluck('student_id'))
            ->get()
            ->keyBy('student_id');

        $isEditable = $exam->is_active
            && $exam->is_mark_entry_open
            && ($sheet === null || $sheet->status === MarkWorkflowStatus::Draft);

        $counts = ['scored' => 0, 'absent' => 0, 'not_entered' => 0];
        foreach ($enrollments as $enrollment) {
            $state = $marksByStudent->get($enrollment->student_id)?->entry_state ?? MarkEntryState::NotEntered;
            $counts[$state->value]++;
        }

        return view('marks.entry', compact(
            'exam',
            'classroom',
            'examSubject',
            'sheet',
            'enrollments',
            'marksByStudent',
            'isEditable',
            'counts'
        ));
    }

    public function save(
        Request $request,
        Exam $exam,
        Classroom $classroom,
        ExamSubject $examSubject,
        SaveMarkSheetAction $action
    ): RedirectResponse {
        $this->authorizeScope($request->user(), $exam, $classroom, $examSubject);

        $validated = $request->validate([
            'rows' => ['required', 'array'],
        ]);

        $result = $action->execute(
            exam: $exam,
            classroom: $classroom,
            examSubject: $examSubject,
            rows: $validated['rows'],
            actor: $request->user()
        );

        return redirect()
            ->route('marks.entry', [$exam, $classroom, $examSubject])
            ->with('status', __('Draft marks saved (:scored scored, :absent absent, :pending not entered).', [
                'scored' => $result['scored'],
                'absent' => $result['absent'],
                'pending' => $result['not_entered'],
            ]));
    }

    public function submit(
        Request $request,
        Exam $exam,
        Classroom $classroom,
        ExamSubject $examSubject,
        SaveMarkSheetAction $saveAction,
        TransitionMarkSheetAction $transitionAction
    ): RedirectResponse {
        $this->authorizeScope($request->user(), $exam, $classroom, $examSubject);

        // Save any unsaved form edits first if rows were posted
        if ($request->has('rows')) {
            $saveResult = $saveAction->execute(
                exam: $exam,
                classroom: $classroom,
                examSubject: $examSubject,
                rows: (array) $request->input('rows', []),
                actor: $request->user()
            );
            $sheet = $saveResult['sheet'];
        } else {
            $sheet = MarkSheet::query()
                ->where('exam_id', $exam->id)
                ->where('classroom_id', $classroom->id)
                ->where('exam_subject_id', $examSubject->id)
                ->firstOrFail();
        }

        $transitionAction->submit($sheet, $request->user());

        return redirect()
            ->route('marks.entry', [$exam, $classroom, $examSubject])
            ->with('status', __('Mark sheet submitted for verification successfully.'));
    }

    private function authorizeScope($user, Exam $exam, Classroom $classroom, ExamSubject $examSubject): void
    {
        if (
            (int) $examSubject->exam_id !== (int) $exam->id
            || (int) $classroom->academic_year_id !== (int) $exam->academic_year_id
            || (int) $classroom->school_class_id !== (int) $exam->school_class_id
        ) {
            abort(404);
        }

        $examSubject->loadMissing('academicSubject');

        if (! $this->teacherScope->canEnterMarksFor($user, $classroom, $examSubject->academicSubject)) {
            abort(403, __('You are not assigned to enter marks for this classroom and subject.'));
        }
    }
}
