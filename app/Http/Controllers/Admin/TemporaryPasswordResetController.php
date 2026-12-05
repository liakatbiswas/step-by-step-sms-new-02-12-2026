<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Auth\ResetStudentOrGuardianPasswordAction;
use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TemporaryPasswordResetController extends Controller
{
    public function resetStudent(
        Request $request,
        Student $student,
        ResetStudentOrGuardianPasswordAction $resetAction
    ): RedirectResponse {
        $student->load('user');

        $result = $resetAction->execute($student->user, $request->user());

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Student temporary password reset successfully. Active sessions have been revoked.'))
            ->with('temporary_credentials', [
                'student_id' => $student->student_id,
                'password' => \\Illuminate\\Support\\Facades\\Crypt::encryptString($result['temporary_password']),
                'expires_at' => $result['expires_at']->timezone('Asia/Dhaka')->format('d M Y, h:i A'),
            ]);
    }

    public function resetGuardian(
        Request $request,
        Guardian $guardian,
        ResetStudentOrGuardianPasswordAction $resetAction
    ): RedirectResponse {
        $guardian->load('user');

        $result = $resetAction->execute($guardian->user, $request->user());

        return redirect()
            ->route('admin.guardians.show', $guardian)
            ->with('status', __('Guardian temporary password reset successfully. Active sessions have been revoked.'))
            ->with('guardian_temporary_credentials', [
                'name' => $guardian->user->name,
                'phone' => $guardian->user->verified_phone,
                'password' => \\Illuminate\\Support\\Facades\\Crypt::encryptString($result['temporary_password']),
                'expires_at' => $result['expires_at']->timezone('Asia/Dhaka')->format('d M Y, h:i A'),
            ]);
    }
}
