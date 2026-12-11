<?php

namespace Database\Seeders;

use App\Models\Notice;
use Illuminate\Database\Seeder;

class NoticeSeeder extends Seeder
{
    /** Sample content for the public notice board (never seeded in production). */
    public function run(): void
    {
        foreach ($this->notices() as $notice) {
            Notice::updateOrCreate(['title_en' => $notice['title_en']], $notice);
        }
    }

    /** @return list<array<string, mixed>> */
    private function notices(): array
    {
        $today = now('Asia/Dhaka');

        return [
            [
                'title_en' => 'Annual examination routine published',
                'title_bn' => 'বার্ষিক পরীক্ষার সময়সূচি প্রকাশিত',
                'body_en' => 'The annual examination routine has been published. Students can collect a copy from the school office.',
                'body_bn' => 'বার্ষিক পরীক্ষার সময়সূচি প্রকাশ করা হয়েছে। শিক্ষার্থীরা স্কুল অফিস থেকে একটি কপি সংগ্রহ করতে পারেন।',
                'category_en' => 'Examination',
                'category_bn' => 'পরীক্ষা',
                'published_date' => $today->toDateString(),
                'is_published' => true,
            ],
            [
                'title_en' => 'Online admission is now open',
                'title_bn' => 'অনলাইন ভর্তি চলছে',
                'body_en' => 'Application for new admission is open. Please apply through the admission form before the published deadline.',
                'body_bn' => 'নতুন ভর্তির আবেদন চলছে। প্রকাশিত সময়সীমার আগে ভর্তি ফর্মের মাধ্যমে আবেদন করুন।',
                'category_en' => 'Admission',
                'category_bn' => 'ভর্তি',
                'published_date' => $today->copy()->subDays(2)->toDateString(),
                'is_published' => true,
            ],
            [
                'title_en' => 'Parent-teacher meeting notice',
                'title_bn' => 'অভিভাবক-শিক্ষক সভার নোটিশ',
                'body_en' => 'A parent-teacher meeting is being planned. The schedule will be announced after confirmation.',
                'body_bn' => 'একটি অভিভাবক-শিক্ষক সভার পরিকল্পনা করা হচ্ছে। নিশ্চিতকরণের পর সময়সূচি ঘোষণা করা হবে।',
                'category_en' => 'Event',
                'category_bn' => 'অনুষ্ঠান',
                'published_date' => $today->copy()->subDays(5)->toDateString(),
                'is_published' => false,
            ],
        ];
    }
}
