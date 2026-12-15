<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NoticeSeeder;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep tests independent of the real .env credentials.
        config([
            'permissions.super_admin.name' => 'Seeded Admin',
            'permissions.super_admin.email' => 'seed-super@example.test',
            'permissions.super_admin.password' => 'SeededSecret123!',
            'app.seed_demo_data' => false,
        ]);
    }

    public function test_local_seed_creates_reference_data_and_super_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('permissions', ['name' => 'site-content.manage']);

        $admin = User::whereEmail('seed-super@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertSame(1, User::count());

        $this->assertGreaterThan(0, SchoolClass::count());
        $this->assertGreaterThan(0, AcademicYear::count());
        $this->assertGreaterThan(0, Subject::count());
        $this->assertGreaterThan(0, Notice::count());
        $this->assertDatabaseHas('notices', [
            'title_en' => 'Annual examination routine published',
            'is_published' => true,
        ]);
    }

    public function test_production_seed_only_creates_roles_permissions_and_super_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // --force skips the production confirmation prompt of db:seed.
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('roles', ['name' => 'super-admin']);
        $this->assertDatabaseHas('permissions', ['name' => 'site-content.manage']);

        $admin = User::whereEmail('seed-super@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertSame(1, User::count());

        // Reference data must never be seeded in production.
        $this->assertSame(0, SchoolClass::count());
        $this->assertSame(0, AcademicYear::count());
        $this->assertSame(0, Subject::count());
        $this->assertSame(0, Notice::count());
    }

    public function test_missing_credentials_are_rejected_in_every_environment(): void
    {
        config([
            'permissions.super_admin.email' => null,
            'permissions.super_admin.password' => null,
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_missing_credentials_are_rejected_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'permissions.super_admin.email' => null,
            'permissions.super_admin.password' => null,
        ]);

        $this->expectException(RuntimeException::class);

        (new RolesAndSuperAdminSeeder)->run();
    }

    public function test_demo_data_requires_the_opt_in_flag(): void
    {
        $this->seed(DatabaseSeeder::class);

        // DemoDataSeeder would create staff accounts; only the Super Admin exists.
        $this->assertSame(1, User::count());
    }

    public function test_notice_seeder_is_idempotent(): void
    {
        $this->seed(NoticeSeeder::class);
        $this->seed(NoticeSeeder::class);

        $this->assertSame(3, Notice::count());
    }
}
