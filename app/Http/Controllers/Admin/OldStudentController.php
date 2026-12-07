<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Student\CreateOldStudentAction;
use App\Enums\AcademicGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateOldStudentRequest;
use App\Models\Classroom;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class OldStudentController extends Controller
{
    public function create(Request $request): View
    {
        $checkQuery = trim((string) $request->string('check_query'));
        $existingMatches = collect();

        if ($checkQuery !== '') {
            $existingMatches = Student::query()
                ->with(['activeEnrollment.classroom.schoolClass', 'activeEnrollment.classroom.shift', 'activeEnrollment.classroom.section'])
                ->where(function ($q) use ($checkQuery) {
                    $q->where('student_id', 'like', "%{$checkQuery}%")
                        ->orWhere('student_name_en', 'like', "%{$checkQuery}%")
                        ->orWhere('student_name_bn', 'like', "%{$checkQuery}%")
                        ->orWhere('birth_registration_no', 'like', "%{$checkQuery}%");
                })
                ->limit(10)
                ->get();
        }

        $schoolClasses = SchoolClass::query()->ordered()->get();

        $classrooms = Classroom::query()
            ->select('classrooms.*')
            ->join('academic_years', 'academic_years.id', '=', 'classrooms.academic_year_id')
            ->join('school_classes', 'school_classes.id', '=', 'classrooms.school_class_id')
            ->join('shifts', 'shifts.id', '=', 'classrooms.shift_id')
            ->join('sections', 'sections.id', '=', 'classrooms.section_id')
            ->where('classrooms.is_active', true)
            ->with(['academicYear', 'schoolClass', 'shift', 'section'])
            ->withCount('activeEnrollments')
            ->orderByDesc('academic_years.year')
            ->orderBy('school_classes.numeric_value')
            ->orderBy('shifts.shift_name')
            ->orderBy('sections.section_name')
            ->get();

        return view('admin.students.create-old', [
            'checkQuery' => $checkQuery,
            'existingMatches' => $existingMatches,
            'schoolClasses' => $schoolClasses,
            'classrooms' => $classrooms,
            'groups' => AcademicGroup::options(),
            'canOverrideCapacity' => auth()->user()->hasRole('super-admin'),
        ]);
    }

    public function store(
        CreateOldStudentRequest $request,
        CreateOldStudentAction $createAction
    ): RedirectResponse {
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('students/photos', 'local')
            : null;
        $fatherPhotoPath = $request->hasFile('father_photo')
            ? $request->file('father_photo')->store('students/parents', 'local')
            : null;
        $motherPhotoPath = $request->hasFile('mother_photo')
            ? $request->file('mother_photo')->store('students/parents', 'local')
            : null;

        $payload = array_merge($request->validated(), [
            'father_photo_path' => $fatherPhotoPath,
            'mother_photo_path' => $motherPhotoPath,
        ]);

        try {
            $result = $createAction->execute($payload, $photoPath, $request->user());
        } catch (Throwable $e) {
            foreach (array_filter([$photoPath, $fatherPhotoPath, $motherPhotoPath]) as $uploaded) {
                Storage::disk('local')->delete($uploaded);
            }

            throw $e;
        }

        return redirect()
            ->route('admin.students.show', $result['student'])
            ->with('status', __('Old student record and login account created successfully.'))
            ->with('temporary_credentials', [
                'student_id' => $result['student']->student_id,
                'password' => Crypt::encryptString($result['temporary_password']),
                'expires_at' => $result['expires_at']->timezone('Asia/Dhaka')->format('d M Y, h:i A'),
            ]);
    }
}
