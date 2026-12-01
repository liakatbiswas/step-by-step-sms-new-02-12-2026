<x-app-layout :title="__('Mark Verification & Approval')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Mark Verification & Approval') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Review submitted mark sheets, verify accuracy, and approve them for result publication.') }}
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('marks.review.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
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
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Exam') }}</label>
                <select name="exam_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Exams') }}</option>
                    @foreach ($exams as $exam)
                        <option value="{{ $exam->id }}" @selected($selectedExamId == $exam->id)>
                            {{ $exam->schoolClass->school_class_name }} — {{ $exam->displayName() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Workflow Status') }}</label>
                <select name="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($selectedStatus === $st->value)>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('marks.review.index') }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Exam & Classroom') }}</th>
                            <th class="px-4 py-3">{{ __('Subject') }}</th>
                            <th class="px-4 py-3">{{ __('Counts') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Audit Trail') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Review') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($sheets as $sheet)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $sheet->exam->displayName() }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $sheet->classroom->displayLabel() }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">
                                        {{ $sheet->examSubject->academicSubject->subject->displayName() }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $sheet->examSubject->academicSubject->groupLabel() }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ __('Scored') }}: {{ $sheet->scored_count }}
                                    · {{ __('Absent') }}: {{ $sheet->absent_count }}
                                    @if ($sheet->not_entered_count > 0)
                                        · <span class="text-amber-600">{{ __('Pending') }}: {{ $sheet->not_entered_count }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $sheet->status->badgeClasses() }}">
                                        {{ $sheet->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                    @if ($sheet->submittedBy)
                                        <div>{{ __('Submitted') }}: {{ $sheet->submittedBy->name }}</div>
                                    @endif
                                    @if ($sheet->verifiedBy)
                                        <div>{{ __('Verified') }}: {{ $sheet->verifiedBy->name }}</div>
                                    @endif
                                    @if ($sheet->approvedBy)
                                        <div>{{ __('Approved') }}: {{ $sheet->approvedBy->name }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('marks.review.show', $sheet) }}"
                                       class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                        {{ __('Open Sheet') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No mark sheets found for the selected filter.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sheets->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $sheets->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
