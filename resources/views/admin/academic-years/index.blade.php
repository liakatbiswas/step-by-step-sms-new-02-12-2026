<x-app-layout :title="__('Academic Years')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Academic Years') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Manage school academic years (January to December) and set the current session.') }}
                </p>
            </div>

            <a
                href="{{ route('admin.academic-years.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
                <span>+ {{ __('Add Academic Year') }}</span>
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('admin.academic-years.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Search by academic year...') }}"
                        class="w-full max-w-sm rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600"
                        >
                            {{ __('Search') }}
                        </button>
                        @if ($search !== '')
                            <a
                                href="{{ route('admin.academic-years.index') }}"
                                class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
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
                            <th class="px-4 py-3">{{ __('Academic Year Name') }}</th>
                            <th class="px-4 py-3">{{ __('Year') }}</th>
                            <th class="px-4 py-3">{{ __('Duration') }}</th>
                            <th class="px-4 py-3">{{ __('Classrooms') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($academicYears as $academicYear)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40" x-data="{ confirmDelete: false }">
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900 dark:text-white">
                                    <div class="flex items-center gap-2">
                                        <span>{{ $academicYear->academic_year_name }}</span>
                                        @if ($academicYear->is_current)
                                            <span class="inline-flex rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ __('Current') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ $academicYear->year }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                    {{ $academicYear->formattedDateRange() ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                    <a
                                        href="{{ route('admin.classrooms.index', ['academic_year_id' => $academicYear->id]) }}"
                                        class="font-medium text-indigo-600 hover:underline dark:text-indigo-400"
                                    >
                                        {{ $academicYear->classrooms_count }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($academicYear->is_active)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            {{ __('Active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                                            {{ __('Inactive') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if (! $academicYear->is_current)
                                            <form method="POST" action="{{ route('admin.academic-years.set-current', $academicYear) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="cursor-pointer rounded-lg border border-indigo-200 px-2.5 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-50 dark:border-indigo-800/60 dark:text-indigo-300 dark:hover:bg-indigo-500/10"
                                                >
                                                    {{ __('Set Current') }}
                                                </button>
                                            </form>
                                        @endif

                                        <a
                                            href="{{ route('admin.academic-years.edit', $academicYear) }}"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                        >
                                            {{ __('Edit') }}
                                        </a>

                                        @if (! $academicYear->is_current)
                                            <form method="POST" action="{{ route('admin.academic-years.toggle-status', $academicYear) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-50 dark:border-slate-700 dark:text-amber-300 dark:hover:bg-amber-500/10"
                                                >
                                                    {{ $academicYear->is_active ? __('Deactivate') : __('Activate') }}
                                                </button>
                                            </form>

                                            <template x-if="!confirmDelete">
                                                <button
                                                    type="button"
                                                    @click="confirmDelete = true"
                                                    class="cursor-pointer rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:border-rose-800/60 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                >
                                                    {{ __('Delete') }}
                                                </button>
                                            </template>

                                            <template x-if="confirmDelete">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <form method="POST" action="{{ route('admin.academic-years.destroy', $academicYear) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="cursor-pointer rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-700"
                                                        >
                                                            {{ __('Confirm') }}
                                                        </button>
                                                    </form>
                                                    <button
                                                        type="button"
                                                        @click="confirmDelete = false"
                                                        class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                                    >
                                                        {{ __('Cancel') }}
                                                    </button>
                                                </div>
                                            </template>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No academic years found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($academicYears->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $academicYears->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
