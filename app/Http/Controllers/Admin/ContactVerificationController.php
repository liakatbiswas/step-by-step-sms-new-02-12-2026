<?php

namespace App\Http\Controllers\Admin;

use App\Actions\VerifyUserContacts;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->whereKeyNot($request->user()->id)
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->where(fn ($email) => $email->whereNotNull('email')->whereNull('email_verified_at'))
                    ->orWhere(fn ($phone) => $phone->whereNotNull('phone')->whereNull('phone_verified_at'));
            })
            ->with('roles')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.users.verifications', compact('users'));
    }

    public function store(Request $request, User $user, VerifyUserContacts $verify): RedirectResponse
    {
        $data = $request->validate([
            'field' => ['required', 'in:email,phone'],
            'value' => ['required', 'string', 'max:255'],
        ]);

        $verify->handle($user, $request->user(), $data['field'], $data['value']);

        return back()->with('success', __('Contact details verified successfully.'));
    }
}
