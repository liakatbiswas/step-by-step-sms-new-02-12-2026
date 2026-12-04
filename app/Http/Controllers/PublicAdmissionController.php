<?php

namespace App\Http\Controllers;

use App\Enums\AcademicGroup;
use App\Http\Requests\PublicAdmissionRequest;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionOnOff;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Services\ApplicationNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PublicAdmissionController extends Controller
{
    public function create(): View
    {
        $admissionSetting = AdmissionOnOff::current();

        if (! $this->isAdmissionOpen()) {
            return view('public.admission.apply', [
                'isOpen' => false,
                'admissionSetting' => $admissionSetting,
            ]);
        }

        $schoolClasses = SchoolClass::query()->active()->ordered()->get();

        return view('public.admission.apply', [
            'isOpen' => true,
            'admissionSetting' => $admissionSetting,
            'academicYears' => AcademicYear::query()->active()->ordered()->get(),
            'schoolClasses' => $schoolClasses,
            'groupEnabledClassIds' => $schoolClasses->where('has_group', true)->pluck('id')->values()->all(),
            'shifts' => Shift::query()->active()->ordered()->get(),
            'groups' => AcademicGroup::options(),
        ]);
    }

    public function store(
        PublicAdmissionRequest $request,
        ApplicationNumberGenerator $numberGenerator
    ): RedirectResponse {
        if (! $this->isAdmissionOpen()) {
            return redirect()
                ->route('register')
                ->with('error', __('The registration period has ended.'));
        }

        $validated = $request->validated();
        $academicYear = AcademicYear::query()->active()->findOrFail($validated['academic_year_id']);
        $schoolClass = SchoolClass::query()->active()->findOrFail($validated['school_class_id']);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('admissions/photos', 'local')
            : null;

        $fatherPhoto = $request->hasFile('father_photo')
            ? $request->file('father_photo')->store('admissions/parents', 'local')
            : null;
        $motherPhoto = $request->hasFile('mother_photo')
            ? $request->file('mother_photo')->store('admissions/parents', 'local')
            : null;

        $applicationNumber = $numberGenerator->generateForYear($academicYear->year);

        $application = AdmissionApplication::create([
            'application_number' => $applicationNumber,
            'academic_year_id' => $academicYear->id,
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
            'status' => AdmissionApplication::STATUS_PENDING,
            'submitted_at' => now('Asia/Dhaka'),
        ]);

        $signedReceiptUrl = URL::temporarySignedRoute(
            'admission.receipt',
            now()->addMinutes(60),
            ['application' => $application->application_number]
        );

        return redirect()
            ->to($signedReceiptUrl)
            ->with('status', __('Your admission application has been submitted successfully.'));
    }

    public function receipt(AdmissionApplication $application): Response
    {
        $application->load(['academicYear', 'schoolClass', 'preferredShift']);

        $photoUrl = $application->photo_path
            ? private_photo_url($application->photo_path, 15)
            : null;

        return response()
            ->view('public.admission.receipt', [
                'application' => $application,
                'photoUrl' => $photoUrl,
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    private function isAdmissionOpen(): bool
    {
        // Step 12 helper: switch ON + deadline not passed (Asia/Dhaka).
        return AdmissionOnOff::isOn();
    }
}
