<x-app-layout :title="__('Guardians')">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Guardians') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('View verified guardian accounts and their linked students.') }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('admin.guardians.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Search by name, verified mobile, or email...') }}"
                        class="w-full max-w-sm rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <div class="flex items-center gap-2">
                        <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700">
                            {{ __('Search') }}
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('admin.guardians.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                {{ __('Reset') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Guardian Name') }}</th>
                            <th class="px-4 py-3">{{ __('Verified Mobile') }}</th>
                            <th class="px-4 py-3">{{ __('Roles') }}</th>
                            <th class="px-4 py-3">{{ __('Linked Students') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($guardians as $guardian)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $guardian->user->name }}</div>
                                    @if ($guardian->user->email)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $guardian->user->email }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                                    {{ $guardian->user->verified_phone }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $guardian->user->getRoleNames()->map(fn ($r) => ucwords(str_replace('-', ' ', $r)))->implode(', ') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $guardian->students_count }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($guardian->user->is_active)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                                    @else
                                        <span class="inline-flex rounded-md bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ __('Inactive') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('admin.guardians.show', $guardian) }}"
                                        class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300"
                                    >
                                        {{ __('View Profile') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No guardians found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($guardians->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $guardians->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
