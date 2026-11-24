<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_is_hashed_when_a_user_is_created(): void
    {
        $user = User::create([
            'name' => 'Hash Check',
            'email' => 'hash@example.com',
            'password' => 'PlainTextPassword123!',
        ]);

        $this->assertNotSame('PlainTextPassword123!', $user->password);
        $this->assertTrue(Hash::check('PlainTextPassword123!', $user->password));
    }

    public function test_sensitive_attributes_are_hidden_from_serialization(): void
    {
        $user = User::factory()->create();
        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    public function test_only_declared_fillable_attributes_are_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Mass Assign',
            'email' => 'mass@example.com',
            'password' => 'SomePassword123!',
            'is_admin' => true,
        ]);

        $this->assertArrayHasKey('name', $user->getAttributes());
        $this->assertArrayHasKey('email', $user->getAttributes());
        $this->assertArrayHasKey('password', $user->getAttributes());
        $this->assertArrayNotHasKey('is_admin', $user->getAttributes());
    }

    public function test_email_verified_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->assertInstanceOf(
            Carbon::class,
            $user->fresh()->email_verified_at
        );
    }

    public function test_a_user_can_be_assigned_and_checked_for_roles(): void
    {
        Role::create(['name' => 'teacher', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('teacher');

        $this->assertTrue($user->fresh()->hasRole('teacher'));
        $this->assertFalse($user->fresh()->hasRole('super-admin'));
    }
}
