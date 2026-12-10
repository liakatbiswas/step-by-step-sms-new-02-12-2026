<?php

namespace Tests\Feature;

use App\Models\Notice;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeCrudTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.notices.index'))->assertRedirect('/login');
    }

    public function test_a_teacher_without_site_content_permission_is_forbidden(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $teacher = $this->verifiedUser(['name' => 'Setara Khatun']);
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('admin.notices.index'))
            ->assertForbidden();
    }

    public function test_an_admin_can_list_and_create_notices(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        Notice::create([
            'title_en' => 'Existing notice',
            'body_en' => 'Already on the board.',
            'published_date' => '2026-12-01',
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notices.index'))
            ->assertOk()
            ->assertSee('Existing notice')
            ->assertSee(route('admin.notices.create'));

        $this->actingAs($admin)
            ->post(route('admin.notices.store'), [
                'title_en' => 'New notice',
                'title_bn' => 'নতুন নোটিশ',
                'body_en' => 'Details of the new notice.',
                'published_date' => '2026-12-09',
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.notices.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('notices', [
            'title_en' => 'New notice',
            'created_by' => $admin->id,
            'is_published' => true,
        ]);
    }

    public function test_notice_creation_validates_required_fields(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.notices.store'), [
                'title_en' => '',
                'body_en' => '',
                'published_date' => '09-12-2026',
            ])
            ->assertSessionHasErrors(['title_en', 'body_en', 'published_date']);
    }

    public function test_an_admin_can_edit_toggle_and_delete_a_notice(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $notice = Notice::create([
            'title_en' => 'Original title',
            'body_en' => 'Original body text.',
            'published_date' => '2026-12-01',
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notices.edit', $notice))
            ->assertOk()
            ->assertSee('Original title');

        $this->actingAs($admin)
            ->put(route('admin.notices.update', $notice), [
                'title_en' => 'Updated title',
                'body_en' => 'Updated body text.',
                'published_date' => '2026-12-02',
            ])
            ->assertRedirect(route('admin.notices.index'));

        $this->assertDatabaseHas('notices', [
            'id' => $notice->id,
            'title_en' => 'Updated title',
            'updated_by' => $admin->id,
            'is_published' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.notices.toggle', $notice))
            ->assertRedirect(route('admin.notices.index'));

        $this->assertTrue($notice->fresh()->is_published);

        $this->actingAs($admin)
            ->delete(route('admin.notices.destroy', $notice))
            ->assertRedirect(route('admin.notices.index'));

        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
    }

    public function test_the_admin_sidebar_shows_the_notices_link_to_authorized_users(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.notices.index'));

        $teacher = $this->verifiedUser(['name' => 'Setara Khatun'], '01722222222');
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.notices.index'));
    }
}
