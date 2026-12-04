<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep tests independent of the real .env credentials.
        config([
            'permissions.super_admin.name' => 'Test Super Admin',
            'permissions.super_admin.email' => 'super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome to Dashboard!');
    }

    public function test_dashboard_displays_the_current_users_name_and_role(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $user = User::factory()->create(['name' => 'Setara Khatun']);
        $user->assignRole('teacher');
        $user = $this->markContactsVerified($user, '01711111111');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Setara Khatun')
            ->assertSee('Teacher');
    }

    public function test_role_names_are_translated_when_locale_is_bengali(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $superAdmin = User::whereEmail(config('permissions.super_admin.email'))->firstOrFail();
        $superAdmin->forceFill(['must_change_password' => false])->save();
        $superAdmin = $this->markContactsVerified($superAdmin, '01722222222');

        $this->withSession(['locale' => 'bn'])
            ->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('ড্যাশবোর্ডে স্বাগতম!')
            ->assertSee('সুপার অ্যাডমিন');
    }

    public function test_dashboard_is_available_over_the_locale_switcher_flow(): void
    {
        $this->post('/language', ['locale' => 'bn'])->assertRedirect();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('ড্যাশবোর্ডে স্বাগতম!');
    }
}
