<?php

namespace App\Http\Controllers;

use App\Models\AdmissionOnOff;
use Illuminate\Contracts\View\View;

class RegisterController extends Controller
{
    public function __invoke(): View
    {
        return AdmissionOnOff::isOn()
            ? view('admissions.create')
            : view('auth.registration-closed');
    }
}
