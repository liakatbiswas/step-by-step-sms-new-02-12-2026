<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Exams\CopyExamSubjectsAction;
use App\Actions\Exams\SyncExamSubjectsAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicSubject;
use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamSubjectController extends Controller
{
    public function edit(Exam $exam): View
    {
        $exam->load(['academicYear', 'schoolClass']);

        $academicSubjects = AcademicSubject::query()
            ->with('subject')
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('school_class_id', $exam->school_class_id)
            ->where('is_active', true)
            ->orderBy('academic_group_key')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $configuredSubjects = $exam->examSubjects()
            ->get()
            ->keyBy('academic_subject_id');

        // Same-class exams (current or previous years) that already have subjects configured
        $copyableExams = Exam::query()
            ->with('academicYear')
            ->withCount('examSubjects')
            ->where('school_class_id', $exam->school_class_id)
            ->whereKeyNot($exam->id)
            ->has('examSubjects')
            ->orderByDesc('academic_year_id')
            ->orderByDesc('id')
            ->get();

        return view('admin.exams.subjects', compact(
            'exam',
            'academicSubjects',
            'configuredSubjects',
            'copyableExams'
        ));
    }

    public function update(Request $request, Exam $exam, SyncExamSubjectsAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'subjects' => ['required', 'array'],
        ]);

        $result = $action->execute($exam, $validated['subjects']);

        return redirect()
            ->route('admin.exams.subjects.edit', $exam)
            ->with('status', __('Exam subjects updated (:saved configured, :removed removed).', [
                'saved' => $result['saved'],
                'removed' => $result['removed'],
            ]));
    }

    public function copy(Request $request, Exam $exam, CopyExamSubjectsAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'source_exam_id' => ['required', 'integer', 'exists:exams,id'],
        ]);

        $sourceExam = Exam::findOrFail($validated['source_exam_id']);
        $copiedCount = $action->execute($exam, $sourceExam);

        return redirect()
            ->route('admin.exams.subjects.edit', $exam)
            ->with('status', __('Copied subject setup for :count subjects from :exam.', [
                'count' => $copiedCount,
                'exam' => $sourceExam->displayName(),
            ]));
    }
}
