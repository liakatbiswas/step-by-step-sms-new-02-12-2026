<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Front-end assets are not required for feature tests.
        $this->withoutVite();
    }

    /**
     * Give an existing user a valid Bangladeshi mobile number and mark both
     * contact details as manually verified (as an authorized verifier would).
     */
    protected function markContactsVerified(User $user, string $phone): User
    {
        $user->forceFill([
            'phone' => $phone,
            'email_verified_at' => now(),
            'verified_phone' => $phone,
            'phone_verified_at' => now(),
        ])->saveQuietly();

        return $user->fresh();
    }

    /**
     * Create an administrative user whose profile passes EnsureProfileIsReady.
     */
    protected function verifiedUser(array $attributes = [], string $phone = '01711111111'): User
    {
        return $this->markContactsVerified(User::factory()->create($attributes), $phone);
    }
}
