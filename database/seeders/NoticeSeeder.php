<?php

namespace Database\Seeders;

use App\Models\Notice;
use Illuminate\Database\Seeder;

class NoticeSeeder extends Seeder
{
    /**
     * Sample public notices. After seeding, staff manage these from
     * admin/notices instead of editing source files.
     */
    public function run(): void
    {
        $notices = [
            [
                'date' => '2026-12-01',
                'category_en' => 'Academic',
                'category_bn' => 'শিক্ষিক',
                'title_en' => 'Annual examination schedule',
                'title_bn' => 'বার্ষিক পরীক্ষার সময়সূচি',
                'body_en' => 'The annual examination routine has been published. Students should collect their admit cards from the office.',
                'body_bn' => 'বার্ষিক পরীক্ষার সময়সূচি প্রকাশিত হয়েছে। শিক্ষার্থীরা অফিস থেকে প্রবেশপত্র সংগ্রহ করবেন।',
            ],
            [
                'date' => '2026-11-20',
                'category_en' => 'Admission',
                'category_bn' => 'ভর্তি',
                'title_en' => 'Admission window open',
                'title_bn' => 'ভর্তি প্রক্রিয়া চালু',
                'body_en' => 'Online admission applications are open for the next academic year. Apply from the admission page.',
                'body_bn' => 'আগামী শিক্ষাবর্ষের জন্য অনলাইন ভর্তি আবেদন চালু আছে। ভর্তি পেইজ থেকে আবেদন করুন।',
            ],
            [
                'date' => '2026-11-05',
                'category_en' => 'Result',
                'category_bn' => 'ফলাফল',
                'title_en' => 'Published results now available',
                'title_bn' => 'প্রকাশিত ফলাফল দেখা যাচ্ছে',
                'body_en' => 'Published results can be viewed by students and guardians through their respective portals.',
                'body_bn' => 'প্রকাশিত ফলাফল শিক্ষার্থী ও অভিভাবকগণ নিজ নিজ পোর্টালে দেখতে পারবেন।',
            ],
        ];

        foreach ($notices as $notice) {
            Notice::firstOrCreate(
                ['title_en' => $notice['title_en'], 'published_date' => $notice['date']],
                [
                    'title_bn' => $notice['title_bn'],
                    'body_en' => $notice['body_en'],
                    'body_bn' => $notice['body_bn'],
                    'category_en' => $notice['category_en'],
                    'category_bn' => $notice['category_bn'],
                    'is_published' => true,
                ]
            );
        }
    }
}
