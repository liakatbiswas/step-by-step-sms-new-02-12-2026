<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Promotions\ExecutePromotionAction;
use App\Enums\AcademicGroup;
use App\Enums\PromotionDecision;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Promotion;
use App\Models\SchoolClass;
use App\Services\PromotionProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(
        private readonly PromotionProposalService $proposalService,
    ) {}

    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()
            ->orderByDesc('year')
            ->get();

        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->orderBy('numeric_value')
            ->get();

        $selectedSourceYear = $academicYears->firstWhere('id', $request->integer('source_academic_year_id'))
            ?? $academicYears->firstWhere('is_current', true)
            ?? $academicYears->first();

        $selectedClass = $classes->firstWhere('id', $request->integer('source_school_class_id'))
            ?? $classes->first();

        $selectedTargetYear = $academicYears->firstWhere('id', $request->integer('target_academic_year_id'));
        if (! $selectedTargetYear && $selectedSourceYear) {
            $selectedTargetYear = $academicYears
                ->where('year', '>', $selectedSourceYear->year)
                ->sortBy('year')
                ->first()
                ?? $academicYears->firstWhere('id', '!=', $selectedSourceYear->id);
        }

        $sourceClassrooms = collect();
        $selectedClassroomId = $request->integer('classroom_id') ?: null;

        if ($selectedSourceYear && $selectedClass) {
            $sourceClassrooms = Classroom::query()
                ->where('academic_year_id', $selectedSourceYear->id)
                ->where('school_class_id', $selectedClass->id)
                ->with(['schoolClass', 'shift', 'section'])
                ->orderBy('shift_id')
                ->orderBy('section_id')
                ->get();

            if ($selectedClassroomId && ! $sourceClassrooms->contains('id', $selectedClassroomId)) {
                $selectedClassroomId = null;
            }
        }

        $proposalData = [
            'publication' => null,
            'nextClass' => null,
            'isTerminalClass' => false,
            'rows' => collect(),
            'summary' => [
                'total' => 0,
                'processed' => 0,
                'pending' => 0,
                'proposed_promote_or_complete' => 0,
                'proposed_retain' => 0,
            ],
        ];

        if ($selectedSourceYear && $selectedClass) {
            $proposalData = $this->proposalService->buildProposals(
                sourceYear: $selectedSourceYear,
                sourceClass: $selectedClass,
                classroomId: $selectedClassroomId,
            );
        }

        $promoteTargetClassrooms = collect();
        $retainTargetClassrooms = collect();

        if ($selectedTargetYear && $selectedSourceYear && $selectedTargetYear->id !== $selectedSourceYear->id) {
            if ($proposalData['nextClass']) {
                $promoteTargetClassrooms = Classroom::query()
                    ->where('academic_year_id', $selectedTargetYear->id)
                    ->where('school_class_id', $proposalData['nextClass']->id)
                    ->where('is_active', true)
                    ->with(['schoolClass', 'shift', 'section'])
                    ->withCount(['enrollments as active_enrollments_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE)])
                    ->orderBy('shift_id')
                    ->orderBy('section_id')
                    ->get();
            }

            if ($selectedClass) {
                $retainTargetClassrooms = Classroom::query()
                    ->where('academic_year_id', $selectedTargetYear->id)
                    ->where('school_class_id', $selectedClass->id)
                    ->where('is_active', true)
                    ->with(['schoolClass', 'shift', 'section'])
                    ->withCount(['enrollments as active_enrollments_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE)])
                    ->orderBy('shift_id')
                    ->orderBy('section_id')
                    ->get();
            }
        }

        return view('admin.promotions.index', [
            'academicYears' => $academicYears,
            'classes' => $classes,
            'selectedSourceYear' => $selectedSourceYear,
            'selectedClass' => $selectedClass,
            'selectedTargetYear' => $selectedTargetYear,
            'sourceClassrooms' => $sourceClassrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'publication' => $proposalData['publication'],
            'nextClass' => $proposalData['nextClass'],
            'isTerminalClass' => $proposalData['isTerminalClass'],
            'rows' => $proposalData['rows'],
            'summary' => $proposalData['summary'],
            'promoteTargetClassrooms' => $promoteTargetClassrooms,
            'retainTargetClassrooms' => $retainTargetClassrooms,
            'academicGroups' => AcademicGroup::cases(),
        ]);
    }

    public function store(
        Request $request,
        Enrollment $enrollment,
        ExecutePromotionAction $action,
    ): RedirectResponse {
        $promotion = $action->execute(
            sourceEnrollment: $enrollment,
            payload: [
                'decision' => $request->input('decision'),
                'target_academic_year_id' => $request->input('target_academic_year_id'),
                'target_classroom_id' => $request->input('target_classroom_id'),
                'academic_group' => $request->input('academic_group'),
                'class_roll' => $request->input('class_roll'),
                'reason' => $request->input('reason'),
                'allow_capacity_override' => $request->boolean('allow_capacity_override'),
                'capacity_override_reason' => $request->input('capacity_override_reason'),
            ],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.promotions.index', array_filter([
                'source_academic_year_id' => $request->input('return_source_year_id', $enrollment->academic_year_id),
                'source_school_class_id' => $request->input('return_source_class_id'),
                'classroom_id' => $request->input('return_classroom_id'),
                'target_academic_year_id' => $request->input('return_target_year_id', $request->input('target_academic_year_id')),
            ]))
            ->with('success', __('Promotion decision (:decision) saved for :student.', [
                'decision' => $promotion->decision->label(),
                'student' => $enrollment->student->student_name_en,
            ]));
    }

    public function history(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $sourceYearId = $request->integer('source_academic_year_id') ?: null;
        $decisionValue = trim((string) $request->string('decision'));
        $exceptionalOnly = $request->boolean('exceptional_only');
        $search = trim((string) $request->string('search'));

        $query = Promotion::query()
            ->with([
                'student',
                'sourceAcademicYear',
                'targetAcademicYear',
                'sourceEnrollment.classroom.schoolClass',
                'sourceEnrollment.classroom.shift',
                'sourceEnrollment.classroom.section',
                'targetEnrollment.classroom.schoolClass',
                'targetEnrollment.classroom.shift',
                'targetEnrollment.classroom.section',
                'approver',
            ])
            ->latest('approved_at');

        if ($sourceYearId) {
            $query->where('source_academic_year_id', $sourceYearId);
        }

        if ($decisionValue !== '' && PromotionDecision::tryFrom($decisionValue)) {
            $query->where('decision', $decisionValue);
        }

        if ($exceptionalOnly) {
            $query->where('is_exceptional', true);
        }

        if ($search !== '') {
            $query->whereHas('student', function ($studentQuery) use ($search) {
                $studentQuery->where('student_id', 'like', "%{$search}%")
                    ->orWhere('student_name_en', 'like', "%{$search}%")
                    ->orWhere('student_name_bn', 'like', "%{$search}%");
            });
        }

        return view('admin.promotions.history', [
            'promotions' => $query->paginate(20)->withQueryString(),
            'academicYears' => $academicYears,
            'decisions' => PromotionDecision::cases(),
            'selectedSourceYearId' => $sourceYearId,
            'selectedDecision' => $decisionValue,
            'exceptionalOnly' => $exceptionalOnly,
            'search' => $search,
        ]);
    }
}
