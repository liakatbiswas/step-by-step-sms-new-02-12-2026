<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Enrollment\ChangeClassRollAction;
use App\Actions\Enrollment\ChangeStudentGroupAction;
use App\Actions\Enrollment\TransferStudentClassroomAction;
use App\Actions\Student\ChangeStudentStatusAction;
use App\Enums\AcademicGroup;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeClassRollRequest;
use App\Http\Requests\Admin\ChangeStudentGroupRequest;
use App\Http\Requests\Admin\ChangeStudentStatusRequest;
use App\Http\Requests\Admin\TransferStudentClassroomRequest;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentAcademicActionController extends Controller
{
    public function edit(Student $student): View
    {
        $student->load([
            'activeEnrollment.academicYear',
            'activeEnrollment.classroom.schoolClass',
            'activeEnrollment.classroom.shift',
            'activeEnrollment.classroom.section',
        ]);

        $activeEnrollment = $student->activeEnrollment;
        $transferDestinations = collect();

        if ($activeEnrollment?->classroom) {
            $transferDestinations = Classroom::query()
                ->active()
                ->where('academic_year_id', $activeEnrollment->classroom->academic_year_id)
                ->where('school_class_id', $activeEnrollment->classroom->school_class_id)
                ->where('id', '!=', $activeEnrollment->classroom_id)
                ->with(['shift', 'section'])
                ->withCount('activeEnrollments')
                ->get()
                ->sortBy(fn (Classroom $c) => [$c->shift?->shift_name, $c->section?->section_name])
                ->values();
        }

        return view('admin.students.academic-actions', [
            'student' => $student,
            'activeEnrollment' => $activeEnrollment,
            'transferDestinations' => $transferDestinations,
            'groups' => AcademicGroup::options(),
            'statuses' => StudentStatus::options(),
            'canOverrideCapacity' => auth()->user()->hasRole('super-admin'),
            'today' => now('Asia/Dhaka')->toDateString(),
        ]);
    }

    public function updateRoll(
        ChangeClassRollRequest $request,
        Student $student,
        ChangeClassRollAction $action
    ): RedirectResponse {
        $action->execute($student, $request->validated(), $request->user());

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Student class roll updated successfully.'));
    }

    public function transfer(
        TransferStudentClassroomRequest $request,
        Student $student,
        TransferStudentClassroomAction $action
    ): RedirectResponse {
        $action->execute($student, $request->validated(), $request->user());

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Student transferred to the new classroom successfully.'));
    }

    public function updateGroup(
        ChangeStudentGroupRequest $request,
        Student $student,
        ChangeStudentGroupAction $action
    ): RedirectResponse {
        $action->execute($student, $request->validated(), $request->user());

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Student academic group updated successfully.'));
    }

    public function updateStatus(
        ChangeStudentStatusRequest $request,
        Student $student,
        ChangeStudentStatusAction $action
    ): RedirectResponse {
        $action->execute($student, $request->validated(), $request->user());

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Student status updated successfully. Login status was not altered automatically.'));
    }
}
