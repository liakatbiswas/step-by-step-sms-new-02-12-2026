<?php

namespace App\Actions\Student;

use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use App\Services\StudentIdGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateOldStudentAction
{
    public function __construct(
        private readonly StudentIdGenerator $studentIdGenerator,
    ) {}

    /**
     * Onboard an existing/old student using verified admission year, admission class, and manual serial.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     student: Student,
     *     enrollment: Enrollment,
     *     temporary_password: string,
     *     expires_at: Carbon
     * }
     */
    public function execute(array $data, ?string $photoPath, User $actor): array
    {
        return DB::transaction(function () use ($data, $photoPath, $actor): array {
            $admissionYear = (int) $data['admission_year'];
            $admissionSerial = (int) $data['admission_serial'];
            $admissionClass = SchoolClass::query()->findOrFail($data['admission_school_class_id']);

            $studentId = $this->studentIdGenerator->format($admissionYear, $admissionClass, $admissionSerial);

            // Prevent duplicate serial for the same admission year & class (Master Prompt §31)
            $serialExists = Student::query()
                ->where('student_id', $studentId)
                ->orWhere(function ($q) use ($admissionYear, $admissionClass, $admissionSerial) {
                    $q->where('admission_year', $admissionYear)
                        ->where('admission_school_class_id', $admissionClass->id)
                        ->where('admission_serial', $admissionSerial);
                })
                ->lockForUpdate()
                ->exists();

            if ($serialExists) {
                throw ValidationException::withMessages([
                    'admission_serial' => __('Student ID :id is already in use for this admission year and class.', [
                        'id' => $studentId,
                    ]),
                ]);
            }

            // Lock target classroom to enforce seat capacity & unique roll atomically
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

            $activeCount = Enrollment::query()
                ->where('classroom_id', $classroom->id)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->count();

            $isOverCapacity = $activeCount >= $classroom->capacity;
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

            $plainTemporaryPassword = $this->generateReadableTemporaryPassword();
            $now = now('Asia/Dhaka');
            $expiresAt = $now->copy()->addHours(24);

            $user = User::create([
                'name' => $data['student_name_en'],
                'email' => null,
                'password' => Hash::make($plainTemporaryPassword),
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => $expiresAt,
                'auth_version' => 1,
            ]);
            $user->assignRole('student');

            $student = Student::create([
                'user_id' => $user->id,
                'student_id' => $studentId,
                'admission_year' => $admissionYear,
                'admission_school_class_id' => $admissionClass->id,
                'admission_serial' => $admissionSerial,
                'student_name_bn' => $data['student_name_bn'],
                'student_name_en' => $data['student_name_en'],
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
                'religion' => $data['religion'],
                'present_address' => $data['present_address'],
                'permanent_address' => $data['permanent_address'] ?? null,
                'birth_registration_no' => $data['birth_registration_no'] ?? null,
                'photo_path' => $photoPath,
                'previous_school_name' => $data['previous_school_name'] ?? null,
                'previous_class' => $data['previous_class'] ?? null,
                'status' => StudentStatus::Studying,
                'admitted_at' => $now,
            ]);

            StudentParent::create([
                'student_id' => $student->id,
                'father_name_bn' => $data['father_name_bn'] ?? null,
                'father_name_en' => $data['father_name_en'] ?? null,
                'father_phone' => $data['father_phone'] ?? null,
                'father_nid' => $data['father_nid'] ?? null,
                'father_email' => $data['father_email'] ?? null,
                'father_occupation' => $data['father_occupation'] ?? null,
                'father_education' => $data['father_education'] ?? null,
                'father_photo' => $data['father_photo_path'] ?? null,
                'mother_name_bn' => $data['mother_name_bn'] ?? null,
                'mother_name_en' => $data['mother_name_en'] ?? null,
                'mother_phone' => $data['mother_phone'] ?? null,
                'mother_nid' => $data['mother_nid'] ?? null,
                'mother_email' => $data['mother_email'] ?? null,
                'mother_occupation' => $data['mother_occupation'] ?? null,
                'mother_education' => $data['mother_education'] ?? null,
                'mother_photo' => $data['mother_photo_path'] ?? null,
            ]);

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $classroom->academic_year_id,
                'classroom_id' => $classroom->id,
                'class_roll' => $classRoll,
                'academic_group' => $classroom->schoolClass->has_group ? ($data['academic_group'] ?? null) : null,
                'status' => Enrollment::STATUS_ACTIVE,
                'enrolled_at' => $now->toDateString(),
                'is_capacity_override' => $isCapacityOverride,
                'capacity_override_reason' => $overrideReason,
                'capacity_override_by' => $isCapacityOverride ? $actor->id : null,
                'capacity_override_at' => $isCapacityOverride ? $now : null,
                'created_by' => $actor->id,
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
