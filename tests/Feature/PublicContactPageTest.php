<?php

namespace Tests\Feature;

use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContactPageTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label_en' => 'School Office',
            'address_en' => 'Nasirabad, Mymensingh',
            'phone' => '01571719052',
            'email' => 'office@example.test',
            'map_url' => 'https://maps.example.test/school',
            'latitude' => 24.7515773,
            'longitude' => 90.4015910,
            'is_published' => true,
        ], $overrides);
    }

    public function test_public_page_renders_the_contact_and_embedded_map(): void
    {
        Contact::create($this->payload([
            'person_name_en' => 'Office Clerk',
            'person_designation_en' => 'Clerk',
            'office_hours_en' => '8 AM – 4 PM',
        ]));

        $this->get(route('contacts.index'))
            ->assertOk()
            ->assertSee('Contact us')
            ->assertSee('School Office')
            ->assertSee('Office Clerk')
            ->assertSee('Nasirabad, Mymensingh')
            ->assertSee('01571719052')
            ->assertSee('office@example.test')
            ->assertSee('iframe')
            ->assertSee('School location map')
            ->assertSee('src="https://www.google.com/maps?q=24.7515773%2C90.4015910&amp;output=embed"', false)
            ->assertSee('href="https://www.google.com/maps/dir/?api=1&amp;destination=24.7515773%2C90.4015910"', false)
            ->assertSee('Get directions')
            ->assertSee('https://maps.example.test/school');
    }

    public function test_map_is_derived_from_address_when_no_coordinates_are_set(): void
    {
        Contact::create($this->payload([
            'latitude' => null,
            'longitude' => null,
        ]));

        $this->get(route('contacts.index'))
            ->assertOk()
            ->assertSee('src="https://www.google.com/maps?q=Nasirabad%2C%20Mymensingh&amp;output=embed"', false)
            ->assertDontSee('Get directions');
    }

    public function test_bengali_content_is_used_when_locale_is_bengali(): void
    {
        Contact::create($this->payload([
            'label_bn' => 'স্কুল অফিস',
            'address_bn' => 'নাসিরাবাদ, ময়মনসিংহ',
        ]));

        $this->withSession(['locale' => 'bn'])
            ->get(route('contacts.index'))
            ->assertOk()
            ->assertSee('স্কুল অফিস')
            ->assertSee('নাসিরাবাদ, ময়মনসিংহ');
    }

    public function test_unpublished_contact_is_hidden_from_the_public_page(): void
    {
        Contact::create($this->payload([
            'label_en' => 'Draft contact',
            'is_published' => false,
        ]));

        $this->get(route('contacts.index'))
            ->assertOk()
            ->assertDontSee('Draft contact')
            ->assertSee('No contact details have been published yet.');
    }

    public function test_guest_layout_contact_links_point_to_the_public_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('contacts.index'));
    }
}
