<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class PublicSelectedListController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildQueryData($request);

        return view('public.admission.selected-list', [
            'applications' => $data['query']->paginate(50)->withQueryString(),
            'filters' => $data['filters'],
            'academicYears' => $data['academicYears'],
            'schoolClasses' => $data['schoolClasses'],
            'shifts' => $data['shifts'],
            'selectedYear' => $data['selectedYear'],
        ]);
    }

    public function downloadPdf(Request $request): Response
    {
        $data = $this->buildQueryData($request);
        $applications = $data['query']->get();

        $selectedClass = $data['filters']['school_class_id']
            ? $data['schoolClasses']->firstWhere('id', $data['filters']['school_class_id'])
            : null;

        $selectedShift = $data['filters']['shift_id']
            ? $data['shifts']->firstWhere('id', $data['filters']['shift_id'])
            : null;

        $html = view('public.admission.selected-list-pdf', [
            'applications' => $applications,
            'selectedYear' => $data['selectedYear'],
            'selectedClass' => $selectedClass,
            'selectedShift' => $selectedShift,
            'generatedAt' => now('Asia/Dhaka'),
        ])->render();

        $tempDir = storage_path('app/mpdf-temp');
        File::ensureDirectoryExists($tempDir);

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $defaultFontConfig = (new FontVariables)->getDefaults();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tempDir,
            'fontDir' => array_merge($defaultConfig['fontDir'], [storage_path('fonts')]),
            'fontdata' => $defaultFontConfig['fontdata'] + [
                // Noto Sans Bengali (OFL) keeps web and PDF typography identical.
                'notobengali' => [
                    'R' => 'NotoSansBengali-Regular.ttf',
                    'B' => 'NotoSansBengali-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'autoScriptToLang' => true,
            'autoLangToFont' => false,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);

        $mpdf->SetTitle('NGHS Selected Applicants List');
        $mpdf->WriteHTML($html);

        $yearPart = $data['selectedYear']?->year ?? 'all';
        $filename = "nghs-selected-list-{$yearPart}.pdf";

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQueryData(Request $request): array
    {
        $publishedYearIds = AdmissionApplication::query()
            ->publishedSelected()
            ->distinct()
            ->pluck('academic_year_id');

        $academicYears = AcademicYear::query()
            ->whereIn('id', $publishedYearIds)
            ->ordered()
            ->get();

        $defaultYearId = $academicYears->first()?->id;
        $academicYearId = $request->filled('academic_year_id')
            ? $request->integer('academic_year_id')
            : $defaultYearId;

        $filters = [
            'academic_year_id' => $academicYearId,
            'school_class_id' => $request->filled('school_class_id') ? $request->integer('school_class_id') : null,
            'shift_id' => $request->filled('shift_id') ? $request->integer('shift_id') : null,
            'search' => trim((string) $request->string('search')),
        ];

        $query = AdmissionApplication::query()
            ->select('admission_applications.*')
            ->join('school_classes', 'school_classes.id', '=', 'admission_applications.school_class_id')
            ->publishedSelected()
            ->with(['academicYear', 'schoolClass', 'selectedShift'])
            ->when($filters['academic_year_id'], fn ($q, $id) => $q->where('admission_applications.academic_year_id', $id))
            ->when($filters['school_class_id'], fn ($q, $id) => $q->where('admission_applications.school_class_id', $id))
            ->when($filters['shift_id'], fn ($q, $id) => $q->where('admission_applications.selected_shift_id', $id))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('admission_applications.application_number', 'like', "%{$term}%")
                        ->orWhere('admission_applications.student_name_en', 'like', "%{$term}%")
                        ->orWhere('admission_applications.student_name_bn', 'like', "%{$term}%");
                });
            })
            ->orderBy('school_classes.numeric_value')
            ->orderBy('admission_applications.application_number');

        return [
            'query' => $query,
            'filters' => $filters,
            'academicYears' => $academicYears,
            'schoolClasses' => SchoolClass::query()->ordered()->get(),
            'shifts' => Shift::query()->ordered()->get(),
            'selectedYear' => $academicYears->firstWhere('id', $academicYearId),
        ];
    }
}
