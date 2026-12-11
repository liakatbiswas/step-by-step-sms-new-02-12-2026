<?php

namespace Tests\Feature;

use App\Models\Contact;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.name' => 'Test Super Admin',
            'permissions.super_admin.email' => 'super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label_en' => 'School Office',
            'label_bn' => 'স্কুল অফিস',
            'address_en' => 'Nasirabad, Mymensingh',
            'address_bn' => 'নাসিরাবাদ, ময়মনসিংহ',
            'person_name_en' => 'Office Clerk',
            'person_designation_en' => 'Clerk',
            'phone' => '01571719052',
            'email' => 'office@example.test',
            'office_hours_en' => 'Sunday – Thursday, 8 AM – 4 PM',
            'map_url' => 'https://maps.example.test/school',
            'latitude' => 24.7515773,
            'longitude' => 90.4015910,
            'map_embed_url' => 'https://www.google.com/maps?q=school&output=embed',
            'sort_order' => 1,
            'is_published' => 1,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.contact.edit'))->assertRedirect('/login');
    }

    public function test_a_teacher_without_site_content_permission_is_forbidden(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $teacher = $this->verifiedUser(['name' => 'Setara Khatun']);
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('admin.contact.edit'))
            ->assertForbidden();
    }

    public function test_an_admin_can_open_the_contact_form_without_an_existing_record(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.contact.edit'))
            ->assertOk()
            ->assertSee('Contact details')
            ->assertSee(route('contacts.index'));
    }

    public function test_an_admin_can_create_and_then_update_the_single_contact(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), $this->payload())
            ->assertRedirect(route('admin.contact.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('contacts', [
            'label_en' => 'School Office',
            'created_by' => $admin->id,
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), $this->payload([
                'label_en' => 'Updated office',
                'phone' => '01711111111',
                'is_published' => 0,
            ]))
            ->assertRedirect(route('admin.contact.edit'));

        $this->assertSame(1, Contact::count());
        $this->assertDatabaseHas('contacts', [
            'label_en' => 'Updated office',
            'phone' => '01711111111',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
            'is_published' => false,
        ]);
        $this->assertSame('24.7515773,90.4015910', Contact::first()->coordinates());
    }

    public function test_contact_validation_rejects_invalid_input(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), [
                'label_en' => '',
                'address_en' => '',
                'sort_order' => -1,
                'email' => 'not-an-email',
                'map_url' => 'javascript:alert(1)',
                'map_embed_url' => 'http://maps.example.test/embed',
            ])
            ->assertSessionHasErrors([
                'label_en', 'address_en', 'sort_order', 'email', 'map_url', 'map_embed_url',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), [
                'label_en' => 'No contact route',
                'address_en' => 'Nasirabad, Mymensingh',
                'sort_order' => 1,
            ])
            ->assertSessionHasErrors(['phone', 'email']);

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), array_merge($this->payload(), ['longitude' => null]))
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertSame(0, Contact::count());
    }

    public function test_the_admin_sidebar_shows_the_contact_link_to_authorized_users(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.contact.edit'));

        $teacher = $this->verifiedUser(['name' => 'Setara Khatun'], '01722222222');
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.contact.edit'));
    }
}
