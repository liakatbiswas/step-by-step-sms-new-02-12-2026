<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_update_their_password(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'CurrentPassword123!',
            'password' => 'BrandNewPassword456!',
            'password_confirmation' => 'BrandNewPassword456!',
        ])->assertSessionDoesntHaveErrors([], null, 'updatePassword');

        $this->assertTrue(Hash::check('BrandNewPassword456!', $user->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'NotMyPassword123!',
            'password' => 'BrandNewPassword456!',
            'password_confirmation' => 'BrandNewPassword456!',
        ])->assertSessionHasErrors('current_password', null, 'updatePassword');

        $this->assertTrue(Hash::check('CurrentPassword123!', $user->fresh()->password));
    }

    public function test_new_password_requires_confirmation(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'CurrentPassword123!',
            'password' => 'BrandNewPassword456!',
        ])->assertSessionHasErrors('password', null, 'updatePassword');

        $this->assertTrue(Hash::check('CurrentPassword123!', $user->fresh()->password));
    }

    public function test_users_can_update_their_profile_information(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'current_password' => 'password',
        ])->assertSessionDoesntHaveErrors([], null, 'updateProfileInformation');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }

    public function test_profile_update_rejects_an_email_used_by_another_user(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ])->assertSessionHasErrors('email', null, 'updateProfileInformation');
    }

    public function test_password_can_be_confirmed_without_a_login_column(): void
    {
        $user = User::factory()->create(['password' => 'CurrentPassword123!']);

        $this->actingAs($user)
            ->post('/user/confirm-password', ['password' => 'CurrentPassword123!'])
            ->assertRedirect();

        $this->assertNotNull(session('auth.password_confirmed_at'));
    }

    public function test_wrong_password_is_not_confirmed(): void
    {
        $user = User::factory()->create(['password' => 'CurrentPassword123!']);

        $this->actingAs($user)
            ->post('/user/confirm-password', ['password' => 'WrongPassword123!'])
            ->assertSessionHasErrors('password');

        $this->assertNull(session('auth.password_confirmed_at'));
    }

    public function test_password_update_requires_authentication(): void
    {
        $this->put('/user/password', [
            'current_password' => 'CurrentPassword123!',
            'password' => 'BrandNewPassword456!',
            'password_confirmation' => 'BrandNewPassword456!',
        ])->assertRedirect('/login');
    }
}
