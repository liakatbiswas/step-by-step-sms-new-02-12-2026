<x-app-layout :title="__('Admission Applications')" :crumbs="['Admission Applications' => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Review submitted admission applications, edit details, select applicants, and publish the selected list.') }}
                </p>
            </div>

            <a
                href="{{ route('admission.selected-list') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                {{ __('View Public Selected List') }}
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

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $counts['all'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-amber-600 dark:text-amber-400">{{ __('Pending') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $counts['pending'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-indigo-600 dark:text-indigo-400">{{ __('Selected') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $counts['selected'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-emerald-600 dark:text-emerald-400">{{ __('Published') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $counts['published'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ __('Rejected') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $counts['rejected'] }}</p>
            </div>
        </div>

        {{-- Publish / Unpublish Selected List Panel --}}
        @canany('admissions.publish-list|admissions.unpublish-list')
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/20">
                <p class="mb-3 text-sm font-semibold text-slate-800 dark:text-slate-100">
                    {{ __('Publish / Unpublish Public Selected List') }}
                </p>
                <form method="POST" action="{{ route('admin.admissions.publish-selected') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">{{ __('Academic Year') }}</label>
                        <select
                            name="academic_year_id"
                            required
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" @selected(($filters['academic_year_id'] ?? null) === $year->id)>
                                    {{ $year->academic_year_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">{{ __('School Class') }} ({{ __('Optional') }})</label>
                        <select
                            name="school_class_id"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">{{ __('All Classes') }}</option>
                            @foreach ($schoolClasses as $schoolClass)
                                <option value="{{ $schoolClass->id }}" @selected(($filters['school_class_id'] ?? null) === $schoolClass->id)>
                                    {{ $schoolClass->school_class_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @can('admissions.publish-list')
                        <button
                            type="submit"
                            class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            {{ __('Publish Selected List') }}
                        </button>
                    @endcan

                    @can('admissions.unpublish-list')
                        <button
                            type="submit"
                            formaction="{{ route('admin.admissions.unpublish-selected') }}"
                            class="cursor-pointer rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-950/30"
                        >
                            {{ __('Unpublish') }}
                        </button>
                    @endcan
                </form>
            </div>
        @endcanany

        {{-- Filter & Table --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('admin.admissions.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('App No, Name, or Phone...') }}"
                        class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />

                    <select name="academic_year_id" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">{{ __('All Academic Years') }}</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($filters['academic_year_id'] === $year->id)>{{ $year->academic_year_name }}</option>
                        @endforeach
                    </select>

                    <select name="school_class_id" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">{{ __('All Classes') }}</option>
                        @foreach ($schoolClasses as $schoolClass)
                            <option value="{{ $schoolClass->id }}" @selected($filters['school_class_id'] === $schoolClass->id)>{{ $schoolClass->school_class_name }}</option>
                        @endforeach
                    </select>

                    <select name="shift_id" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">{{ __('All Shifts') }}</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected($filters['shift_id'] === $shift->id)>{{ $shift->shift_name }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="pending" @selected($filters['status'] === 'pending')>{{ __('Pending') }}</option>
                        <option value="selected" @selected($filters['status'] === 'selected')>{{ __('Selected') }}</option>
                        <option value="rejected" @selected($filters['status'] === 'rejected')>{{ __('Rejected') }}</option>
                        <option value="admitted" @selected($filters['status'] === 'admitted')>{{ __('Admitted') }}</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                            {{ __('Filter') }}
                        </button>
                        @if (array_filter($filters))
                            <a href="{{ route('admin.admissions.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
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
                            <th class="px-4 py-3">{{ __('Application Number') }}</th>
                            <th class="px-4 py-3">{{ __('Applicant') }}</th>
                            <th class="px-4 py-3">{{ __('Class & Year') }}</th>
                            <th class="px-4 py-3">{{ __('Shift') }}</th>
                            <th class="px-4 py-3">{{ __('Guardian') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($applications as $application)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                                    {{ $application->application_number }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $application->student_name_en }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $application->student_name_bn }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $application->schoolClass?->school_class_name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $application->academicYear?->academic_year_name }}
                                        @if ($application->selected_group)
                                            · {{ $application->selected_group->label() }}
                                        @elseif ($application->preferred_group)
                                            · {{ $application->preferred_group->label() }}
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    <div class="text-slate-500 dark:text-slate-400">
                                        {{ __('Pref') }}: {{ $application->preferredShift?->shift_name }}
                                    </div>
                                    @if ($application->selectedShift)
                                        <div class="font-semibold text-emerald-700 dark:text-emerald-400">
                                            {{ __('Sel') }}: {{ $application->selectedShift->shift_name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $application->guardian_name }}</div>
                                    <div class="font-mono text-slate-500 dark:text-slate-400">{{ $application->guardian_phone }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @php
                                        $badgeClass = match ($application->status) {
                                            'selected' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
                                            'admitted' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                            'rejected' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                            default => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                        };
                                    @endphp
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                            {{ $application->statusLabel() }}
                                        </span>
                                        @if ($application->selected_published_at)
                                            <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                {{ __('Published') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.admissions.show', $application) }}"
                                            class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25"
                                        >
                                            {{ __('View / Review') }}
                                        </a>
                                        @can('admissions.edit')
                                            @if ($application->isEditable())
                                                <a
                                                    href="{{ route('admin.admissions.edit', $application) }}"
                                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                                >
                                                    {{ __('Edit') }}
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No admission applications found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($applications->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
