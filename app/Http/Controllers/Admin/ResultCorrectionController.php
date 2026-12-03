<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Results\CorrectPublishedMarkAction;
use App\Enums\ResultPublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Mark;
use App\Models\MarkCorrectionLog;
use App\Models\ResultPublication;
use App\Models\StudentResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultCorrectionController extends Controller
{
    public function edit(ResultPublication $publication, StudentResult $studentResult): View
    {
        abort_if(
            (int) $studentResult->result_publication_id !== (int) $publication->id,
            404
        );

        $canCorrect = $publication->status === ResultPublicationStatus::Published
            || $publication->correctionLogs()->exists();

        abort_unless(
            $canCorrect,
            403,
            __('This result has not been published yet. Use the regular mark review workflow.')
        );

        $publication->load([
            'resultScheme.academicYear',
            'resultScheme.schoolClass',
            'resultScheme.schemeExams.exam',
        ]);

        $studentResult->load([
            'student.parents',
            'enrollment',
            'classroom.schoolClass',
            'classroom.shift',
            'classroom.section',
        ]);

        $examIds = $publication->resultScheme->schemeExams
            ->pluck('exam_id')
            ->all();

        $marks = Mark::query()
            ->where('student_id', $studentResult->student_id)
            ->whereIn('exam_id', $examIds)
            ->with([
                'exam',
                'examSubject.academicSubject.subject',
            ])
            ->orderBy('exam_id')
            ->orderBy('exam_subject_id')
            ->get();

        $studentLogs = MarkCorrectionLog::query()
            ->where('result_publication_id', $publication->id)
            ->where('student_id', $studentResult->student_id)
            ->with([
                'exam',
                'examSubject.academicSubject.subject',
                'corrector',
            ])
            ->latest('corrected_at')
            ->get();

        return view('admin.results.correct', [
            'publication' => $publication,
            'scheme' => $publication->resultScheme,
            'studentResult' => $studentResult,
            'marks' => $marks,
            'studentLogs' => $studentLogs,
        ]);
    }

    public function store(
        Request $request,
        ResultPublication $publication,
        Mark $mark,
        CorrectPublishedMarkAction $action,
    ): RedirectResponse {
        $result = $action->execute(
            publication: $publication,
            mark: $mark,
            payload: $request->only([
                'entry_state',
                'written_marks',
                'mcq_marks',
                'practical_marks',
                'reason',
            ]),
            actor: $request->user(),
        );

        $publication = $result['publication'];

        // Find the freshly recalculated StudentResult row for this student
        $updatedStudentResult = StudentResult::query()
            ->where('result_publication_id', $publication->id)
            ->where('student_id', $mark->student_id)
            ->first();

        if ($request->boolean('stay_on_student') && $updatedStudentResult) {
            return redirect()
                ->route('admin.results.correct.edit', [$publication, $updatedStudentResult])
                ->with('success', __('Mark corrected and results recalculated. Remember to re-approve and re-publish the result.'));
        }

        return redirect()
            ->route('admin.results.show', $publication)
            ->with('success', __('Mark corrected and class results recalculated. Publication status is now Calculated — please review, re-approve, and re-publish.'));
    }

    public function logs(Request $request): View
    {
        $publicationId = $request->integer('publication_id') ?: null;
        $search = trim((string) $request->string('search'));

        $query = MarkCorrectionLog::query()
            ->with([
                'publication.resultScheme.academicYear',
                'publication.resultScheme.schoolClass',
                'student',
                'exam',
                'examSubject.academicSubject.subject',
                'corrector',
            ])
            ->latest('corrected_at');

        if ($publicationId) {
            $query->where('result_publication_id', $publicationId);
        }

        if ($search !== '') {
            $query->whereHas('student', function ($studentQuery) use ($search) {
                $studentQuery->where('student_id', 'like', "%{$search}%")
                    ->orWhere('student_name_en', 'like', "%{$search}%")
                    ->orWhere('student_name_bn', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $publications = ResultPublication::query()
            ->whereHas('correctionLogs')
            ->with(['resultScheme.academicYear', 'resultScheme.schoolClass'])
            ->latest('id')
            ->get();

        return view('admin.results.correction-logs', [
            'logs' => $logs,
            'publications' => $publications,
            'selectedPublicationId' => $publicationId,
            'search' => $search,
        ]);
    }
}
