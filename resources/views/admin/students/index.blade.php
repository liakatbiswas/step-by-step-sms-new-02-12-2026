<x-app-layout :title="__('Students')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Students') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('View admitted students, permanent Student IDs, and current classroom allocations.') }}
                </p>
            </div>

            @can('students.create-old')
                <a
                    href="{{ route('admin.students.old.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    <span>+ {{ __('Add Old Student') }}</span>
                </a>
            @endcan
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('admin.students.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Student ID or Name...') }}"
                        class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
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
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700">
                            {{ __('Filter') }}
                        </button>
                        @if (array_filter($filters))
                            <a href="{{ route('admin.students.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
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
                            <th class="px-4 py-3">{{ __('Student ID') }}</th>
                            <th class="px-4 py-3">{{ __('Student Name') }}</th>
                            <th class="px-4 py-3">{{ __('Current Classroom') }}</th>
                            <th class="px-4 py-3">{{ __('Class Roll') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($students as $student)
                            @php $enrollment = $student->activeEnrollment; @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-indigo-700 dark:text-indigo-300">
                                    {{ $student->student_id }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $student->student_name_en }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $student->student_name_bn }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-700 dark:text-slate-300">
                                    @if ($enrollment?->classroom)
                                        <div class="font-medium text-slate-900 dark:text-white">
                                            {{ $enrollment->classroom->schoolClass?->school_class_name }} · {{ $enrollment->classroom->shift?->shift_name }} · {{ __('Sec') }} {{ $enrollment->classroom->section?->section_name }}
                                        </div>
                                        <div class="text-slate-500">
                                            {{ $enrollment->academicYear?->academic_year_name }}
                                            @if ($enrollment->academic_group)
                                                · {{ $enrollment->academic_group->label() }}
                                            @endif
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $enrollment?->class_roll ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        {{ $student->status->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('admin.students.show', $student) }}"
                                        class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300"
                                    >
                                        {{ __('View Profile') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No students found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $students->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
