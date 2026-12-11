<?php

namespace Database\Seeders;

use App\Models\Contact;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    /** One real office entry so a fresh installation has a usable contact page. */
    public function run(): void
    {
        Contact::updateOrCreate(
            ['label_en' => 'School Office'],
            [
                'label_bn' => 'স্কুল অফিস',
                'address_en' => 'Nasirabad, Mymensingh, Bangladesh',
                'address_bn' => 'নাসিরাবাদ, ময়মনসিংহ, বাংলাদেশ',
                'phone' => '01571719052',
                'email' => 'nasirabad.ghschool@gmail.com',
                'office_hours_en' => 'Sunday – Thursday, 8:00 AM – 4:00 PM',
                'office_hours_bn' => 'রবিবার – বৃহস্পতিবার, সকাল ৮:০০ – বিকাল ৪:০০',
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=Nasirabad+Girls+High+School+Mymensingh',
                'latitude' => 24.7515773,
                'longitude' => 90.4015910,
                'map_embed_url' => null,
                'sort_order' => 1,
                'is_published' => true,
            ]
        );
    }
}
