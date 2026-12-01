<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExamRequest;
use App\Http\Requests\Admin\UpdateExamRequest;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->orderBy('numeric_value')->get();
        $examTypes = ExamType::cases();

        $selectedYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);
        $selectedClassId = $request->integer('school_class_id') ?: null;
        $selectedType = (string) $request->string('exam_type');

        $exams = Exam::query()
            ->with(['academicYear', 'schoolClass'])
            ->withCount('examSubjects')
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->when($selectedType !== '', fn ($q) => $q->where('exam_type', $selectedType))
            ->orderBy('school_class_id')
            ->orderBy('start_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.exams.index', compact(
            'exams',
            'academicYears',
            'schoolClasses',
            'examTypes',
            'selectedYearId',
            'selectedClassId',
            'selectedType'
        ));
    }

    public function create(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('year')->get();
        $schoolClasses = SchoolClass::query()->where('is_active', true)->orderBy('numeric_value')->get();
        $examTypes = ExamType::cases();

        $defaultYearId = $request->integer('academic_year_id')
            ?: ($academicYears->firstWhere('is_current', true)?->id ?? $academicYears->first()?->id);
        $defaultClassId = $request->integer('school_class_id') ?: null;

        $yearNumberMap = $academicYears->mapWithKeys(fn ($y) => [(string) $y->id => (string) $y->year]);

        $typeTemplates = collect($examTypes)->mapWithKeys(fn (ExamType $type) => [
            $type->value => [
                'en' => $type->defaultNameTemplateEn(),
                'bn' => $type->defaultNameTemplateBn(),
                'class_ten_only' => $type->isClassTenOnly(),
                'single_per_class' => ! $type->allowsMultiplePerClassYear(),
            ],
        ]);

        // Map existing single-instance exams: [year_id => [exam_type => [school_class_id, ...]]]
        $existingSingleExams = Exam::query()
            ->whereIn('exam_type', [
                ExamType::HalfYearly->value,
                ExamType::Annual->value,
                ExamType::ClassTenSelection->value,
            ])
            ->get(['academic_year_id', 'school_class_id', 'exam_type'])
            ->groupBy('academic_year_id')
            ->map(fn ($yearGroup) => $yearGroup->groupBy(fn ($e) => $e->exam_type->value)
                ->map(fn ($typeGroup) => $typeGroup->pluck('school_class_id')->map(fn ($id) => (int) $id)->values()));

        $classMeta = $schoolClasses->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => $c->school_class_name,
            'numeric_value' => (int) $c->numeric_value,
        ])->values();

        return view('admin.exams.create', compact(
            'academicYears',
            'schoolClasses',
            'examTypes',
            'defaultYearId',
            'defaultClassId',
            'yearNumberMap',
            'typeTemplates',
            'existingSingleExams',
            'classMeta'
        ));
    }

    public function store(StoreExamRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $examType = ExamType::from($validated['exam_type']);
        $yearId = (int) $validated['academic_year_id'];
        $classIds = array_values(array_unique(array_map('intval', $validated['school_class_ids'])));

        $createdExams = [];
        $skippedCount = 0;

        DB::transaction(function () use ($validated, $examType, $yearId, $classIds, $request, &$createdExams, &$skippedCount): void {
            foreach ($classIds as $classId) {
                $duplicateByName = Exam::query()
                    ->where('academic_year_id', $yearId)
                    ->where('school_class_id', $classId)
                    ->where('exam_name', $validated['exam_name'])
                    ->exists();

                $duplicateBySingleType = ! $examType->allowsMultiplePerClassYear()
                    && Exam::query()
                        ->where('academic_year_id', $yearId)
                        ->where('school_class_id', $classId)
                        ->where('exam_type', $examType->value)
                        ->exists();

                if ($duplicateByName || $duplicateBySingleType) {
                    $skippedCount++;

                    continue;
                }

                $createdExams[] = Exam::create([
                    'academic_year_id' => $yearId,
                    'school_class_id' => $classId,
                    'exam_type' => $examType->value,
                    'exam_name' => $validated['exam_name'],
                    'exam_name_bn' => $validated['exam_name_bn'],
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                    'is_active' => true,
                    'is_mark_entry_open' => false,
                    'created_by' => $request->user()->id,
                ]);
            }
        });

        if (count($createdExams) === 0) {
            return back()
                ->withInput()
                ->with('error', __('All selected classes already have this exam configured.'));
        }

        if (count($createdExams) === 1 && $skippedCount === 0) {
            return redirect()
                ->route('admin.exams.subjects.edit', $createdExams[0])
                ->with('status', __('Exam created successfully. Click "Apply NCTB Defaults" or configure subjects below.'));
        }

        $message = __(':created exams created successfully.', ['created' => count($createdExams)]);
        if ($skippedCount > 0) {
            $message .= ' '.__(':skipped already-existing exams were skipped.', ['skipped' => $skippedCount]);
        }

        return redirect()
            ->route('admin.exams.index', ['academic_year_id' => $yearId])
            ->with('status', $message);
    }

    public function edit(Exam $exam): View
    {
        $exam->load(['academicYear', 'schoolClass']);
        $examTypes = ExamType::cases();

        return view('admin.exams.edit', compact('exam', 'examTypes'));
    }

    public function update(UpdateExamRequest $request, Exam $exam): RedirectResponse
    {
        $exam->update($request->validated());

        return redirect()
            ->route('admin.exams.index', [
                'academic_year_id' => $exam->academic_year_id,
                'school_class_id' => $exam->school_class_id,
            ])
            ->with('status', __('Exam updated successfully.'));
    }

    public function toggleMarkEntry(Exam $exam): RedirectResponse
    {
        if (! $exam->is_mark_entry_open && ! $exam->examSubjects()->exists()) {
            return back()->with('error', __('Configure at least one exam subject before opening mark entry.'));
        }

        $exam->update([
            'is_mark_entry_open' => ! $exam->is_mark_entry_open,
        ]);

        return back()->with(
            'status',
            $exam->is_mark_entry_open
                ? __('Mark entry opened for this exam.')
                : __('Mark entry closed for this exam.')
        );
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        if ($exam->markSheets()->exists()) {
            return back()->with('error', __('Cannot delete this exam because marks have already been recorded for it.'));
        }

        $yearId = $exam->academic_year_id;
        $classId = $exam->school_class_id;

        DB::transaction(function () use ($exam): void {
            $exam->examSubjects()->delete();
            $exam->delete();
        });

        return redirect()
            ->route('admin.exams.index', [
                'academic_year_id' => $yearId,
                'school_class_id' => $classId,
            ])
            ->with('status', __('Exam deleted successfully.'));
    }
}
