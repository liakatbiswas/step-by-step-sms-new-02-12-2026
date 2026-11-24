<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_accessible_to_guests(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Welcome to')
            ->assertSee(config('app.name'))
            ->assertSee('111846') // EIN
            ->assertSee('1084') // School code
            ->assertSee('1964'); // Established
    }

    public function test_landing_page_shows_public_navigation_and_utility_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Notice board')
            ->assertSee('Exam results')
            ->assertSee('Online admission')
            ->assertSee('Contact');
    }

    public function test_guests_see_login_and_register_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_authenticated_users_see_dashboard_link_instead_of_login_link(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertDontSee(route('login'));
    }

    public function test_landing_page_contains_the_locale_switcher(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('locale.update'));
    }
}
