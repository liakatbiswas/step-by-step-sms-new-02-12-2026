<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditCategory;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $category = trim((string) $request->string('category'));
        $actorId = $request->integer('actor_id') ?: null;
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $search = trim((string) $request->string('search'));

        $query = AuditLog::query()
            ->with('actor')
            ->latest('occurred_at')
            ->latest('id');

        if ($category !== '' && AuditCategory::tryFrom($category)) {
            $query->where('category', $category);
        }

        if ($actorId) {
            $query->where('actor_id', $actorId);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $startUtc = Carbon::createFromFormat('Y-m-d', $dateFrom, 'Asia/Dhaka')
                ->startOfDay()
                ->utc();
            $query->where('occurred_at', '>=', $startUtc);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $endUtc = Carbon::createFromFormat('Y-m-d', $dateTo, 'Asia/Dhaka')
                ->endOfDay()
                ->utc();
            $query->where('occurred_at', '<=', $endUtc);
        }

        if ($search !== '') {
            $query->where(function ($sq) use ($search) {
                $sq->where('description', 'like', "%{$search}%")
                    ->orWhere('subject_label', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%");
            });
        }

        $actorIds = AuditLog::query()
            ->whereNotNull('actor_id')
            ->distinct()
            ->pluck('actor_id');

        $actors = User::query()
            ->whereIn('id', $actorIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'categories' => AuditCategory::cases(),
            'actors' => $actors,
            'filters' => [
                'category' => $category,
                'actor_id' => $actorId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'search' => $search,
            ],
        ]);
    }
}
