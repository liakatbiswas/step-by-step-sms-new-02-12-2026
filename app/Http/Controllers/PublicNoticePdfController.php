<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves notice PDFs from private storage; drafts stay hidden from the public. */
class PublicNoticePdfController extends Controller
{
    public function __invoke(Notice $notice): StreamedResponse
    {
        abort_unless(
            $notice->is_published || auth()->user()?->can('site-content.manage'),
            404
        );

        abort_unless($notice->hasPdf(), 404);

        return Storage::disk('local')->response(
            $notice->pdf_path,
            $notice->pdfFilename(),
            ['Content-Type' => 'application/pdf']
        );
    }
}
