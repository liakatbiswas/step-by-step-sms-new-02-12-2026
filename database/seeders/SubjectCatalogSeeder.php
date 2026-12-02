<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            [
                'subject_code' => '101',
                'subject_name' => 'Bangla 1st Paper',
                'subject_name_bn' => 'বাংলা ১ম পত্র',
                'paper_number' => 1,
                'paper_group_code' => 'BANGLA',
                'display_order' => 10,
            ],
            [
                'subject_code' => '102',
                'subject_name' => 'Bangla 2nd Paper',
                'subject_name_bn' => 'বাংলা ২য় পত্র',
                'paper_number' => 2,
                'paper_group_code' => 'BANGLA',
                'display_order' => 20,
            ],
            [
                'subject_code' => '107',
                'subject_name' => 'English 1st Paper',
                'subject_name_bn' => 'ইংরেজি ১ম পত্র',
                'paper_number' => 1,
                'paper_group_code' => 'ENGLISH',
                'display_order' => 30,
            ],
            [
                'subject_code' => '108',
                'subject_name' => 'English 2nd Paper',
                'subject_name_bn' => 'ইংরেজি ২য় পত্র',
                'paper_number' => 2,
                'paper_group_code' => 'ENGLISH',
                'display_order' => 40,
            ],
            [
                'subject_code' => '109',
                'subject_name' => 'Mathematics',
                'subject_name_bn' => 'গণিত',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 50,
            ],
            [
                'subject_code' => '127',
                'subject_name' => 'Science',
                'subject_name_bn' => 'বিজ্ঞান',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 60,
            ],
            [
                'subject_code' => '150',
                'subject_name' => 'Bangladesh and Global Studies',
                'subject_name_bn' => 'বাংলাদেশ ও বিশ্বপরিচয়',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 70,
            ],
            [
                'subject_code' => '154',
                'subject_name' => 'Information and Communication Technology',
                'subject_name_bn' => 'তথ্য ও যোগাযোগ প্রযুক্তি',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 80,
            ],
            [
                'subject_code' => '111',
                'subject_name' => 'Islam and Moral Education',
                'subject_name_bn' => 'ইসলাম ও নৈতিক শিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 90,
            ],
            [
                'subject_code' => '112',
                'subject_name' => 'Hindu Religion and Moral Education',
                'subject_name_bn' => 'হিন্দুধর্ম ও নৈতিক শিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 95,
            ],
            [
                'subject_code' => '136',
                'subject_name' => 'Physics',
                'subject_name_bn' => 'পদার্থবিজ্ঞান',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 110,
            ],
            [
                'subject_code' => '137',
                'subject_name' => 'Chemistry',
                'subject_name_bn' => 'রসায়ন',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 120,
            ],
            [
                'subject_code' => '138',
                'subject_name' => 'Biology',
                'subject_name_bn' => 'জীববিজ্ঞান',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 130,
            ],
            [
                'subject_code' => '126',
                'subject_name' => 'Higher Mathematics',
                'subject_name_bn' => 'উচ্চতর গণিত',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 140,
            ],
            [
                'subject_code' => '146',
                'subject_name' => 'Accounting',
                'subject_name_bn' => 'হিসাববিজ্ঞান',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 150,
            ],
            [
                'subject_code' => '152',
                'subject_name' => 'Finance and Banking',
                'subject_name_bn' => 'ফিন্যান্স ও ব্যাংকিং',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 160,
            ],
            [
                'subject_code' => '143',
                'subject_name' => 'Business Entrepreneurship',
                'subject_name_bn' => 'ব্যবসায় উদ্যোগ',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 170,
            ],
            [
                'subject_code' => '153',
                'subject_name' => 'History of Bangladesh and World Civilization',
                'subject_name_bn' => 'বাংলাদেশের ইতিহাস ও বিশ্বসভ্যতা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 180,
            ],
            [
                'subject_code' => '110',
                'subject_name' => 'Geography and Environment',
                'subject_name_bn' => 'ভূগোল ও পরিবেশ',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 190,
            ],
            [
                'subject_code' => '140',
                'subject_name' => 'Civics and Citizenship',
                'subject_name_bn' => 'পৌরনীতি ও নাগরিকতা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 200,
            ],
            [
                'subject_code' => '134',
                'subject_name' => 'Agriculture Studies',
                'subject_name_bn' => 'কৃষিশিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 210,
            ],
            [
                'subject_code' => '151',
                'subject_name' => 'Home Science',
                'subject_name_bn' => 'গার্হস্থ্য বিজ্ঞান',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 220,
            ],
            [
                'subject_code' => '113',
                'subject_name' => 'Christian Religion and Moral Education',
                'subject_name_bn' => 'খ্রিষ্টধর্ম ও নৈতিক শিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 97,
            ],
            [
                'subject_code' => '114',
                'subject_name' => 'Buddhist Religion and Moral Education',
                'subject_name_bn' => 'বৌদ্ধধর্ম ও নৈতিক শিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 99,
            ],
            [
                'subject_code' => '141',
                'subject_name' => 'Economics',
                'subject_name_bn' => 'অর্থনীতি',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 175,
            ],
            [
                'subject_code' => '147',
                'subject_name' => 'Physical Education and Health',
                'subject_name_bn' => 'শারীরিক শিক্ষা ও স্বাস্থ্য',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 230,
            ],
            [
                'subject_code' => '148',
                'subject_name' => 'Arts and Crafts',
                'subject_name_bn' => 'চারু ও কারুকলা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 240,
            ],
            [
                'subject_code' => '155',
                'subject_name' => 'Work and Life Oriented Education',
                'subject_name_bn' => 'কর্ম ও জীবনমুখী শিক্ষা',
                'paper_number' => null,
                'paper_group_code' => null,
                'display_order' => 250,
            ],
        ];

        foreach ($subjects as $data) {
            Subject::updateOrCreate(
                ['subject_code' => $data['subject_code']],
                array_merge($data, ['is_active' => true])
            );
        }
    }
}
