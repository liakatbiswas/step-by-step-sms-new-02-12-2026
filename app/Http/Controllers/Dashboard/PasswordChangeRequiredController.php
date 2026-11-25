<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PasswordChangeRequiredController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard')->with('status', __('Password updated successfully.'));
        }

        return view('auth.change-password-required');
    }
}
