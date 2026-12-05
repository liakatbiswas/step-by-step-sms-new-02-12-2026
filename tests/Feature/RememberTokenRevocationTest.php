<?php

namespace Tests\Feature;

use App\Actions\Auth\ResetStudentOrGuardianPasswordAction;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RememberTokenRevocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'remember-token-super@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);
        $this->seed(RolesAndSuperAdminSeeder::class);
    }

    public function test_password_change_invalidates_the_remember_token_and_stale_cookie(): void
    {
        $user = $this->markContactsVerified(User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]), '01744444444');
        $user->forceFill(['remember_token' => 'stale-remember-token'])->saveQuietly();

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'CurrentPassword123!',
            'password' => 'ChangedPassword456!',
            'password_confirmation' => 'ChangedPassword456!',
        ])->assertSessionDoesntHaveErrors([], null, 'updatePassword');

        $this->assertNull($user->fresh()->remember_token);
        $this->assertStaleRememberCookieCannotAuthenticate($user, 'stale-remember-token');
    }

    public function test_temporary_password_reset_invalidates_the_remember_token(): void
    {
        $actor = $this->verifiedUser([], '01755555555');
        $target = $this->markContactsVerified(User::factory()->create(), '01766666666');
        $target->assignRole('student');
        $target->forceFill(['remember_token' => 'stale-remember-token'])->saveQuietly();

        $result = app(ResetStudentOrGuardianPasswordAction::class)->execute($target, $actor);

        $this->assertNotEmpty($result['temporary_password']);
        $this->assertNull($target->fresh()->remember_token);
        $this->assertStaleRememberCookieCannotAuthenticate($target, 'stale-remember-token');
    }

    public function test_forgot_password_reset_invalidates_the_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'stale-remember-token']);
        $authVersionBefore = (int) $user->auth_version;

        app(ResetUserPassword::class)->reset($user, [
            'password' => 'ForgottenReset789!',
            'password_confirmation' => 'ForgottenReset789!',
        ]);

        $this->assertNull($user->fresh()->remember_token);
        $this->assertGreaterThan($authVersionBefore, (int) $user->fresh()->auth_version);
    }

    private function assertStaleRememberCookieCannotAuthenticate(User $user, string $token): void
    {
        $cookieName = 'remember_'.config('session.cookie');
        $plain = CookieValuePrefix::create($cookieName, app('encrypter')->getKey())
            .$user->id.'|'.$token;

        $this->actingAsGuest();
        $this->flushSession();

        $this->withCookie($cookieName, encrypt($plain))
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
