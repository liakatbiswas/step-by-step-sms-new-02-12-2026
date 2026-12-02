<?php

namespace Database\Seeders;

use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcademicSubjectSeeder extends Seeder
{
    /**
     * NCTB 2026 Curriculum-based Academic Subjects Seeder (Class 6 to 10).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // ২০২৬ শিক্ষাবর্ষ খুঁজে বের করা ( academic_years টেবিলে 'year' কলাম ব্যবহৃত হয় )
            $academicYear = AcademicYear::query()
                ->where('year', 2026)
                ->first()
                ?? AcademicYear::query()->where('is_current', true)->first();

            if (! $academicYear) {
                throw new RuntimeException('Academic year 2026 not found. Please seed academic_years first.');
            }

            // শ্রেণিগুলো numeric_value বা code অনুযায়ী ম্যাপ করা (৬ থেকে ১০)
            $classes = SchoolClass::whereIn('numeric_value', [6, 7, 8, 9, 10])
                ->get()
                ->keyBy('numeric_value');

            // বিষয়গুলো NCTB বোর্ড কোড অনুযায়ী ম্যাপ করা
            $subjects = Subject::query()->where('is_active', true)->get()->keyBy('subject_code');

            $curriculum = $this->getNctb2026Curriculum();

            foreach ($curriculum as $classNumeric => $subjectRows) {
                $schoolClass = $classes->get($classNumeric);

                if (! $schoolClass) {
                    $this->command?->warn("SchoolClass {$classNumeric} not found. Skipping...");

                    continue;
                }

                $sortOrder = 1;

                foreach ($subjectRows as $row) {
                    $subject = $subjects->get($row['code']);

                    if (! $subject) {
                        $this->command?->warn("Subject code [{$row['code']}] not found for Class {$classNumeric}. Skipping...");

                        continue;
                    }

                    $group = $row['group'] ?? null;
                    $groupKey = $group ?? 'all';

                    AcademicSubject::updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'school_class_id' => $schoolClass->id,
                            'subject_id' => $subject->id,
                            'academic_group_key' => $groupKey,
                        ],
                        [
                            'academic_group' => $group,
                            'is_compulsory' => $row['compulsory'] ?? true,
                            'is_fourth_subject_eligible' => $row['fourth_eligible'] ?? false,
                            'sort_order' => $sortOrder++,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });
    }

    /**
     * NCTB 2026 শ্রেণিভিত্তিক বিষয় তালিকা (বোর্ড কোডসহ)।
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function getNctb2026Curriculum(): array
    {
        // ষষ্ঠ, সপ্তম ও অষ্টম শ্রেণির অভিন্ন বিষয় কাঠামো
        $juniorSecondary = [
            ['code' => '101', 'compulsory' => true],  // বাংলা ১ম পত্র
            ['code' => '102', 'compulsory' => true],  // বাংলা ২য় পত্র
            ['code' => '107', 'compulsory' => true],  // ইংরেজি ১ম পত্র
            ['code' => '108', 'compulsory' => true],  // ইংরেজি ২য় পত্র
            ['code' => '109', 'compulsory' => true],  // গণিত
            ['code' => '127', 'compulsory' => true],  // বিজ্ঞান
            ['code' => '150', 'compulsory' => true],  // বাংলাদেশ ও বিশ্বপরিচয়
            ['code' => '154', 'compulsory' => true],  // তথ্য ও যোগাযোগ প্রযুক্তি (ICT)

            // ধর্ম ও নৈতিক শিক্ষা (শিক্ষার্থীর ধর্ম অনুযায়ী ঐচ্ছিক/নির্বাচিত)
            ['code' => '111', 'compulsory' => false], // ইসলাম শিক্ষা
            ['code' => '112', 'compulsory' => false], // হিন্দুধর্ম শিক্ষা
            ['code' => '113', 'compulsory' => false], // খ্রিষ্টধর্ম শিক্ষা
            ['code' => '114', 'compulsory' => false], // বৌদ্ধধর্ম শিক্ষা

            // ঐচ্ছিক / কর্মমুখী বিষয়
            ['code' => '134', 'compulsory' => false], // কৃষি শিক্ষা
            ['code' => '151', 'compulsory' => false], // গার্হস্থ্য বিজ্ঞান
            ['code' => '147', 'compulsory' => false], // শারীরিক শিক্ষা ও স্বাস্থ্য
            ['code' => '148', 'compulsory' => false], // চারু ও কারুকলা
            ['code' => '155', 'compulsory' => false], // কর্ম ও জীবনমুখী শিক্ষা
        ];

        // নবম ও দশম শ্রেণির বিষয় কাঠামো (বিভাগ বিভাজনসহ)
        $secondaryCommon = [
            ['code' => '101', 'group' => null, 'compulsory' => true],  // বাংলা ১ম পত্র
            ['code' => '102', 'group' => null, 'compulsory' => true],  // বাংলা ২য় পত্র
            ['code' => '107', 'group' => null, 'compulsory' => true],  // ইংরেজি ১ম পত্র
            ['code' => '108', 'group' => null, 'compulsory' => true],  // ইংরেজি ২য় পত্র
            ['code' => '109', 'group' => null, 'compulsory' => true],  // গণিত
            ['code' => '154', 'group' => null, 'compulsory' => true],  // তথ্য ও যোগাযোগ প্রযুক্তি (ICT)
            ['code' => '111', 'group' => null, 'compulsory' => false], // ইসলাম শিক্ষা
            ['code' => '112', 'group' => null, 'compulsory' => false], // হিন্দুধর্ম শিক্ষা
            ['code' => '113', 'group' => null, 'compulsory' => false], // খ্রিষ্টধর্ম শিক্ষা
            ['code' => '114', 'group' => null, 'compulsory' => false], // বৌদ্ধধর্ম শিক্ষা
        ];

        $scienceGroup = [
            ['code' => '150', 'group' => 'science', 'compulsory' => true,  'fourth_eligible' => false], // বাংলাদেশ ও বিশ্বপরিচয়
            ['code' => '136', 'group' => 'science', 'compulsory' => true,  'fourth_eligible' => false], // পদার্থবিজ্ঞান
            ['code' => '137', 'group' => 'science', 'compulsory' => true,  'fourth_eligible' => false], // রসায়ন
            ['code' => '138', 'group' => 'science', 'compulsory' => false, 'fourth_eligible' => true],  // জীববিজ্ঞান (আবশ্যিক বা ৪র্থ বিষয়)
            ['code' => '126', 'group' => 'science', 'compulsory' => false, 'fourth_eligible' => true],  // উচ্চতর গণিত (আবশ্যিক বা ৪র্থ বিষয়)
            ['code' => '134', 'group' => 'science', 'compulsory' => false, 'fourth_eligible' => true],  // কৃষি শিক্ষা (৪র্থ বিষয়)
            ['code' => '151', 'group' => 'science', 'compulsory' => false, 'fourth_eligible' => true],  // গার্হস্থ্য বিজ্ঞান (৪র্থ বিষয়)
        ];

        $humanitiesGroup = [
            ['code' => '127', 'group' => 'humanities', 'compulsory' => true,  'fourth_eligible' => false], // বিজ্ঞান
            ['code' => '153', 'group' => 'humanities', 'compulsory' => true,  'fourth_eligible' => false], // বাংলাদেশের ইতিহাস ও বিশ্বসভ্যতা
            ['code' => '110', 'group' => 'humanities', 'compulsory' => true,  'fourth_eligible' => false], // ভূগোল ও পরিবেশ
            ['code' => '140', 'group' => 'humanities', 'compulsory' => true,  'fourth_eligible' => false], // পৌরনীতি ও নাগরিকতা
            ['code' => '141', 'group' => 'humanities', 'compulsory' => false, 'fourth_eligible' => true],  // অর্থনীতি
            ['code' => '134', 'group' => 'humanities', 'compulsory' => false, 'fourth_eligible' => true],  // কৃষি শিক্ষা
            ['code' => '151', 'group' => 'humanities', 'compulsory' => false, 'fourth_eligible' => true],  // গার্হস্থ্য বিজ্ঞান
        ];

        $businessStudiesGroup = [
            ['code' => '127', 'group' => 'business_studies', 'compulsory' => true,  'fourth_eligible' => false], // বিজ্ঞান
            ['code' => '146', 'group' => 'business_studies', 'compulsory' => true,  'fourth_eligible' => false], // হিসাববিজ্ঞান
            ['code' => '152', 'group' => 'business_studies', 'compulsory' => true,  'fourth_eligible' => false], // ফিন্যান্স ও ব্যাংকিং
            ['code' => '143', 'group' => 'business_studies', 'compulsory' => true,  'fourth_eligible' => false], // ব্যবসায় উদ্যোগ
            ['code' => '134', 'group' => 'business_studies', 'compulsory' => false, 'fourth_eligible' => true],  // কৃষি শিক্ষা
            ['code' => '151', 'group' => 'business_studies', 'compulsory' => false, 'fourth_eligible' => true],  // গার্হস্থ্য বিজ্ঞান
        ];

        $secondaryAll = array_merge(
            $secondaryCommon,
            $scienceGroup,
            $humanitiesGroup,
            $businessStudiesGroup
        );

        return [
            6 => $juniorSecondary,
            7 => $juniorSecondary,
            8 => $juniorSecondary,
            9 => $secondaryAll,
            10 => $secondaryAll,
        ];
    }
}
