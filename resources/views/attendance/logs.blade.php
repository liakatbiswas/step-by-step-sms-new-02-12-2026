<x-app-layout :title="__('Attendance Correction History')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Attendance Correction History') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Audit trail of all attendance corrections with old status, new status, reason, and editor.') }}
                </p>
            </div>
            @if (auth()->user()->can('attendance.take') || auth()->user()->can('attendance.manage-all'))
                <a href="{{ route('attendance.index', ['academic_year_id' => $selectedYearId, 'classroom_id' => $selectedClassroomId]) }}"
                   class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    ← {{ __('Back to Daily Attendance') }}
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('attendance.logs') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-6 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Year') }}</label>
                <select name="academic_year_id" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>
                            {{ $year->academic_year_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Classroom') }}</label>
                <select name="classroom_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Classrooms') }}</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($selectedClassroomId == $classroom->id)>
                            {{ $classroom->displayLabel() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('From Date') }}</label>
                <input type="date" name="from_date" value="{{ $fromDate }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('To Date') }}</label>
                <input type="date" name="to_date" value="{{ $toDate }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Student') }}</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('ID or name...') }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('attendance.logs') }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Student & Classroom') }}</th>
                            <th class="px-4 py-3">{{ __('Change') }}</th>
                            <th class="px-4 py-3">{{ __('Reason') }}</th>
                            <th class="px-4 py-3">{{ __('Corrected By') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">
                                    {{ $log->attendance_date->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $log->student->student_name_en }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        <span class="font-mono">{{ $log->student->student_id }}</span>
                                        · {{ $log->classroom->displayLabel() }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium {{ $log->old_status->badgeClasses() }}">
                                            {{ $log->old_status->label() }}
                                        </span>
                                        <span class="text-slate-400">→</span>
                                        <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium {{ $log->new_status->badgeClasses() }}">
                                            {{ $log->new_status->label() }}
                                        </span>
                                    </div>
                                    @if ($log->old_remark !== $log->new_remark)
                                        <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            {{ __('Remark') }}: {{ $log->old_remark ?: '—' }} → {{ $log->new_remark ?: '—' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="max-w-xs px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    {{ $log->reason }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="text-sm font-medium text-slate-900 dark:text-white">{{ $log->correctedBy?->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $log->corrected_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No attendance correction logs found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
