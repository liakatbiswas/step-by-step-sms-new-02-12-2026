<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create an Account');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Jahanara Begum',
            'email' => 'jahanara@example.com',
            'password' => 'Str0ng!Passphrase2026',
            'password_confirmation' => 'Str0ng!Passphrase2026',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::whereEmail('jahanara@example.com')->firstOrFail();
        $this->assertSame('Jahanara Begum', $user->name);
        $this->assertTrue(Hash::check('Str0ng!Passphrase2026', $user->password));
        $this->assertFalse($user->hasRole('super-admin'));
    }

    public function test_registration_requires_name_email_and_password(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'Another User',
            'email' => 'taken@example.com',
            'password' => 'Str0ng!Passphrase2026',
            'password_confirmation' => 'Str0ng!Passphrase2026',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $this->post('/register', [
            'name' => 'Mismatch User',
            'email' => 'mismatch@example.com',
            'password' => 'Str0ng!Passphrase2026',
            'password_confirmation' => 'Different!Passphrase2026',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.com']);
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'Str0ng!Passphrase2026',
        ]);

        $this->post('/login', [
            'email' => 'teacher@example.com',
            'password' => 'Str0ng!Passphrase2026',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_authenticate_with_an_invalid_password(): void
    {
        User::factory()->create(['email' => 'teacher@example.com']);

        $this->from('/login')->post('/login', [
            'email' => 'teacher@example.com',
            'password' => 'wrong-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/dashboard');

        $this->actingAs($user)
            ->get('/register')
            ->assertRedirect('/dashboard');
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $payload = [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', $payload)->assertSessionHasErrors('email');
        }

        $this->post('/login', $payload)->assertStatus(429);
    }
}
