<x-app-layout :title="__('Mark Entry')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Mark Entry') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $canManageAll ? __('Select an exam to enter or manage marks for any classroom and subject.') : __('Select an exam to enter marks for your assigned classrooms and subjects.') }}
                </p>
            </div>
            @if (auth()->user()->can('marks.verify') || auth()->user()->can('marks.approve') || auth()->user()->can('marks.manage-all'))
                <a href="{{ route('marks.review.index', ['academic_year_id' => $selectedYearId, 'exam_id' => $selectedExamId]) }}"
                   class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    {{ __('Mark Verification Queue') }}
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('marks.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-900">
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
                <select name="exam_id" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @forelse ($exams as $exam)
                        <option value="{{ $exam->id }}" @selected($selectedExamId == $exam->id)>
                            {{ $exam->schoolClass->school_class_name }} — {{ $exam->displayName() }}
                            ({{ $exam->is_mark_entry_open ? __('Open') : __('Closed') }})
                        </option>
                    @empty
                        <option value="">{{ __('No configured exams found') }}</option>
                    @endforelse
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Load') }}
                </button>
            </div>
        </form>

        @if ($selectedExam && ! $selectedExam->is_mark_entry_open)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                {{ __('Mark entry is currently CLOSED for this exam. You can view existing sheets, but edits and submissions are disabled until opened.') }}
            </div>
        @endif

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Classroom') }}</th>
                            <th class="px-4 py-3">{{ __('Subject') }}</th>
                            <th class="px-4 py-3">{{ __('Marks Structure') }}</th>
                            <th class="px-4 py-3">{{ __('Workflow Status') }}</th>
                            <th class="px-4 py-3">{{ __('Progress') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($slots as $slot)
                            @php
                                $classroom = $slot['classroom'];
                                $examSubject = $slot['exam_subject'];
                                $sheet = $slot['sheet'];
                                $status = $sheet?->status ?? \App\Enums\MarkWorkflowStatus::Draft;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">
                                    {{ $classroom->displayLabel() }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">
                                        <span class="font-mono text-xs text-slate-500">{{ $examSubject->academicSubject->subject->subject_code }}</span>
                                        {{ $examSubject->academicSubject->subject->displayName() }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $examSubject->academicSubject->groupLabel() }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ __('Full') }}: {{ \App\Models\ExamSubject::formatMark($examSubject->total_full_marks) }}
                                    · {{ __('Pass') }}: {{ \App\Models\ExamSubject::formatMark($examSubject->total_pass_marks) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $status->badgeClasses() }}">
                                        {{ $status->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    @if ($sheet)
                                        {{ __('Scored') }}: {{ $sheet->scored_count }}
                                        · {{ __('Absent') }}: {{ $sheet->absent_count }}
                                        @if ($sheet->not_entered_count > 0)
                                            · <span class="text-amber-600 dark:text-amber-400">{{ __('Pending') }}: {{ $sheet->not_entered_count }}</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">{{ __('Not started') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('marks.entry', [$selectedExam, $classroom, $examSubject]) }}"
                                       class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                        {{ $status === \App\Enums\MarkWorkflowStatus::Draft && $selectedExam->is_mark_entry_open ? __('Enter Marks') : __('View Sheet') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No eligible mark entry sheets found for your assignments in this exam.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
