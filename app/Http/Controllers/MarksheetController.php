<?php

namespace App\Http\Controllers;

use App\Models\StudentResult;
use App\Services\MarksheetPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MarksheetController extends Controller
{
    public function __construct(
        private readonly MarksheetPdfService $marksheetService,
    ) {}

    public function print(Request $request, StudentResult $studentResult): View
    {
        abort_unless(
            $this->marksheetService->canAccess($request->user(), $studentResult),
            403,
            __('You are not authorized to view this marksheet.')
        );

        $data = $this->marksheetService->loadMarksheetData($studentResult);

        return view('results.marksheet-print', $data);
    }

    public function pdf(Request $request, StudentResult $studentResult): Response
    {
        abort_unless(
            $this->marksheetService->canAccess($request->user(), $studentResult),
            403,
            __('You are not authorized to download this marksheet.')
        );

        $pdf = $this->marksheetService->generatePdf($studentResult);
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($pdf['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$pdf['filename'].'"',
        ]);
    }
}
