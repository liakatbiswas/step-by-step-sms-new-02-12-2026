<x-app-layout>
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Office Student Reports') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                    {{ __('Filter student rosters by academic year, class, shift, section, group, or status, then print or export CSV for Excel.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('reports.students.print')
                    <a
                        href="{{ route('admin.reports.students.print', request()->query()) }}"
                        target="_blank"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                    >
                        {{ __('Print Roster') }}
                    </a>
                @endcan
                @can('reports.students.export')
                    <a
                        href="{{ route('admin.reports.students.csv', request()->query()) }}"
                        class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-500/20"
                    >
                        {{ __('Export CSV (Excel)') }}
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.reports.students.index') }}" class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Academic Year') }}</label>
                    <select name="academic_year_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Years') }}</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($filters['academic_year_id'] === $year->id)>
                                {{ $year->academic_year_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Class') }}</label>
                    <select name="school_class_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Classes') }}</option>
                        @foreach ($classes as $schoolClass)
                            <option value="{{ $schoolClass->id }}" @selected($filters['school_class_id'] === $schoolClass->id)>
                                {{ $schoolClass->school_class_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Shift') }}</label>
                    <select name="shift_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Shifts') }}</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected($filters['shift_id'] === $shift->id)>
                                {{ $shift->shift_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Classroom') }}</label>
                    <select name="classroom_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Classrooms') }}</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($filters['classroom_id'] === $classroom->id)>
                                {{ $classroom->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Academic Group') }}</label>
                    <select name="academic_group" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($academicGroups as $group)
                            <option value="{{ $group->value }}" @selected($filters['academic_group'] === $group->value)>
                                {{ $group->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Student Status') }}</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="all" @selected($filters['status'] === 'all')>{{ __('All Statuses') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Search') }}</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Student ID, Name, or Parent...') }}"
                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                    >
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 cursor-pointer">
                        {{ __('Apply Filter') }}
                    </button>
                    <a href="{{ route('admin.reports.students.index') }}" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Total Matched') }}</div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ $summary['total'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Studying') }}</div>
                <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1">{{ $summary['studying'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Left / Transferred') }}</div>
                <div class="text-2xl font-bold text-amber-700 dark:text-amber-300 mt-1">{{ $summary['left'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Completed') }}</div>
                <div class="text-2xl font-bold text-indigo-700 dark:text-indigo-300 mt-1">{{ $summary['completed'] }}</div>
            </div>
        </div>

        {{-- Directory Table --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('Roll') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Student') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Classroom & Group') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Parents') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Guardian Contact') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($enrollments as $enrollment)
                            @php
                                $student = $enrollment->student;
                                $parents = $student?->parents;
                                $primaryGuardian = $student?->guardians
                                    ?->sortByDesc(fn ($g) => (bool) ($g->pivot->is_primary ?? false))
                                    ->first();
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                    {{ $enrollment->class_roll }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $student->student_name_en }}</div>
                                    @if ($student->student_name_bn)
                                        <div class="text-xs text-slate-600 dark:text-slate-400">{{ $student->student_name_bn }}</div>
                                    @endif
                                    <div class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $student->student_id }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    <div class="font-medium">{{ $enrollment->classroom->displayLabel() }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">
                                        {{ $enrollment->academicYear->academic_year_name }}
                                        @if ($enrollment->academic_group)
                                            &middot; {{ $enrollment->academic_group->label() }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    <div><span class="text-slate-400 dark:text-slate-500">F:</span> {{ $parents?->father_name_en ?: ($parents?->father_name_bn ?: '—') }}</div>
                                    <div><span class="text-slate-400 dark:text-slate-500">M:</span> {{ $parents?->mother_name_en ?: ($parents?->mother_name_bn ?: '—') }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                    {{ $primaryGuardian?->user?->verified_phone ?? $primaryGuardian?->user?->phone ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-medium text-slate-800 dark:text-slate-200">
                                        {{ $student->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No students matched the selected report filters.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($enrollments->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $enrollments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>



