<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_chosen_locale_is_applied_on_the_following_request(): void
    {
        $this->post('/language', ['locale' => 'bn'])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('নোটিশ বোর্ড')
            ->assertSee('ভাষা');
    }

    public function test_unsupported_session_locale_is_ignored(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->get('/')
            ->assertOk()
            ->assertSee('Notice board')
            ->assertDontSee('নোটিশ বোর্ড');
    }

    public function test_locale_can_be_switched_back_to_english(): void
    {
        $this->withSession(['locale' => 'bn'])
            ->post('/language', ['locale' => 'en'])
            ->assertRedirect();

        $this->assertSame('en', session('locale'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Notice board')
            ->assertDontSee('নোটিশ বোর্ড');
    }

    public function test_locale_is_required_and_limited_to_supported_values(): void
    {
        $this->post('/language', [])->assertSessionHasErrors('locale');
        $this->post('/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');

        $this->assertNull(session('locale'));
    }
}
