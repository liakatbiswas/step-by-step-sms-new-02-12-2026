<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Guardian\LinkGuardianToStudentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LinkGuardianRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentGuardianController extends Controller
{
    public function create(Request $request, Student $student): View
    {
        $student->load(['admissionApplication', 'guardians.user']);

        $lookupPhone = preg_replace('/\s+/', '', trim((string) $request->string('lookup_phone')));
        $defaultPhone = $lookupPhone !== ''
            ? $lookupPhone
            : ($student->admissionApplication?->guardian_phone ?? '');

        $existingUser = null;
        if (preg_match('/^01[3-9]\d{8}$/', $defaultPhone) === 1) {
            $existingUser = User::query()
                ->with(['guardian', 'roles'])
                ->where('verified_phone', $defaultPhone)
                ->first();
        }

        return view('admin.guardians.link', [
            'student' => $student,
            'application' => $student->admissionApplication,
            'lookupPhone' => $defaultPhone,
            'existingUser' => $existingUser,
            'canAttachExistingRole' => auth()->user()->hasRole('super-admin')
                || auth()->user()->can('guardians.attach-existing-role'),
        ]);
    }

    public function store(
        LinkGuardianRequest $request,
        Student $student,
        LinkGuardianToStudentAction $linkAction
    ): RedirectResponse {
        $result = $linkAction->execute($student, $request->validated(), $request->user());

        $redirect = redirect()->route('admin.students.show', $student);

        if ($result['created_new_account'] && $result['temporary_password']) {
            return $redirect
                ->with('status', __('Guardian verified, account created, and linked to student successfully.'))
                ->with('guardian_temporary_credentials', [
                    'name' => $result['guardian']->user->name,
                    'phone' => $result['guardian']->user->verified_phone,
                    'password' => $result['temporary_password'],
                    'expires_at' => $result['expires_at']->timezone('Asia/Dhaka')->format('d M Y, h:i A'),
                ]);
        }

        if ($result['attached_guardian_role']) {
            return $redirect->with(
                'status',
                __('Guardian role attached to the existing user account and linked to student successfully.')
            );
        }

        return $redirect->with(
            'status',
            __('Existing guardian account linked to student successfully.')
        );
    }

    public function destroy(Student $student, Guardian $guardian): RedirectResponse
    {
        $student->guardians()->detach($guardian->id);

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Guardian unlinked from this student.'));
    }
}
