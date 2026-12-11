<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SiteSettingSeeder extends Seeder
{
    /** One row with the school's real public details (local/test environments only). */
    public function run(): void
    {
        SiteSetting::query()->firstOrNew([])->fill([
            'school_name_en' => 'Nasirabad Girls\' High School',
            'school_name_bn' => 'নাসিরাবাদ বালিকা উচ্চ বিদ্যালয়',
            'ein' => '111846',
            'school_code' => '1084',
            'established_year' => 1964,
            'tagline_en' => 'Nurturing curious minds since 1964. We believe in shaping character alongside knowledge, with creativity at the heart of everything we do.',
            'tagline_bn' => '১৯৬৪ সাল থেকে কৌতূহলী মনকে লালন করে আসছি। আমরা বিশ্বাস করি জ্ঞানের পাশাপাশি চরিত্র গঠনকেও গুরুত্ব দিতে হবে — আর সবকিছুর কেন্দ্রে থাকবে সৃজনশীলতা।',
            'motto_en' => 'Knowledge · Character · Creativity',
            'motto_bn' => 'জ্ঞান · চরিত্র · সৃজনশীলতা',
            'show_notice_board' => true,
            'show_contact_page' => true,
            'show_selected_list' => true,
            'show_online_admission' => true,
        ])->save();

        Cache::forget('site-settings');
    }
}
