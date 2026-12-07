<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewAdmissionApplicationRequest;
use App\Http\Requests\Admin\UpdateAdmissionApplicationRequest;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdmissionApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'academic_year_id' => $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null,
            'school_class_id' => $request->filled('school_class_id') ? $request->integer('school_class_id') : null,
            'shift_id' => $request->filled('shift_id') ? $request->integer('shift_id') : null,
            'status' => trim((string) $request->string('status')),
        ];

        $baseQuery = AdmissionApplication::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $term = $filters['search'];
                $query->where(function ($sub) use ($term) {
                    $sub->where('application_number', 'like', "%{$term}%")
                        ->orWhere('student_name_en', 'like', "%{$term}%")
                        ->orWhere('student_name_bn', 'like', "%{$term}%")
                        ->orWhere('guardian_phone', 'like', "%{$term}%");
                });
            })
            ->when($filters['academic_year_id'], fn ($q, $id) => $q->where('academic_year_id', $id))
            ->when($filters['school_class_id'], fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($filters['shift_id'], function ($q, $id) {
                $q->where(function ($sub) use ($id) {
                    $sub->where('preferred_shift_id', $id)
                        ->orWhere('selected_shift_id', $id);
                });
            });

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', AdmissionApplication::STATUS_PENDING)->count(),
            'selected' => (clone $baseQuery)->where('status', AdmissionApplication::STATUS_SELECTED)->count(),
            'published' => (clone $baseQuery)->publishedSelected()->count(),
            'rejected' => (clone $baseQuery)->where('status', AdmissionApplication::STATUS_REJECTED)->count(),
        ];

        $applications = (clone $baseQuery)
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->with(['academicYear', 'schoolClass', 'preferredShift', 'selectedShift'])
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.admissions.index', [
            'applications' => $applications,
            'filters' => $filters,
            'counts' => $counts,
            'academicYears' => AcademicYear::query()->ordered()->get(),
            'schoolClasses' => SchoolClass::query()->ordered()->get(),
            'shifts' => Shift::query()->ordered()->get(),
        ]);
    }

    public function show(AdmissionApplication $admissionApplication): View
    {
        $admissionApplication->load([
            'academicYear',
            'schoolClass',
            'preferredShift',
            'selectedShift',
            'reviewer',
        ]);

        return view('admin.admissions.show', [
            'application' => $admissionApplication,
            'shifts' => Shift::query()->active()->ordered()->get(),
            'groups' => AcademicGroup::options(),
        ]);
    }

    public function edit(AdmissionApplication $admissionApplication): View|RedirectResponse
    {
        if (! $admissionApplication->isEditable()) {
            return redirect()
                ->route('admin.admissions.show', $admissionApplication)
                ->with('error', __('Admitted applications cannot be edited here.'));
        }

        $schoolClasses = SchoolClass::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $admissionApplication->school_class_id))
            ->ordered()
            ->get();

        $shifts = Shift::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $admissionApplication->preferred_shift_id))
            ->ordered()
            ->get();

        return view('admin.admissions.edit', [
            'application' => $admissionApplication->load(['academicYear', 'schoolClass']),
            'schoolClasses' => $schoolClasses,
            'groupEnabledClassIds' => $schoolClasses->where('has_group', true)->pluck('id')->values()->all(),
            'shifts' => $shifts,
            'groups' => AcademicGroup::options(),
        ]);
    }

    public function update(
        UpdateAdmissionApplicationRequest $request,
        AdmissionApplication $admissionApplication
    ): RedirectResponse {
        if (! $admissionApplication->isEditable()) {
            return redirect()
                ->route('admin.admissions.show', $admissionApplication)
                ->with('error', __('Admitted applications cannot be edited here.'));
        }

        $validated = $request->validated();
        $schoolClass = SchoolClass::query()->findOrFail($validated['school_class_id']);

        $photoPath = $admissionApplication->photo_path;

        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('admissions/photos', 'local');
        }

        $fatherPhoto = $admissionApplication->father_photo;
        if ($request->hasFile('father_photo')) {
            if ($fatherPhoto) {
                Storage::disk('local')->delete($fatherPhoto);
            }
            $fatherPhoto = $request->file('father_photo')->store('admissions/parents', 'local');
        }

        $motherPhoto = $admissionApplication->mother_photo;
        if ($request->hasFile('mother_photo')) {
            if ($motherPhoto) {
                Storage::disk('local')->delete($motherPhoto);
            }
            $motherPhoto = $request->file('mother_photo')->store('admissions/parents', 'local');
        }

        $updateData = [
            'school_class_id' => $schoolClass->id,
            'preferred_shift_id' => $validated['preferred_shift_id'],
            'preferred_group' => $schoolClass->has_group ? $validated['preferred_group'] : null,
            'student_name_bn' => $validated['student_name_bn'],
            'student_name_en' => $validated['student_name_en'],
            'gender' => $validated['gender'],
            'date_of_birth' => $validated['date_of_birth'],
            'religion' => $validated['religion'],
            'present_address' => $validated['present_address'],
            'permanent_address' => $validated['permanent_address'] ?? null,
            'birth_registration_no' => $validated['birth_registration_no'] ?? null,
            'photo_path' => $photoPath,
            'previous_school_name' => $validated['previous_school_name'] ?? null,
            'previous_class' => $validated['previous_class'] ?? null,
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
            'guardian_name' => $validated['guardian_name'],
            'guardian_relation' => $validated['guardian_relation'],
            'guardian_phone' => $validated['guardian_phone'],
            'guardian_email' => $validated['guardian_email'] ?? null,
            'guardian_occupation' => $validated['guardian_occupation'] ?? null,
            'guardian_address' => $validated['guardian_address'] ?? null,
        ];

        if (! $schoolClass->has_group) {
            $updateData['selected_group'] = null;
        }

        $admissionApplication->update($updateData);

        return redirect()
            ->route('admin.admissions.show', $admissionApplication)
            ->with('status', __('Admission application updated successfully.'));
    }

    public function review(
        ReviewAdmissionApplicationRequest $request,
        AdmissionApplication $admissionApplication
    ): RedirectResponse {
        if (! $admissionApplication->isEditable()) {
            return redirect()
                ->route('admin.admissions.show', $admissionApplication)
                ->with('error', __('Admitted applications cannot be changed here.'));
        }

        $validated = $request->validated();
        $isSelected = $validated['status'] === AdmissionApplication::STATUS_SELECTED->value;
        $hasGroup = (bool) $admissionApplication->schoolClass?->has_group;

        $admissionApplication->update([
            'status' => $validated['status'],
            'selected_shift_id' => $isSelected ? $validated['selected_shift_id'] : null,
            'selected_group' => ($isSelected && $hasGroup) ? $validated['selected_group'] : null,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now('Asia/Dhaka'),
            'selected_published_at' => $isSelected ? $admissionApplication->selected_published_at : null,
        ]);

        return redirect()
            ->route('admin.admissions.show', $admissionApplication)
            ->with('status', __('Application review decision saved successfully.'));
    }

    public function publishSelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        $affected = AdmissionApplication::query()
            ->where('academic_year_id', $validated['academic_year_id'])
            ->when($validated['school_class_id'] ?? null, fn ($q, $id) => $q->where('school_class_id', $id))
            ->where('status', AdmissionApplication::STATUS_SELECTED)
            ->whereNull('selected_published_at')
            ->update([
                'selected_published_at' => now('Asia/Dhaka'),
            ]);

        if ($affected === 0) {
            return redirect()
                ->back()
                ->with('error', __('No unpublished selected applications found for the chosen filter.'));
        }

        return redirect()
            ->back()
            ->with('status', __(':count selected application(s) published to the public list.', ['count' => $affected]));
    }

    public function unpublishSelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        $affected = AdmissionApplication::query()
            ->where('academic_year_id', $validated['academic_year_id'])
            ->when($validated['school_class_id'] ?? null, fn ($q, $id) => $q->where('school_class_id', $id))
            ->where('status', AdmissionApplication::STATUS_SELECTED)
            ->whereNotNull('selected_published_at')
            ->update([
                'selected_published_at' => null,
            ]);

        if ($affected === 0) {
            return redirect()
                ->back()
                ->with('error', __('No published selected applications found for the chosen filter.'));
        }

        return redirect()
            ->back()
            ->with('status', __(':count selected application(s) unpublished from the public list.', ['count' => $affected]));
    }
}
