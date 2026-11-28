<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStudentParentRequest;
use App\Models\Student;
use App\Models\StudentParent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentParentController extends Controller
{
    public function edit(Student $student): View
    {
        $student->load('parents');

        return view('admin.students.edit-parents', [
            'student' => $student,
            'parents' => $student->parents ?? new StudentParent,
        ]);
    }

    public function update(UpdateStudentParentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->validated();
        $existing = $student->parents;

        $fatherPhoto = $existing?->father_photo;
        if ($request->hasFile('father_photo')) {
            if ($fatherPhoto && str_starts_with($fatherPhoto, 'students/parents/')) {
                Storage::disk('public')->delete($fatherPhoto);
            }
            $fatherPhoto = $request->file('father_photo')->store('students/parents', 'public');
        }

        $motherPhoto = $existing?->mother_photo;
        if ($request->hasFile('mother_photo')) {
            if ($motherPhoto && str_starts_with($motherPhoto, 'students/parents/')) {
                Storage::disk('public')->delete($motherPhoto);
            }
            $motherPhoto = $request->file('mother_photo')->store('students/parents', 'public');
        }

        StudentParent::updateOrCreate(
            ['student_id' => $student->id],
            [
                'father_name_bn' => $validated['father_name_bn'],
                'father_name_en' => $validated['father_name_en'],
                'father_phone' => $validated['father_phone'] ?? null,
                'father_nid' => $validated['father_nid'] ?? null,
                'father_email' => $validated['father_email'] ?? null,
                'father_occupation' => $validated['father_occupation'] ?? null,
                'father_education' => $validated['father_education'] ?? null,
                'father_photo' => $fatherPhoto,

                'mother_name_bn' => $validated['mother_name_bn'],
                'mother_name_en' => $validated['mother_name_en'],
                'mother_phone' => $validated['mother_phone'] ?? null,
                'mother_nid' => $validated['mother_nid'] ?? null,
                'mother_email' => $validated['mother_email'] ?? null,
                'mother_occupation' => $validated['mother_occupation'] ?? null,
                'mother_education' => $validated['mother_education'] ?? null,
                'mother_photo' => $motherPhoto,
            ]
        );

        return redirect()
            ->route('admin.students.show', $student)
            ->with('status', __('Parents information saved successfully.'));
    }
}
