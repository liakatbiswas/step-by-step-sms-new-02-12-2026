<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BootstrapSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $envFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envFile = (string) tempnam(sys_get_temp_dir(), 'sms-env-');
        file_put_contents($this->envFile, "APP_ENV=local\nSUPER_ADMIN_EMAIL=\nSUPER_ADMIN_PASSWORD=\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->envFile);

        parent::tearDown();
    }

    public function test_it_writes_credentials_without_printing_the_password(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->artisan('sms:bootstrap-super-admin', ['--env-file' => $this->envFile])
            ->expectsQuestion('Super Admin email', 'local-admin@example.test')
            ->expectsQuestion('Super Admin name', 'Local Admin')
            ->assertSuccessful();

        $contents = (string) file_get_contents($this->envFile);

        $this->assertStringContainsString('SUPER_ADMIN_EMAIL="local-admin@example.test"', $contents);
        $this->assertStringContainsString('SUPER_ADMIN_NAME="Local Admin"', $contents);
        $this->assertMatchesRegularExpression('/^SUPER_ADMIN_PASSWORD="[^"]+"$/m', $contents);

        preg_match('/^SUPER_ADMIN_PASSWORD="([^"]+)"$/m', $contents, $matches);
        $this->assertStringNotContainsString($matches[1], Artisan::output());
    }

    public function test_it_refuses_to_run_outside_the_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('sms:bootstrap-super-admin', ['--env-file' => $this->envFile])
            ->assertFailed();
    }

    public function test_it_refuses_to_replace_existing_values_without_force(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        file_put_contents(
            $this->envFile,
            "SUPER_ADMIN_EMAIL=\"existing@example.test\"\nSUPER_ADMIN_PASSWORD=\"ExistingSecret123!\"\n"
        );

        $this->artisan('sms:bootstrap-super-admin', ['--env-file' => $this->envFile])
            ->assertFailed();

        $this->assertStringContainsString('ExistingSecret123!', (string) file_get_contents($this->envFile));
    }
}
