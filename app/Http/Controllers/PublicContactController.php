<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\View\View;

class PublicContactController extends Controller
{
    /** Public contact page — shows the single record managed from the admin panel. */
    public function __invoke(): View
    {
        return view('public.contacts.index', [
            'contact' => Contact::query()->published()->first(),
        ]);
    }
}
