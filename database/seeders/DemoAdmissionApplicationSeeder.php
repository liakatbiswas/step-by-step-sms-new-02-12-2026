<?php

namespace Database\Seeders;

use App\Enums\AcademicGroup;
use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAdmissionApplicationSeeder extends Seeder
{
    /**
     * Seed realistic demo admission applications covering Pending, Selected (published & unpublished),
     * and Rejected statuses so Public Selected List, PDF export, and Admission Confirmation work immediately.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $academicYear = AcademicYear::query()->current()->first();

        if (! $academicYear) {
            return;
        }

        $classes = SchoolClass::query()
            ->whereIn('numeric_value', [6, 7, 8, 9])
            ->get()
            ->keyBy('numeric_value');

        $morningShift = Shift::query()->where('shift_name', 'Morning')->first()
            ?? Shift::query()->ordered()->first();
        $dayShift = Shift::query()->where('shift_name', 'Day')->first()
            ?? $morningShift;

        if ($classes->isEmpty() || ! $morningShift) {
            return;
        }

        $reviewer = User::role('super-admin')->first();
        $now = now('Asia/Dhaka');
        $year = (int) $academicYear->year;

        $applicants = [
            // 4 Selected + Published (visible immediately on Public Selected List & PDF)
            [
                'serial' => 90001,
                'class' => 6,
                'shift' => $morningShift,
                'group' => null,
                'name_bn' => 'নুসরাত জাহান তানিশা',
                'name_en' => 'Nusrat Jahan Tanisha',
                'dob' => '2014-03-14',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ কামরুল হাসান',
                'father_en' => 'Md. Kamrul Hasan',
                'mother_bn' => 'সালমা আক্তার',
                'mother_en' => 'Salma Akter',
                'guardian_phone' => '01711220001',
                'status' => ApplicationStatus::Selected,
                'published' => true,
                'note' => 'Selected on merit list (Morning Shift).',
            ],
            [
                'serial' => 90002,
                'class' => 6,
                'shift' => $dayShift,
                'group' => null,
                'name_bn' => 'সাদিয়া আফরিন মিম',
                'name_en' => 'Sadia Afrin Mim',
                'dob' => '2014-06-22',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ রফিকুল ইসলাম',
                'father_en' => 'Md. Rafiqul Islam',
                'mother_bn' => 'নাসরিন সুলতানা',
                'mother_en' => 'Nasrin Sultana',
                'guardian_phone' => '01711220002',
                'status' => ApplicationStatus::Selected,
                'published' => true,
                'note' => 'Selected on merit list (Day Shift).',
            ],
            [
                'serial' => 90003,
                'class' => 9,
                'shift' => $morningShift,
                'group' => AcademicGroup::Science,
                'name_bn' => 'অদিতি সাহা',
                'name_en' => 'Aditi Saha',
                'dob' => '2011-01-18',
                'religion' => 'Hinduism',
                'father_bn' => 'সুমন সাহা',
                'father_en' => 'Suman Saha',
                'mother_bn' => 'অনিতা সাহা',
                'mother_en' => 'Anita Saha',
                'guardian_phone' => '01711220003',
                'status' => ApplicationStatus::Selected,
                'published' => true,
                'note' => 'Selected for Class 9 Science.',
            ],
            [
                'serial' => 90004,
                'class' => 9,
                'shift' => $dayShift,
                'group' => AcademicGroup::Humanities,
                'name_bn' => 'তাসনিম তাবাসসুম',
                'name_en' => 'Tasnim Tabassum',
                'dob' => '2011-08-05',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ মাহমুদুল হক',
                'father_en' => 'Md. Mahmudul Haque',
                'mother_bn' => 'রোকেয়া বেগম',
                'mother_en' => 'Rokeya Begum',
                'guardian_phone' => '01711220004',
                'status' => ApplicationStatus::Selected,
                'published' => true,
                'note' => 'Selected for Class 9 Humanities.',
            ],

            // 2 Selected + Unpublished (ready to test bulk publish action)
            [
                'serial' => 90005,
                'class' => 7,
                'shift' => $morningShift,
                'group' => null,
                'name_bn' => 'মেহজাবিন ইসলাম',
                'name_en' => 'Mehjabin Islam',
                'dob' => '2013-04-10',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ সাইফুল ইসলাম',
                'father_en' => 'Md. Saiful Islam',
                'mother_bn' => 'ফারজানা ইয়াসমিন',
                'mother_en' => 'Farjana Yeasmin',
                'guardian_phone' => '01711220005',
                'status' => ApplicationStatus::Selected,
                'published' => false,
                'note' => 'Selected, awaiting list publication.',
            ],
            [
                'serial' => 90006,
                'class' => 8,
                'shift' => $dayShift,
                'group' => null,
                'name_bn' => 'রাফিয়া সুলতানা',
                'name_en' => 'Rafia Sultana',
                'dob' => '2012-09-19',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ জহিরুল ইসলাম',
                'father_en' => 'Md. Zahirul Islam',
                'mother_bn' => 'শামীমা আক্তার',
                'mother_en' => 'Shamima Akter',
                'guardian_phone' => '01711220006',
                'status' => ApplicationStatus::Selected,
                'published' => false,
                'note' => 'Selected, awaiting list publication.',
            ],

            // 4 Pending (ready to test Review -> Select / Reject)
            [
                'serial' => 90007,
                'class' => 6,
                'shift' => $morningShift,
                'group' => null,
                'name_bn' => 'জান্নাতুল ফেরদৌস',
                'name_en' => 'Jannatul Ferdous',
                'dob' => '2014-11-02',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ নজরুল ইসলাম',
                'father_en' => 'Md. Nazrul Islam',
                'mother_bn' => 'রেহানা পারভীন',
                'mother_en' => 'Rehana Parvin',
                'guardian_phone' => '01711220007',
                'status' => ApplicationStatus::Pending,
                'published' => false,
                'note' => null,
            ],
            [
                'serial' => 90008,
                'class' => 6,
                'shift' => $dayShift,
                'group' => null,
                'name_bn' => 'প্রিয়ন্তী রানী দাস',
                'name_en' => 'Priyonti Rani Das',
                'dob' => '2014-02-27',
                'religion' => 'Hinduism',
                'father_bn' => 'প্রদীপ কুমার দাস',
                'father_en' => 'Prodip Kumar Das',
                'mother_bn' => 'মিতা রানী দাস',
                'mother_en' => 'Mita Rani Das',
                'guardian_phone' => '01711220008',
                'status' => ApplicationStatus::Pending,
                'published' => false,
                'note' => null,
            ],
            [
                'serial' => 90009,
                'class' => 9,
                'shift' => $morningShift,
                'group' => AcademicGroup::BusinessStudies,
                'name_bn' => 'সুমাইয়া আক্তার লিজা',
                'name_en' => 'Sumaiya Akter Liza',
                'dob' => '2011-05-12',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ আব্দুল মালেক',
                'father_en' => 'Md. Abdul Malek',
                'mother_bn' => 'তাহমিনা খাতুন',
                'mother_en' => 'Tahmina Khatun',
                'guardian_phone' => '01711220009',
                'status' => ApplicationStatus::Pending,
                'published' => false,
                'note' => null,
            ],
            [
                'serial' => 90010,
                'class' => 7,
                'shift' => $dayShift,
                'group' => null,
                'name_bn' => 'আফসানা মিমি',
                'name_en' => 'Afsana Mimi',
                'dob' => '2013-07-30',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ শফিকুল আলম',
                'father_en' => 'Md. Shafiqul Alam',
                'mother_bn' => 'দিলরুবা আক্তার',
                'mother_en' => 'Dilruba Akter',
                'guardian_phone' => '01711220010',
                'status' => ApplicationStatus::Pending,
                'published' => false,
                'note' => null,
            ],

            // 2 Rejected
            [
                'serial' => 90011,
                'class' => 8,
                'shift' => $morningShift,
                'group' => null,
                'name_bn' => 'মাহিমা আক্তার',
                'name_en' => 'Mahima Akter',
                'dob' => '2012-12-09',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ আনোয়ার হোসেন',
                'father_en' => 'Md. Anwar Hossain',
                'mother_bn' => 'শিরিন সুলতানা',
                'mother_en' => 'Shirin Sultana',
                'guardian_phone' => '01711220011',
                'status' => ApplicationStatus::Rejected,
                'published' => false,
                'note' => 'Incomplete previous school transfer certificate.',
            ],
            [
                'serial' => 90012,
                'class' => 6,
                'shift' => $dayShift,
                'group' => null,
                'name_bn' => 'রাইসা রহমান',
                'name_en' => 'Raisa Rahman',
                'dob' => '2015-04-16',
                'religion' => 'Islam',
                'father_bn' => 'মোঃ হাবিবুর রহমান',
                'father_en' => 'Md. Habibur Rahman',
                'mother_bn' => 'সাবিনা ইয়াসমিন',
                'mother_en' => 'Sabina Yeasmin',
                'guardian_phone' => '01711220012',
                'status' => ApplicationStatus::Rejected,
                'published' => false,
                'note' => 'Age requirement not met for requested class.',
            ],
        ];

        foreach ($applicants as $offset => $item) {
            $schoolClass = $classes->get($item['class']) ?? $classes->first();

            if (! $schoolClass) {
                continue;
            }

            $applicationNumber = sprintf('NGHS-APP-%04d-%05d', $year, $item['serial']);
            $isReviewed = $item['status'] !== ApplicationStatus::Pending;
            $isSelected = $item['status'] === ApplicationStatus::Selected;

            AdmissionApplication::firstOrCreate(
                ['application_number' => $applicationNumber],
                [
                    'academic_year_id' => $academicYear->id,
                    'school_class_id' => $schoolClass->id,
                    'preferred_shift_id' => $item['shift']->id,
                    'selected_shift_id' => $isSelected ? $item['shift']->id : null,
                    'preferred_group' => $item['group'],
                    'selected_group' => $isSelected ? $item['group'] : null,
                    'student_name_bn' => $item['name_bn'],
                    'student_name_en' => $item['name_en'],
                    'gender' => 'female',
                    'date_of_birth' => $item['dob'],
                    'religion' => $item['religion'],
                    'present_address' => 'Nasirabad, Mymensingh',
                    'permanent_address' => 'Mymensingh Sadar, Mymensingh',
                    'birth_registration_no' => '20146125200'.str_pad((string) ($offset + 1), 6, '0', STR_PAD_LEFT),
                    'previous_school_name' => 'Mymensingh Model Primary School',
                    'previous_class' => 'Class '.max(5, $item['class'] - 1),
                    'father_name_bn' => $item['father_bn'],
                    'father_name_en' => $item['father_en'],
                    'father_phone' => $item['guardian_phone'],
                    'father_occupation' => 'Service',
                    'father_education' => 'Graduate',
                    'mother_name_bn' => $item['mother_bn'],
                    'mother_name_en' => $item['mother_en'],
                    'mother_phone' => '018'.substr($item['guardian_phone'], 3),
                    'mother_occupation' => 'Homemaker',
                    'mother_education' => 'Higher Secondary',
                    'guardian_name' => $item['father_en'],
                    'guardian_relation' => 'Father',
                    'guardian_phone' => $item['guardian_phone'],
                    'guardian_occupation' => 'Service',
                    'guardian_address' => 'Nasirabad, Mymensingh',
                    'status' => $item['status'],
                    'review_note' => $item['note'],
                    'reviewed_by' => $isReviewed ? $reviewer?->id : null,
                    'reviewed_at' => $isReviewed ? $now->copy()->subDays(2) : null,
                    'selected_published_at' => ($isSelected && $item['published']) ? $now->copy()->subDay() : null,
                    'submitted_at' => $now->copy()->subDays(5 + $offset),
                ]
            );
        }
    }
}
