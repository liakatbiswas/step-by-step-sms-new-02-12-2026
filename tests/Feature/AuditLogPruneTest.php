<?php

namespace Tests\Feature;

use App\Enums\AuditCategory;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogPruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_deletes_only_records_older_than_retention_period(): void
    {
        $old = AuditLog::create([
            'category' => AuditCategory::Account,
            'action' => 'old_action',
            'description' => 'Old audit record',
            'occurred_at' => now()->subDays(31),
        ]);
        $recent = AuditLog::create([
            'category' => AuditCategory::Account,
            'action' => 'recent_action',
            'description' => 'Recent audit record',
            'occurred_at' => now()->subDays(29),
        ]);

        $this->artisan('audit:prune', ['--days' => 30])
            ->expectsOutputToContain('Deleted 1 audit log record(s)')
            ->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recent->id]);
    }

    public function test_dry_run_does_not_delete_records(): void
    {
        $log = AuditLog::create([
            'category' => AuditCategory::Account,
            'action' => 'dry_run_action',
            'description' => 'Dry run audit record',
            'occurred_at' => now()->subDays(400),
        ]);

        $this->artisan('audit:prune', ['--dry-run' => true])
            ->expectsOutputToContain('Would delete 1 audit log record(s)')
            ->assertSuccessful();

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
    }
}
