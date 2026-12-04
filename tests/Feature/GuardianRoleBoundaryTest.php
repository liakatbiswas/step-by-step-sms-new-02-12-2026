<?php

namespace Tests\Feature;

use App\Actions\Guardian\LinkGuardianToStudentAction;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuardianRoleBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'permissions.super_admin.email' => 'guardian-boundary@example.test',
            'permissions.super_admin.password' => 'SuperSecret123!',
        ]);

        $this->seed(RolesAndSuperAdminSeeder::class);
    }

    public function test_user_without_create_account_permission_cannot_create_a_guardian(): void
    {
        Role::findByName('clerk', 'web')->revokePermissionTo('guardians.create-account');

        $actor = User::factory()->create();
        $actor->assignRole('clerk');

        try {
            (new LinkGuardianToStudentAction)->execute(new Student, [
                'name' => 'Unauthorized Guardian',
                'phone' => '01712345678',
                'relationship' => 'father',
                'is_primary' => true,
            ], $actor);
            $this->fail('Creating a guardian account should have been rejected.');
        } catch (ValidationException) {
            // Expected: the actor lacks guardians.create-account.
        }

        $this->assertDatabaseMissing('users', ['verified_phone' => '01712345678']);
    }

    public function test_non_super_admin_cannot_attach_guardian_role_to_an_existing_user(): void
    {
        $existingUser = User::factory()->create([
            'verified_phone' => '01712345678',
            'phone_verified_at' => now(),
        ]);

        $actor = User::factory()->create();
        $actor->assignRole('admin');

        $this->assertFalse($actor->hasRole('super-admin'));
        $this->assertTrue($actor->can('guardians.create-account'));
        $this->assertFalse($actor->can('guardians.assign-role'));

        try {
            (new LinkGuardianToStudentAction)->execute(new Student, [
                'name' => $existingUser->name,
                'phone' => '01712345678',
                'relationship' => 'father',
                'is_primary' => true,
            ], $actor);
            $this->fail('Attaching the Guardian role should have been rejected.');
        } catch (ValidationException) {
            // Expected: only Super Admin may attach the Guardian role.
        }

        $this->assertFalse($existingUser->fresh()->hasRole('guardian'));
    }
}
