<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        config()->set('security.require_two_factor_for_super_admin', false);
        parent::tearDown();
    }

    public function test_two_factor_routes_and_challenge_view_are_available(): void
    {
        foreach (['two-factor.login', 'two-factor.enable', 'two-factor.confirm', 'two-factor.disable', 'two-factor.qr-code', 'two-factor.recovery-codes'] as $name) {
            $this->assertNotNull(Route::getRoutes()->getByName($name), "Missing route: {$name}");
        }

        $user = $this->verifiedUser([], '01777777777');

        $this->withSession(['login.id' => $user->id])
            ->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee(__('Two-factor authentication'));
    }

    public function test_login_challenges_a_user_with_confirmed_two_factor(): void
    {
        $user = $this->verifiedUser([
            'email' => 'two-factor@example.test',
            'password' => 'TwoFactorPass123!',
            'must_change_password' => false,
        ], '01755555555');
        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['11111111'])),
            'two_factor_confirmed_at' => now(),
        ])->saveQuietly();

        $this->post('/login', [
            'login' => 'two-factor@example.test',
            'password' => 'TwoFactorPass123!',
        ])->assertRedirect(route('two-factor.login'));
    }

    public function test_qr_code_is_rendered_inline_during_two_factor_setup(): void
    {
        $user = $this->verifiedUser(['must_change_password' => false], '01788888888');
        $user->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP')])->saveQuietly();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('aria-label="Authenticator QR code"', false)
            ->assertSee('<svg', false)
            ->assertDontSee('src="'.route('two-factor.qr-code').'"', false);
    }

    public function test_super_admin_enforcement_is_opt_in_and_allows_profile_setup(): void
    {
        config()->set('security.require_two_factor_for_super_admin', true);

        $user = $this->verifiedUser(['must_change_password' => false], '01766666666');
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(__('Two-Factor Authentication'));

        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertOk();
    }
}
