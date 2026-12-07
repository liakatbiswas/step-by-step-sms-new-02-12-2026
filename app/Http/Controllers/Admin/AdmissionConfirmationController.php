<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admission\ConfirmAdmissionAction;
use App\Enums\AcademicGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmAdmissionRequest;
use App\Models\AdmissionApplication;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class AdmissionConfirmationController extends Controller
{
    public function create(AdmissionApplication $admissionApplication): View|RedirectResponse
    {
        if ($admissionApplication->status !== AdmissionApplication::STATUS_SELECTED) {
            return redirect()
                ->route('admin.admissions.show', $admissionApplication)
                ->with('error', __('Only selected applications can be confirmed for admission.'));
        }

        $admissionApplication->load(['academicYear', 'schoolClass', 'preferredShift', 'selectedShift']);

        $classrooms = Classroom::query()
            ->active()
            ->where('academic_year_id', $admissionApplication->academic_year_id)
            ->where('school_class_id', $admissionApplication->school_class_id)
            ->with(['shift', 'section'])
            ->withCount('activeEnrollments')
            ->get()
            ->sortBy(fn (Classroom $c) => [
                $c->shift_id === $admissionApplication->selected_shift_id ? 0 : 1,
                $c->shift?->shift_name,
                $c->section?->section_name,
            ])
            ->values();

        return view('admin.admissions.confirm', [
            'application' => $admissionApplication,
            'classrooms' => $classrooms,
            'groups' => AcademicGroup::options(),
            'canOverrideCapacity' => auth()->user()->hasRole('super-admin'),
        ]);
    }

    public function store(
        ConfirmAdmissionRequest $request,
        AdmissionApplication $admissionApplication,
        ConfirmAdmissionAction $confirmAction
    ): RedirectResponse {
        $result = $confirmAction->execute(
            $admissionApplication,
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('admin.students.show', $result['student'])
            ->with('status', __('Admission confirmed and student account created successfully.'))
            ->with('temporary_credentials', [
                'student_id' => $result['student']->student_id,
                'password' => Crypt::encryptString($result['temporary_password']),
                'expires_at' => $result['expires_at']->timezone('Asia/Dhaka')->format('d M Y, h:i A'),
            ]);
    }
}
