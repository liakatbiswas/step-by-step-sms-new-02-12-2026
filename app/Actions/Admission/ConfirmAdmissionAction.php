<?php

namespace App\Actions\Admission;

use App\Enums\StudentStatus;
use App\Models\AdmissionApplication;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use App\Services\StudentIdGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ConfirmAdmissionAction
{
    public function __construct(
        private readonly StudentIdGenerator $studentIdGenerator,
    ) {}

    /**
     * Confirm a selected admission application atomically.
     *
     * @param  array<string, mixed>  $data
     * @return array{student: Student, enrollment: Enrollment, temporary_password: string, expires_at: Carbon}
     */
    public function execute(AdmissionApplication $application, array $data, User $actor): array
    {
        return DB::transaction(function () use ($application, $data, $actor): array {
            $lockedApplication = AdmissionApplication::query()
                ->with(['academicYear', 'schoolClass'])
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplication->status !== AdmissionApplication::STATUS_SELECTED) {
                throw ValidationException::withMessages([
                    'application' => __('Only selected applications can be confirmed for admission.'),
                ]);
            }

            if ($lockedApplication->admitted_student_id !== null) {
                throw ValidationException::withMessages([
                    'application' => __('This application has already been admitted.'),
                ]);
            }

            if (! $lockedApplication->academicYear?->is_active) {
                throw ValidationException::withMessages([
                    'application' => __('Admission cannot be confirmed because the selected academic year is inactive.'),
                ]);
            }

            $classroom = Classroom::query()
                ->with(['academicYear', 'schoolClass', 'shift', 'section'])
                ->whereKey($data['classroom_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $classroom->is_active) {
                throw ValidationException::withMessages([
                    'classroom_id' => __('The selected classroom is inactive.'),
                ]);
            }

            if (
                $classroom->academic_year_id !== $lockedApplication->academic_year_id
                || $classroom->school_class_id !== $lockedApplication->school_class_id
            ) {
                throw ValidationException::withMessages([
                    'classroom_id' => __('The selected classroom does not match the applicant\'s academic year and class.'),
                ]);
            }

            // Check duplicate class roll in this classroom
            $classRoll = (int) $data['class_roll'];
            $rollExists = Enrollment::query()
                ->where('classroom_id', $classroom->id)
                ->where('class_roll', $classRoll)
                ->exists();

            if ($rollExists) {
                throw ValidationException::withMessages([
                    'class_roll' => __('This class roll is already assigned in the selected classroom.'),
                ]);
            }

            // Check seat capacity & Super Admin override rule (Master Prompt §29)
            $activeCount = Enrollment::query()
                ->where('classroom_id', $classroom->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->count();

            // A capacity of 0 means "not configured / unlimited", matching promotion semantics.
            $isOverCapacity = $classroom->capacity > 0 && $activeCount >= $classroom->capacity;
            $isCapacityOverride = false;
            $overrideReason = null;

            if ($isOverCapacity) {
                if (! $actor->hasRole('super-admin')) {
                    throw ValidationException::withMessages([
                        'classroom_id' => __('This classroom has reached its seat capacity (:used/:capacity). Only Super Admin can approve extra admission.', [
                            'used' => $activeCount,
                            'capacity' => $classroom->capacity,
                        ]),
                    ]);
                }

                if (empty($data['override_capacity']) || empty($data['capacity_override_reason'])) {
                    throw ValidationException::withMessages([
                        'capacity_override_reason' => __('This classroom is full (:used/:capacity). Check capacity override and provide a mandatory reason.', [
                            'used' => $activeCount,
                            'capacity' => $classroom->capacity,
                        ]),
                    ]);
                }

                $isCapacityOverride = true;
                $overrideReason = trim((string) $data['capacity_override_reason']);
            }

            $schoolClass = $lockedApplication->schoolClass;
            $admissionYear = $lockedApplication->academicYear->year;
            $generated = $this->studentIdGenerator->generateNext($admissionYear, $schoolClass);

            $plainTemporaryPassword = $this->generateReadableTemporaryPassword();
            $now = now('Asia/Dhaka');
            $expiresAt = $now->copy()->addHours(24);

            // Create Student User account (no email required; login via Student ID)
            $user = User::create([
                'name' => $lockedApplication->student_name_en,
                'email' => null,
                'password' => Hash::make($plainTemporaryPassword),
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => $expiresAt,
                'auth_version' => 1,
            ]);
            $user->assignRole('student');

            // Create Permanent Student record
            $student = Student::create([
                'user_id' => $user->id,
                'student_id' => $generated['student_id'],
                'admission_year' => $admissionYear,
                'admission_school_class_id' => $schoolClass->id,
                'admission_serial' => $generated['serial'],
                'student_name_bn' => $lockedApplication->student_name_bn,
                'student_name_en' => $lockedApplication->student_name_en,
                'gender' => $lockedApplication->gender,
                'date_of_birth' => $lockedApplication->date_of_birth,
                'religion' => $lockedApplication->religion,
                'present_address' => $lockedApplication->present_address,
                'permanent_address' => $lockedApplication->permanent_address,
                'birth_registration_no' => $lockedApplication->birth_registration_no,
                'photo_path' => $lockedApplication->photo_path,
                'previous_school_name' => $lockedApplication->previous_school_name,
                'previous_class' => $lockedApplication->previous_class,
                'status' => StudentStatus::Studying,
                'admitted_at' => $now,
            ]);

            StudentParent::create([
                'student_id' => $student->id,
                'father_name_bn' => $lockedApplication->father_name_bn,
                'father_name_en' => $lockedApplication->father_name_en,
                'father_phone' => $lockedApplication->father_phone,
                'father_nid' => $lockedApplication->father_nid,
                'father_email' => $lockedApplication->father_email,
                'father_occupation' => $lockedApplication->father_occupation,
                'father_education' => $lockedApplication->father_education,
                'father_photo' => $lockedApplication->father_photo,
                'mother_name_bn' => $lockedApplication->mother_name_bn,
                'mother_name_en' => $lockedApplication->mother_name_en,
                'mother_phone' => $lockedApplication->mother_phone,
                'mother_nid' => $lockedApplication->mother_nid,
                'mother_email' => $lockedApplication->mother_email,
                'mother_occupation' => $lockedApplication->mother_occupation,
                'mother_education' => $lockedApplication->mother_education,
                'mother_photo' => $lockedApplication->mother_photo,
            ]);

            // Create Academic Enrollment
            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $classroom->academic_year_id,
                'classroom_id' => $classroom->id,
                'class_roll' => $classRoll,
                'academic_group' => $schoolClass->has_group ? ($data['academic_group'] ?? null) : null,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => $now->toDateString(),
                'is_capacity_override' => $isCapacityOverride,
                'capacity_override_reason' => $overrideReason,
                'capacity_override_by' => $isCapacityOverride ? $actor->id : null,
                'capacity_override_at' => $isCapacityOverride ? $now : null,
                'created_by' => $actor->id,
            ]);

            // Finalize Application
            $lockedApplication->update([
                'status' => AdmissionApplication::STATUS_ADMITTED,
                'selected_shift_id' => $classroom->shift_id,
                'selected_group' => $schoolClass->has_group ? ($data['academic_group'] ?? $lockedApplication->selected_group) : null,
                'admitted_student_id' => $student->id,
                'admitted_by' => $actor->id,
                'admitted_at' => $now,
            ]);

            return [
                'student' => $student,
                'enrollment' => $enrollment,
                'temporary_password' => $plainTemporaryPassword,
                'expires_at' => $expiresAt,
            ];
        });
    }

    private function generateReadableTemporaryPassword(int $length = 10): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $password = '';
        $maxIndex = strlen($chars) - 1;

        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, $maxIndex)];
        }

        return $password;
    }
}
