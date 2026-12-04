<?php

namespace App\Services;

use App\Enums\ResultPublicationStatus;
use App\Models\StudentResult;
use App\Models\User;
use App\Support\BangladeshGrading;
use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class MarksheetPdfService
{
    public function __construct(
        private readonly TeacherScopeService $teacherScopeService,
    ) {}

    /**
     * Determine whether the authenticated user can view/print/download this student's marksheet.
     */
    public function canAccess(User $user, StudentResult $studentResult): bool
    {
        $studentResult->loadMissing(['publication.resultScheme', 'student']);

        // Admin / Result Officer / Super Admin can access any status (draft preview or published)
        if (
            $user->can('results.scheme.manage')
            || $user->can('results.calculate')
            || $user->can('results.approve')
            || $user->can('results.publish')
            || $user->can('results.correct-published')
        ) {
            return true;
        }

        // All portal roles (Student, Guardian, Teacher) may ONLY access Published results
        if ($studentResult->publication?->status !== ResultPublicationStatus::Published) {
            return false;
        }

        // 1. Student accessing their own marksheet
        if ($studentResult->student && (int) $studentResult->student->user_id === (int) $user->id) {
            return true;
        }

        // 2. Guardian accessing a linked ward's marksheet
        if ($user->guardian()->exists()) {
            $isLinkedWard = $user->guardian
                ->students()
                ->where('students.id', $studentResult->student_id)
                ->exists();

            if ($isLinkedWard) {
                return true;
            }
        }

        // 3. Teacher accessing a student within their assigned classroom/subject scope
        if ($user->can('teacher.view-assigned') && $studentResult->student) {
            $academicYearId = $studentResult->publication->resultScheme->academic_year_id;
            $classroomIds = $this->teacherScopeService->accessibleClassroomIds($user, $academicYearId);

            if (in_array((int) $studentResult->classroom_id, $classroomIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Eager-load all relationships needed for marksheet Print and PDF views.
     *
     * @return array<string, mixed>
     */
    public function loadMarksheetData(StudentResult $studentResult): array
    {
        $studentResult->load([
            'publication.resultScheme.academicYear',
            'publication.resultScheme.schoolClass',
            'publication.resultScheme.schemeExams.exam',
            'publication.publishedBy',
            'student.parents',
            'enrollment',
            'classroom.schoolClass',
            'classroom.shift',
            'classroom.section',
            'classroom.classTeacher',
            'shift',
            'subjects' => fn ($query) => $query->orderBy('is_fourth_subject')->orderBy('id'),
        ]);

        return [
            'studentResult' => $studentResult,
            'publication' => $studentResult->publication,
            'scheme' => $studentResult->publication->resultScheme,
            'student' => $studentResult->student,
            'parents' => $studentResult->student?->parents,
            'classroom' => $studentResult->classroom,
            'isPublished' => $studentResult->publication->status === ResultPublicationStatus::Published,
            'gradingScale' => BangladeshGrading::scale(),
            'generatedAt' => now()->timezone('Asia/Dhaka'),
        ];
    }

    /**
     * Render the Bengali/English mPDF binary and download filename.
     *
     * @return array{content: string, filename: string}
     */
    public function generatePdf(StudentResult $studentResult): array
    {
        $data = $this->loadMarksheetData($studentResult);
        $html = view('results.marksheet-pdf', $data)->render();

        $tempDir = storage_path('app/mpdf-temp');
        File::ensureDirectoryExists($tempDir);

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        // Auto-detect Bengali TTF font if placed in storage/fonts or public/fonts (from Step 14)
        $selectedFont = null;
        $candidateDirs = array_filter([
            storage_path('fonts'),
            public_path('fonts'),
        ], fn (string $dir) => is_dir($dir));

        $fontCandidates = [
            'solaimanlipi' => 'SolaimanLipi.ttf',
            'kalpurush' => 'Kalpurush.ttf',
            'nikosh' => 'Nikosh.ttf',
            'notosansbengali' => 'NotoSansBengali-Regular.ttf',
        ];

        foreach ($candidateDirs as $dir) {
            $fontDirs[] = $dir;

            if ($selectedFont === null) {
                foreach ($fontCandidates as $key => $file) {
                    if (is_file($dir.DIRECTORY_SEPARATOR.$file)) {
                        $fontData[$key] = [
                            'R' => $file,
                            'useOTL' => 0xFF,
                            'useKashida' => 75,
                        ];
                        $selectedFont = $key;
                        break;
                    }
                }
            }
        }

        $mpdfConfig = [
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'tempDir' => $tempDir,
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ];

        if ($selectedFont !== null) {
            $mpdfConfig['default_font'] = $selectedFont;
        }

        $mpdf = new Mpdf($mpdfConfig);
        $mpdf->SetTitle('Academic Transcript - '.($studentResult->student?->student_id ?? 'NGHS'));
        $mpdf->SetAuthor("Nasirabad Girls' High School");

        if (! $data['isPublished']) {
            $mpdf->SetWatermarkText('DRAFT - NOT PUBLISHED');
            $mpdf->showWatermarkText = true;
            $mpdf->watermarkTextAlpha = 0.08;
        }

        $mpdf->WriteHTML($html);

        $studentCode = $studentResult->student?->student_id ?? ('student-'.$studentResult->student_id);
        $year = $data['scheme']->academicYear?->year ?? date('Y');
        $filename = "Marksheet-{$studentCode}-{$year}.pdf";

        return [
            'content' => $mpdf->Output('', 'S'),
            'filename' => $filename,
        ];
    }
}
