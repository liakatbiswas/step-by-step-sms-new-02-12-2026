<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--days= : Override the configured retention period} {--dry-run : Report how many rows would be removed}';

    protected $description = 'Delete audit logs older than the configured retention period';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('audit.retention_days'));

        if ($days < 1) {
            $this->error('The retention period must be at least 1 day.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $query = AuditLog::query()->where('occurred_at', '<', $cutoff);

        if ($this->option('dry-run')) {
            $count = (clone $query)->count();
            $this->info("Would delete {$count} audit log record(s) older than {$days} day(s).");

            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} audit log record(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
