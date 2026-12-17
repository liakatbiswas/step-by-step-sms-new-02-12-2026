<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAndContactVerificationTest extends TestCase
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

    protected function seededSuperAdmin(): User
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $admin = User::whereEmail(config('permissions.super_admin.email'))->firstOrFail();
        $admin->forceFill(['must_change_password' => false])->saveQuietly();

        return $admin->fresh();
    }

    protected function verifiedSuperAdmin(string $phone = '01711111111'): User
    {
        return $this->markContactsVerified($this->seededSuperAdmin(), $phone);
    }

    public function test_super_admin_is_sent_to_profile_until_contacts_are_verified(): void
    {
        $admin = $this->seededSuperAdmin();

        $this->assertNull($admin->phone);
        $this->assertFalse($admin->profileIsReady());

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect('/profile');

        $this->actingAs($admin)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Mobile Number');
    }

    public function test_super_admin_can_complete_profile_and_bootstrap_verification_from_cli(): void
    {
        $admin = $this->seededSuperAdmin();

        $this->actingAs($admin)->put('/user/profile-information', [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => '01711111111',
        ])->assertSessionDoesntHaveErrors([], null, 'updateProfileInformation');

        $admin->refresh();
        $this->assertSame('01711111111', $admin->phone);
        $this->assertNull($admin->phone_verified_at);

        $this->artisan('sms:verify-super-admin')->assertSuccessful();

        $admin->refresh();
        $this->assertNotNull($admin->email_verified_at);
        $this->assertNotNull($admin->phone_verified_at);
        $this->assertSame('01711111111', $admin->verified_phone);
        $this->assertTrue($admin->profileIsReady());

        $this->actingAs($admin)->get('/dashboard')->assertOk();
    }

    public function test_cli_can_set_and_verify_super_admin_mobile_number_in_one_step(): void
    {
        $admin = $this->seededSuperAdmin();

        $this->artisan('sms:verify-super-admin 01722222222')->assertSuccessful();

        $admin->refresh();
        $this->assertSame('01722222222', $admin->phone);
        $this->assertSame('01722222222', $admin->verified_phone);
        $this->assertNotNull($admin->phone_verified_at);
        $this->assertTrue($admin->profileIsReady());
    }

    public function test_cli_refuses_to_change_super_admin_mobile_number_in_production_without_force(): void
    {
        $admin = $this->seededSuperAdmin();
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('sms:verify-super-admin 01733333333')
            ->assertFailed()
            ->expectsOutputToContain('--force');

        $admin->refresh();
        $this->assertNull($admin->phone);
        $this->assertNull($admin->phone_verified_at);
    }

    public function test_force_allows_changing_super_admin_mobile_number_in_production(): void
    {
        $admin = $this->seededSuperAdmin();
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('sms:verify-super-admin 01733333333 --force')->assertSuccessful();

        $admin->refresh();
        $this->assertSame('01733333333', $admin->phone);
        $this->assertSame('01733333333', $admin->verified_phone);
        $this->assertNotNull($admin->phone_verified_at);
    }

    public function test_authorized_admin_can_manually_verify_another_users_contacts(): void
    {
        $admin = $this->verifiedSuperAdmin();

        $teacher = User::factory()->create([
            'name' => 'Test Teacher',
            'email' => 'teacher@example.test',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');
        $teacher->forceFill([
            'phone' => '01811111111',
            'email_verified_at' => null,
            'phone_verified_at' => null,
            'verified_phone' => null,
        ])->saveQuietly();
        $teacher->refresh();

        $this->actingAs($teacher)->get('/dashboard')->assertRedirect('/profile');

        $this->actingAs($admin)
            ->get('/admin/contact-verifications')
            ->assertOk()
            ->assertSee('teacher@example.test')
            ->assertSee('01811111111');

        $this->actingAs($admin)->post(route('admin.contact-verifications.store', $teacher), [
            'field' => 'email',
            'value' => $teacher->email,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.contact-verifications.store', $teacher), [
            'field' => 'phone',
            'value' => '01811111111',
        ])->assertRedirect();

        $teacher->refresh();
        $this->assertNotNull($teacher->email_verified_at);
        $this->assertNotNull($teacher->phone_verified_at);
        $this->assertSame('01811111111', $teacher->verified_phone);

        $this->actingAs($teacher)->get('/dashboard')->assertOk();
    }

    public function test_user_can_log_in_with_verified_mobile_number_in_both_formats(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $teacher = User::factory()->create([
            'email' => 'mobile-login@example.test',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');
        $teacher = $this->markContactsVerified($teacher, '01811111111');

        $this->post('/login', [
            'login' => '01811111111',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($teacher);

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'login' => '+8801811111111',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($teacher);
    }

    public function test_unverified_mobile_number_cannot_be_used_for_login(): void
    {
        $this->seed(RolesAndSuperAdminSeeder::class);

        $teacher = User::factory()->create([
            'email' => 'unverified-phone@example.test',
            'password' => 'password',
            'phone' => '01811111111',
            'email_verified_at' => null,
        ]);
        $teacher->assignRole('teacher');

        $this->from('/login')->post('/login', [
            'login' => '01811111111',
            'password' => 'password',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_a_verified_mobile_number_cannot_be_reused_for_another_account(): void
    {
        $admin = $this->verifiedSuperAdmin('01711111111');

        $teacher = User::factory()->create([
            'email' => 'duplicate@example.test',
            'phone' => '01711111111',
            'email_verified_at' => null,
        ]);
        $teacher->assignRole('teacher');
        $teacher->refresh();

        $this->actingAs($admin)->post(route('admin.contact-verifications.store', $teacher), [
            'field' => 'phone',
            'value' => '01711111111',
        ])->assertSessionHasErrors('contact');

        $this->assertNull($teacher->fresh()->phone_verified_at);
    }

    public function test_changing_a_contact_resets_its_verification(): void
    {
        $user = $this->verifiedUser([], '01711111111');

        $user->phone = '01811111111';
        $user->save();

        $user->refresh();
        $this->assertSame('01811111111', $user->phone);
        $this->assertNull($user->verified_phone);
        $this->assertNull($user->phone_verified_at);

        $user->email = 'NewAddress@example.test';
        $user->save();

        $this->assertNull($user->fresh()->email_verified_at);
    }
}
