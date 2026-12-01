<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaperEvaluationMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResultSchemeRequest;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ResultScheme;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResultSchemeController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->orderBy('numeric_value')->get();

        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);
        $selectedClassId = $request->integer('school_class_id') ?: null;

        $schemes = ResultScheme::query()
            ->with(['academicYear', 'schoolClass', 'schemeExams.exam', 'publication'])
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->orderBy('school_class_id')
            ->orderByDesc('is_annual_result')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.result-schemes.index', compact(
            'academicYears',
            'schoolClasses',
            'selectedYearId',
            'selectedClassId',
            'schemes'
        ));
    }

    public function create(Request $request): View
    {
        return $this->renderForm($request, null);
    }

    public function store(ResultSchemeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $weights = $request->selectedExamWeights();
        $primaryExamId = $request->resolvedPrimaryExamId();

        $scheme = DB::transaction(function () use ($validated, $weights, $primaryExamId, $request): ResultScheme {
            $scheme = ResultScheme::create([
                'academic_year_id' => $validated['academic_year_id'],
                'school_class_id' => $validated['school_class_id'],
                'scheme_name' => $validated['scheme_name'],
                'scheme_name_bn' => $validated['scheme_name_bn'],
                'is_annual_result' => $validated['is_annual_result'],
                'paper_evaluation_mode' => $validated['paper_evaluation_mode'],
                'is_active' => $validated['is_active'],
                'created_by' => $request->user()->id,
            ]);

            foreach ($weights as $examId => $weight) {
                $scheme->schemeExams()->create([
                    'exam_id' => $examId,
                    'weight_percent' => $weight,
                    'is_primary' => $examId === $primaryExamId,
                ]);
            }

            return $scheme;
        });

        return redirect()
            ->route('admin.result-schemes.index', [
                'academic_year_id' => $scheme->academic_year_id,
                'school_class_id' => $scheme->school_class_id,
            ])
            ->with('status', __('Result scheme created successfully. You can now calculate results once marks are approved.'));
    }

    public function edit(Request $request, ResultScheme $resultScheme): View|RedirectResponse
    {
        $resultScheme->load(['schemeExams', 'publication']);

        if ($resultScheme->publication?->isPublished()) {
            return redirect()
                ->route('admin.result-schemes.index', ['academic_year_id' => $resultScheme->academic_year_id])
                ->with('error', __('Published result schemes cannot be edited.'));
        }

        return $this->renderForm($request, $resultScheme);
    }

    public function update(ResultSchemeRequest $request, ResultScheme $resultScheme): RedirectResponse
    {
        $validated = $request->validated();
        $weights = $request->selectedExamWeights();
        $primaryExamId = $request->resolvedPrimaryExamId();

        DB::transaction(function () use ($resultScheme, $validated, $weights, $primaryExamId): void {
            $resultScheme->update([
                'academic_year_id' => $validated['academic_year_id'],
                'school_class_id' => $validated['school_class_id'],
                'scheme_name' => $validated['scheme_name'],
                'scheme_name_bn' => $validated['scheme_name_bn'],
                'is_annual_result' => $validated['is_annual_result'],
                'paper_evaluation_mode' => $validated['paper_evaluation_mode'],
                'is_active' => $validated['is_active'],
            ]);

            $resultScheme->schemeExams()->delete();

            foreach ($weights as $examId => $weight) {
                $resultScheme->schemeExams()->create([
                    'exam_id' => $examId,
                    'weight_percent' => $weight,
                    'is_primary' => $examId === $primaryExamId,
                ]);
            }
        });

        return redirect()
            ->route('admin.result-schemes.index', [
                'academic_year_id' => $resultScheme->academic_year_id,
                'school_class_id' => $resultScheme->school_class_id,
            ])
            ->with('status', __('Result scheme updated successfully.'));
    }

    public function destroy(ResultScheme $resultScheme): RedirectResponse
    {
        $resultScheme->load('publication');

        if ($resultScheme->publication?->isPublished()) {
            return back()->with('error', __('Cannot delete a result scheme whose results are already published.'));
        }

        $yearId = $resultScheme->academic_year_id;

        DB::transaction(function () use ($resultScheme): void {
            $resultScheme->publication()?->delete();
            $resultScheme->delete();
        });

        return redirect()
            ->route('admin.result-schemes.index', ['academic_year_id' => $yearId])
            ->with('status', __('Result scheme deleted successfully.'));
    }

    private function renderForm(Request $request, ?ResultScheme $resultScheme): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->where('is_active', true)->orderBy('numeric_value')->get();
        $paperModes = PaperEvaluationMode::cases();

        $selectedYearId = $resultScheme?->academic_year_id
            ?? ($request->integer('academic_year_id') ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id));
        $selectedClassId = $resultScheme?->school_class_id
            ?? ($request->integer('school_class_id') ?: $schoolClasses->first()?->id);

        $exams = Exam::query()
            ->where('academic_year_id', $selectedYearId)
            ->where('school_class_id', $selectedClassId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $existingWeights = $resultScheme
            ? $resultScheme->schemeExams->mapWithKeys(fn ($se) => [$se->exam_id => (float) $se->weight_percent])->all()
            : [];
        $existingPrimaryExamId = $resultScheme?->schemeExams->firstWhere('is_primary', true)?->exam_id;

        return view('admin.result-schemes.form', compact(
            'resultScheme',
            'academicYears',
            'schoolClasses',
            'paperModes',
            'selectedYearId',
            'selectedClassId',
            'exams',
            'existingWeights',
            'existingPrimaryExamId'
        ));
    }
}
