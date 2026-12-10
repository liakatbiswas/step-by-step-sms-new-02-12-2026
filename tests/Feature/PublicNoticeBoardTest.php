<?php

namespace Tests\Feature;

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicNoticeBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_notice_board_renders_published_notices(): void
    {
        Notice::create([
            'title_en' => 'Annual examination schedule',
            'body_en' => 'The routine is available at the office.',
            'published_date' => '2026-12-01',
            'is_published' => true,
        ]);

        $this->get(route('notices.index'))
            ->assertOk()
            ->assertSee('Notice board')
            ->assertSee('Annual examination schedule');
    }

    public function test_bengali_content_is_used_when_locale_is_bengali(): void
    {
        Notice::create([
            'title_en' => 'Annual examination schedule',
            'title_bn' => 'বার্ষিক পরীক্ষার সময়সূচি',
            'body_en' => 'The routine is available at the office.',
            'published_date' => '2026-12-01',
            'is_published' => true,
        ]);

        $this->withSession(['locale' => 'bn'])
            ->get(route('notices.index'))
            ->assertOk()
            ->assertSee('বার্ষিক পরীক্ষার সময়সূচি');
    }

    public function test_unpublished_notices_are_hidden_from_the_public_board(): void
    {
        Notice::create([
            'title_en' => 'Draft announcement',
            'body_en' => 'This notice is still being prepared.',
            'published_date' => '2026-12-02',
            'is_published' => false,
        ]);

        $this->get(route('notices.index'))
            ->assertOk()
            ->assertDontSee('Draft announcement');
    }

    public function test_only_published_notice_pdfs_are_available_to_guests(): void
    {
        Storage::fake('local');

        $publishedPath = 'notices/published.pdf';
        $draftPath = 'notices/draft.pdf';
        Storage::disk('local')->put($publishedPath, '%PDF-1.4 published');
        Storage::disk('local')->put($draftPath, '%PDF-1.4 draft');

        $published = Notice::create([
            'title_en' => 'Published notice',
            'body_en' => 'Public body.',
            'published_date' => '2026-12-10',
            'is_published' => true,
            'pdf_path' => $publishedPath,
        ]);

        $draft = Notice::create([
            'title_en' => 'Draft notice',
            'body_en' => 'Draft body.',
            'published_date' => '2026-12-11',
            'is_published' => false,
            'pdf_path' => $draftPath,
        ]);

        $this->get(route('notices.index'))
            ->assertOk()
            ->assertSee(route('notices.pdf', $published))
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee(route('notices.pdf', $draft));

        $this->get(route('notices.pdf', $published))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('notices.pdf', $draft))->assertNotFound();
    }

    public function test_guest_layout_notices_links_point_to_the_public_board(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('notices.index'));
    }
}
