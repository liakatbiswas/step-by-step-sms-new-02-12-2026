<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\View\View;

class PublicNoticeController extends Controller
{
    /** Notice board — only published notices managed from the admin panel. */
    public function __invoke(): View
    {
        $notices = Notice::query()->published()->ordered()->get();

        return view('public.notices.index', ['notices' => $notices]);
    }
}
