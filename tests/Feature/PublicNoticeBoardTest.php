<?php

namespace Tests\Feature;

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_guest_layout_notices_links_point_to_the_public_board(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('notices.index'));
    }
}
