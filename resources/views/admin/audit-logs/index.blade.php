<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Audit Activity Log') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                {{ __('Centralized record of critical school system actions — Who, When, What changed, and Why (passwords are never logged).') }}
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Category') }}</label>
                    <select name="category" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Categories') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}" @selected($filters['category'] === $cat->value)>
                                {{ $cat->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Performed By') }}</label>
                    <select name="actor_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Users') }}</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected($filters['actor_id'] === $actor->id)>
                                {{ $actor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('From Date') }}</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('To Date') }}</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Keyword') }}</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Student ID, action, reason...') }}"
                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                    >
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 cursor-pointer">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- Audit Log Table --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('When (Dhaka)') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Category') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Who') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('What Changed') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Why (Reason)') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 align-top">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 dark:text-slate-400">
                                    <div>{{ $log->occurred_at->timezone('Asia/Dhaka')->format('d M Y') }}</div>
                                    <div class="text-slate-400 dark:text-slate-500">{{ $log->occurred_at->timezone('Asia/Dhaka')->format('h:i:s A') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 font-semibold {{ $log->category->badgeClasses() }}">
                                        {{ $log->category->label() }}
                                    </span>
                                    <div class="text-[11px] font-mono text-slate-400 dark:text-slate-500 mt-1">{{ $log->action }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $log->actor?->name ?? $log->actor_name ?? 'System' }}</div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500">{{ $log->ip_address ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-800 dark:text-slate-200 max-w-md">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $log->description }}</div>
                                    @if ($log->subject_label)
                                        <div class="text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Target') }}: {{ $log->subject_label }}</div>
                                    @endif

                                    @if ($log->old_values || $log->new_values)
                                        <details class="mt-1.5">
                                            <summary class="cursor-pointer text-[11px] font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                {{ __('View Change Details') }}
                                            </summary>
                                            <div class="mt-1.5 grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 rounded-lg p-2">
                                                @if ($log->old_values)
                                                    <div>
                                                        <div class="font-semibold text-slate-500 dark:text-slate-400 mb-0.5">{{ __('Before') }}</div>
                                                        <pre class="whitespace-pre-wrap break-all font-mono text-slate-700 dark:text-slate-300">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    </div>
                                                @endif
                                                @if ($log->new_values)
                                                    <div>
                                                        <div class="font-semibold text-slate-500 dark:text-slate-400 mb-0.5">{{ __('After') }}</div>
                                                        <pre class="whitespace-pre-wrap break-all font-mono text-slate-800 dark:text-slate-200">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    </div>
                                                @endif
                                            </div>
                                        </details>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300 max-w-xs">
                                    {{ $log->reason ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No audit activity logs found for the selected filters.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>


