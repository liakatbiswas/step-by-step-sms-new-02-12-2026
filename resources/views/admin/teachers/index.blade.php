<x-app-layout :title="__('Teachers')" :crumbs="['Teachers' => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Teachers') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('View teacher accounts and their current Class Teacher and subject teaching assignments.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('teaching-assignments.manage')
                    <a href="{{ route('admin.class-teachers.index') }}"
                       class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        {{ __('Class Teachers') }}
                    </a>
                    <a href="{{ route('admin.teaching-assignments.index') }}"
                       class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Teaching Assignments') }}
                    </a>
                @endcan
                @can('users.create')
                    <a href="{{ route('admin.users.create') }}"
                       class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        {{ __('Create Teacher Account') }}
                    </a>
                @endcan
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('admin.teachers.index') }}"
                      class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input type="search" name="search" value="{{ $search }}"
                           placeholder="{{ __('Search by name, email, or mobile...') }}"
                           class="w-full max-w-sm rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    <select name="status"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="all" @selected($status === 'all')>{{ __('All Statuses') }}</option>
                        <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected($status === 'inactive')>{{ __('Inactive') }}</option>
                    </select>
                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700">
                            {{ __('Search') }}
                        </button>
                        @if ($search !== '' || $status !== 'all')
                            <a href="{{ route('admin.teachers.index') }}"
                               class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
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
                            <th class="px-4 py-3">{{ __('Teacher') }}</th>
                            <th class="px-4 py-3">{{ __('Mobile') }}</th>
                            <th class="px-4 py-3">{{ __('Class Teacher Classrooms') }}</th>
                            <th class="px-4 py-3">{{ __('Active Subject Assignments') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($teachers as $teacher)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $teacher->name }}</div>
                                    @if ($teacher->email)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $teacher->email }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                                    {{ $teacher->verified_phone ?? $teacher->phone ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $teacher->class_teacher_classrooms_count }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $teacher->active_assignments_count }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($teacher->is_active)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                                    @else
                                        <span class="inline-flex rounded-md bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ __('Inactive') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.teachers.show', $teacher) }}"
                                           class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ __('View Profile') }}
                                        </a>
                                        @can('users.edit')
                                            <a href="{{ route('admin.users.edit', $teacher) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                                                {{ __('Edit User') }}
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No teachers found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($teachers->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $teachers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
