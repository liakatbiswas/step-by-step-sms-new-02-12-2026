<?php

namespace Database\Seeders;

use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoParentAndGuardianSeeder extends Seeder
{
    private const DEMO_GUARDIAN_COUNT = 10;

    /**
     * Seed StudentParent records for studying students and verified Guardian accounts
     * linked to demo students so the Guardian Portal and student profiles work out of the box.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $verifier = User::role('super-admin')->first();
        $now = now('Asia/Dhaka');

        $students = Student::query()
            ->where('status', StudentStatus::Studying->value)
            ->orderBy('id')
            ->get();

        if ($students->isEmpty()) {
            return;
        }

        $fatherOccupations = ['Business', 'Government Service', 'Teacher', 'Banker', 'Private Service'];
        $motherOccupations = ['Homemaker', 'Teacher', 'Doctor', 'Government Service', 'Entrepreneur'];

        foreach ($students as $index => $student) {
            $num = $index + 1;
            $phoneSuffix = str_pad((string) $num, 8, '0', STR_PAD_LEFT);

            StudentParent::firstOrCreate(
                ['student_id' => $student->id],
                [
                    'father_name_bn' => 'মোঃ অভিভাবক পিতা '.$num,
                    'father_name_en' => 'Md. Demo Father '.str_pad((string) $num, 3, '0', STR_PAD_LEFT),
                    'father_phone' => '017'.$phoneSuffix,
                    'father_occupation' => $fatherOccupations[$index % count($fatherOccupations)],
                    'father_education' => 'Graduate',
                    'mother_name_bn' => 'মোছাঃ অভিভাবক মাতা '.$num,
                    'mother_name_en' => 'Mst. Demo Mother '.str_pad((string) $num, 3, '0', STR_PAD_LEFT),
                    'mother_phone' => '019'.$phoneSuffix,
                    'mother_occupation' => $motherOccupations[$index % count($motherOccupations)],
                    'mother_education' => 'Higher Secondary',
                ]
            );
        }

        // Create verified Guardian accounts and link 2 wards to each guardian
        // so both single-ward and multi-ward Guardian Portal flows can be tested.
        $guardians = [];

        for ($g = 1; $g <= self::DEMO_GUARDIAN_COUNT; $g++) {
            $email = "guardian{$g}@example.com";
            $phone = '018'.str_pad((string) (10000000 + $g), 8, '0', STR_PAD_LEFT);

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Demo Guardian '.str_pad((string) $g, 2, '0', STR_PAD_LEFT),
                    'password' => 'password',
                    'phone' => $phone,
                    'is_active' => true,
                    'must_change_password' => false,
                ]
            );

            if (! $user->hasRole('guardian')) {
                $user->assignRole('guardian');
            }

            if (
                $user->email_verified_at === null
                || $user->phone_verified_at === null
                || $user->verified_phone !== $user->phone
            ) {
                $user->forceFill([
                    'email_verified_at' => $now,
                    'phone_verified_at' => $now,
                    'verified_phone' => $user->phone,
                ])->save();
            }

            $guardians[] = Guardian::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'occupation' => $fatherOccupations[($g - 1) % count($fatherOccupations)],
                    'address' => 'Nasirabad, Mymensingh',
                    'verified_by' => $verifier?->id,
                    'verified_at' => $now,
                ]
            );
        }

        // Pick students spread across classes (including Class 9-10) so wards have published results too.
        $wardLimit = min($students->count(), self::DEMO_GUARDIAN_COUNT * 2);
        $selectedStudents = $students->take($wardLimit)->values();

        foreach ($selectedStudents as $idx => $student) {
            $guardian = $guardians[$idx % count($guardians)];

            $guardian->students()->syncWithoutDetaching([
                $student->id => [
                    'relationship' => $idx % 2 === 0 ? 'Father' : 'Mother',
                    'is_primary' => true,
                    'linked_by' => $verifier?->id,
                    'linked_at' => $now,
                ],
            ]);
        }
    }
}
