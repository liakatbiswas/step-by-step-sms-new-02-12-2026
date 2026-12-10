<?php

namespace Tests\Feature;

use App\Models\Notice;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_an_admin_can_upload_replace_and_delete_a_notice_pdf(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        Storage::fake('local');

        $this->actingAs($admin)
            ->post(route('admin.notices.store'), [
                'title_en' => 'Exam routine',
                'body_en' => 'See the attached routine.',
                'published_date' => '2026-12-10',
                'is_published' => 1,
                'pdf' => UploadedFile::fake()->create('routine.pdf', 32, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.notices.index'));

        $notice = Notice::whereTitleEn('Exam routine')->firstOrFail();
        $firstPath = $notice->pdf_path;

        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        $this->actingAs($admin)
            ->put(route('admin.notices.update', $notice), [
                'title_en' => 'Exam routine',
                'body_en' => 'See the revised routine.',
                'published_date' => '2026-12-11',
                'is_published' => 1,
                'pdf' => UploadedFile::fake()->create('revised.pdf', 32, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.notices.index'));

        $notice->refresh();

        $this->assertNotNull($notice->pdf_path);
        $this->assertNotSame($firstPath, $notice->pdf_path);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($notice->pdf_path);

        $this->actingAs($admin)
            ->delete(route('admin.notices.destroy', $notice))
            ->assertRedirect(route('admin.notices.index'));

        Storage::disk('local')->assertMissing($notice->pdf_path);
    }

    public function test_removing_a_pdf_keeps_the_notice(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        Storage::fake('local');
        $path = 'notices/old.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        $notice = Notice::create([
            'title_en' => 'Notice with PDF',
            'body_en' => 'Body text.',
            'published_date' => '2026-12-10',
            'is_published' => true,
            'pdf_path' => $path,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notices.edit', $notice))
            ->assertOk()
            ->assertSee(route('notices.pdf', $notice));

        $this->actingAs($admin)
            ->put(route('admin.notices.update', $notice), [
                'title_en' => 'Notice with PDF',
                'body_en' => 'Body text.',
                'published_date' => '2026-12-10',
                'is_published' => 1,
                'remove_pdf' => 1,
            ])
            ->assertRedirect(route('admin.notices.index'));

        $this->assertNull($notice->fresh()->pdf_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_pdf_upload_only_accepts_pdf_files_under_ten_megabytes(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        Storage::fake('local');

        $this->actingAs($admin)
            ->post(route('admin.notices.store'), [
                'title_en' => 'Invalid file',
                'body_en' => 'Body text.',
                'published_date' => '2026-12-10',
                'pdf' => UploadedFile::fake()->create('notes.txt', 16, 'text/plain'),
            ])
            ->assertSessionHasErrors('pdf');

        $this->actingAs($admin)
            ->post(route('admin.notices.store'), [
                'title_en' => 'Oversized file',
                'body_en' => 'Body text.',
                'published_date' => '2026-12-10',
                'pdf' => UploadedFile::fake()->create('large.pdf', 11 * 1024, 'application/pdf'),
            ])
            ->assertSessionHasErrors('pdf');

        $this->assertSame(0, Notice::count());
    }

    public function test_an_admin_can_open_a_draft_notice_pdf(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = $this->verifiedUser(['name' => 'Office Admin']);
        $admin->assignRole('admin');

        Storage::fake('local');
        $path = 'notices/draft.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 draft');

        $notice = Notice::create([
            'title_en' => 'Draft notice',
            'body_en' => 'Draft body.',
            'published_date' => '2026-12-10',
            'is_published' => false,
            'pdf_path' => $path,
        ]);

        $this->actingAs($admin)
            ->get(route('notices.pdf', $notice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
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
