<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.name' => 'Test Super Admin',
            'permissions.super_admin.email' => 'super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
            'app.seed_demo_data' => false,
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'school_name_en' => 'Test School',
            'school_name_bn' => 'টেস্ট স্কুল',
            'ein' => '999999',
            'school_code' => '9999',
            'established_year' => 1990,
            'tagline_en' => 'Test tagline',
            'tagline_bn' => 'টেস্ট ট্যাগলাইন',
            'motto_en' => 'Test motto',
            'motto_bn' => 'টেস্ট মটো',
            'footer_note_en' => 'Test footer note',
            'social_links' => ['facebook' => 'https://facebook.com/testschool'],
            'show_notice_board' => 1,
            'show_contact_page' => 1,
            'show_selected_list' => 1,
            'show_online_admission' => 1,
        ], $overrides);
    }

    private ?User $admin = null;

    private function superAdmin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }

        $this->seed(RolesAndSuperAdminSeeder::class);

        $this->admin = $this->verifiedUser(['name' => 'Super Admin'], '01733333333');
        $this->admin->assignRole('super-admin');

        return $this->admin;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.settings.site.edit'))->assertRedirect('/login');
    }

    public function test_the_ability_is_hard_bound_to_super_admin(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');
        $admin->givePermissionTo('site-settings.manage');

        $this->actingAs($admin)
            ->get(route('admin.settings.site.edit'))
            ->assertForbidden();

        $this->actingAs($this->superAdmin())
            ->get(route('admin.settings.site.edit'))
            ->assertOk()
            ->assertSee('Site Settings');
    }

    public function test_super_admin_can_save_settings_and_the_public_site_reflects_them(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->put(route('admin.settings.site.update'), $this->payload([
                'social_links' => [
                    'facebook' => 'https://facebook.com/testschool',
                    'youtube' => 'https://youtube.com/testschool',
                    'whatsapp' => 'https://wa.me/8801717119111',
                ],
            ]))
            ->assertRedirect(route('admin.settings.site.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('site_settings', [
            'school_name_en' => 'Test School',
            'ein' => '999999',
            'updated_by' => $admin->id,
            'show_notice_board' => true,
        ]);
        $this->assertSame(1, SiteSetting::count());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Test School')
            ->assertSee('999999')
            ->assertSee('Test tagline')
            ->assertSee('Test motto')
            ->assertSee('https://facebook.com/testschool')
            ->assertSee('https://youtube.com/testschool')
            ->assertSee('aria-label="Facebook"', false)
            ->assertSee('aria-label="YouTube"', false)
            ->assertSee('aria-label="WhatsApp"', false)
            ->assertDontSee('Nurturing curious minds since 1964. We believe');

        $this->withSession(['locale' => 'bn'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('ইউটিউব');
    }

    public function test_disabled_navigation_flags_hide_public_links(): void
    {
        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload([
                'show_notice_board' => 0,
                'show_contact_page' => 0,
                'show_selected_list' => 0,
                'show_online_admission' => 0,
            ]))
            ->assertRedirect(route('admin.settings.site.edit'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('notices.index'))
            ->assertDontSee(route('contacts.index'))
            ->assertDontSee(route('admission.selected-list'));
    }

    public function test_settings_validation_rejects_invalid_input(): void
    {
        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), [
                'school_name_en' => '',
                'established_year' => 'not-a-year',
                'social_links' => ['facebook' => 'javascript:alert(1)'],
                'logo' => UploadedFile::fake()->create('notes.txt', 16, 'text/plain'),
            ])
            ->assertSessionHasErrors([
                'school_name_en', 'established_year', 'social_links.facebook', 'logo',
            ]);
    }

    public function test_logo_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload([
                'logo' => UploadedFile::fake()->image('old-logo.png'),
                'favicon' => UploadedFile::fake()->image('old-favicon.png'),
            ]))
            ->assertRedirect(route('admin.settings.site.edit'));

        $firstPath = SiteSetting::first()->logo_path;
        $faviconPath = SiteSetting::first()->favicon_path;
        $this->assertNotNull($firstPath);
        $this->assertNotNull($faviconPath);
        Storage::disk('public')->assertExists($firstPath);
        Storage::disk('public')->assertExists($faviconPath);

        // Backend pages use the uploaded assets too, not the static public files.
        $this->actingAs($this->superAdmin())
            ->get(route('admin.settings.site.edit'))
            ->assertOk()
            ->assertSee($firstPath)
            ->assertSee($faviconPath)
            ->assertSee('logo-preview')
            ->assertSee('favicon-preview');

        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload([
                'logo' => UploadedFile::fake()->image('new-logo.png'),
            ]))
            ->assertRedirect(route('admin.settings.site.edit'));

        $secondPath = SiteSetting::first()->logo_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload(['remove_logo' => 1]))
            ->assertRedirect(route('admin.settings.site.edit'));

        $this->assertNull(SiteSetting::first()->logo_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_public_site_works_without_a_settings_row(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nasirabad Girls\' High School')
            ->assertSee('111846');
    }

    public function test_site_setting_seeder_is_idempotent(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $this->seed(SiteSettingSeeder::class);

        $this->assertSame(1, SiteSetting::count());
        $this->assertDatabaseHas('site_settings', ['ein' => '111846']);
    }

    public function test_database_seeder_creates_site_settings_outside_production(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, SiteSetting::count());
    }

    public function test_cache_is_invalidated_after_a_save(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nasirabad Girls\' High School');

        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload(['school_name_en' => 'Fresh School Name']))
            ->assertRedirect(route('admin.settings.site.edit'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Fresh School Name');
    }

    public function test_seeding_invalidates_the_settings_cache(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('We believe in shaping character');

        $this->seed(SiteSettingSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('We believe in shaping character');
    }

    public function test_arbitrary_social_link_keys_are_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put(route('admin.settings.site.update'), $this->payload([
                'social_links' => [
                    'facebook' => 'https://facebook.com/testschool',
                    'evil' => 'javascript:alert(1)',
                ],
            ]))
            ->assertRedirect(route('admin.settings.site.edit'));

        $this->assertSame(
            ['facebook' => 'https://facebook.com/testschool'],
            SiteSetting::first()->social_links
        );
        $this->get(route('home'))->assertOk()->assertDontSee('javascript:alert(1)');
    }
}
