<?php

namespace App\Services;

use App\Enums\AuditCategory;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditLogger
{
    /** @var array<int, string> */
    private const BLOCKED_KEY_FRAGMENTS = ['password', 'secret', 'token'];

    private static ?bool $tableExistsCache = null;

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        AuditCategory $category,
        string $action,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?User $actor = null,
        ?int $actorIdOverride = null,
        ?string $actorNameOverride = null,
    ): ?AuditLog {
        if (! self::tableIsReady()) {
            return null;
        }

        try {
            $resolvedActor = $actor ?? Auth::user();
            $actorName = $actorNameOverride
                ?? $resolvedActor?->name
                ?? (app()->runningInConsole() ? 'System / CLI' : 'System');

            return AuditLog::query()->create([
                'category' => $category,
                'action' => mb_substr($action, 0, 80),
                'description' => mb_substr($description, 0, 255),
                'subject_type' => $subject ? mb_substr(class_basename($subject), 0, 120) : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subjectLabel !== null ? mb_substr($subjectLabel, 0, 160) : null,
                'old_values' => self::sanitize($oldValues),
                'new_values' => self::sanitize($newValues),
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
                'actor_id' => $actorIdOverride ?? $resolvedActor?->id,
                'actor_name' => mb_substr($actorName, 0, 120),
                'ip_address' => app()->runningInConsole() ? 'CLI' : request()->ip(),
                'occurred_at' => now(),
            ]);
        } catch (Throwable $exception) {
            // Report the failure without the payload or exception message, which could contain sensitive data.
            Log::error('Audit log write failed.', [
                'category' => $category->value,
                'action' => $action,
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private static function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];
        foreach ($values as $key => $value) {
            $lowerKey = strtolower((string) $key);
            foreach (self::BLOCKED_KEY_FRAGMENTS as $fragment) {
                if (str_contains($lowerKey, $fragment)) {
                    continue 2;
                }
            }

            if (is_array($value)) {
                $clean[$key] = self::sanitize($value);
            } elseif ($value instanceof \BackedEnum) {
                $clean[$key] = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $clean[$key] = $value->format('Y-m-d H:i:s');
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = (string) $value;
            }
        }

        return $clean === [] ? null : $clean;
    }

    private static function tableIsReady(): bool
    {
        if (self::$tableExistsCache !== null) {
            return self::$tableExistsCache;
        }

        try {
            self::$tableExistsCache = Schema::hasTable('audit_logs');
        } catch (Throwable) {
            self::$tableExistsCache = false;
        }

        return self::$tableExistsCache;
    }
}
