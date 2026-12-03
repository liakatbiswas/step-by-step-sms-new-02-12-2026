<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-end gap-2 mb-4">
        <a
            href="{{ route('marksheets.print', $studentResult) }}"
            target="_blank"
            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-700"
        >
            {{ __('Print Marksheet') }}
        </a>
        <a
            href="{{ route('marksheets.pdf', $studentResult) }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700"
        >
            {{ __('Download PDF') }}
        </a>
    </div>

    {{-- Header Summary Card --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                    {{ $studentResult->publication->resultScheme->displayName() }} · {{ $studentResult->academicYear->academic_year_name }}
                </div>
                <h2 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">
                    {{ $studentResult->student->student_name_en }}
                    @if ($studentResult->student->student_name_bn)
                        <span class="text-base font-normal text-slate-500">({{ $studentResult->student->student_name_bn }})</span>
                    @endif
                </h2>
                <div class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Student ID') }}: <span class="font-mono font-semibold">{{ $studentResult->student->student_id }}</span>
                    · {{ $studentResult->schoolClass->school_class_name }}
                    ({{ $studentResult->shift->shift_name }} - {{ $studentResult->classroom->section->section_name }})
                    · {{ __('Roll') }}: <span class="font-semibold">{{ $studentResult->class_roll_snapshot }}</span>
                    @if ($studentResult->academic_group)
                        · {{ __('Group') }}: <span class="font-semibold">{{ $studentResult->academic_group->label() }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-lg px-3 py-1.5 text-sm font-bold {{ $studentResult->is_passed ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' }}">
                    {{ $studentResult->is_passed ? __('PASSED') : __('FAILED') }}
                </span>
                @if ($studentResult->merit_position)
                    <span class="inline-flex rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-bold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                        {{ __('Merit') }}: #{{ $studentResult->merit_position }}
                    </span>
                @endif
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-200 pt-4 sm:grid-cols-5 dark:border-slate-800">
            <div>
                <div class="text-xs text-slate-500">{{ __('Total Marks') }}</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">
                    {{ \App\Models\ExamSubject::formatMark($studentResult->total_marks) }}
                    <span class="text-xs font-normal text-slate-500">/ {{ \App\Models\ExamSubject::formatMark($studentResult->total_full_marks) }}</span>
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('Final GPA') }}</div>
                <div class="mt-0.5 text-lg font-bold text-indigo-600 dark:text-indigo-400">
                    {{ number_format((float) $studentResult->gpa, 2) }}
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('Letter Grade') }}</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">{{ $studentResult->letter_grade }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('GPA (Without 4th)') }}</div>
                <div class="mt-0.5 text-base font-semibold text-slate-700 dark:text-slate-300">
                    {{ number_format((float) $studentResult->gpa_without_fourth, 2) }}
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('4th Subject Bonus GP') }}</div>
                <div class="mt-0.5 text-base font-semibold text-amber-700 dark:text-amber-400">
                    +{{ number_format((float) $studentResult->fourth_subject_bonus_gp, 2) }}
                </div>
            </div>
        </div>
    </div>

    {{-- Subject-wise Breakdown Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('Code') }}</th>
                        <th class="px-4 py-3">{{ __('Subject') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('Full') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('Written') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('MCQ') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('Practical') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('Obtained') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('Grade') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('GP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($studentResult->subjects as $sub)
                        <tr class="{{ $sub->is_fourth_subject ? 'bg-amber-50/40 dark:bg-amber-950/20' : '' }}">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">
                                {{ $sub->subject_code_snapshot }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5 font-medium text-slate-900 dark:text-white">
                                    <span>{{ $sub->displaySubjectName() }}</span>
                                    @if ($sub->is_fourth_subject)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            {{ __('4th Subject') }}
                                        </span>
                                    @endif
                                    @if ($sub->is_absent)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                            {{ __('Absent') }}
                                        </span>
                                    @endif
                                </div>
                                @if ($sub->is_combined_paper && ! empty($sub->paper_breakdown['papers']))
                                    <div class="mt-1 space-y-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        @foreach ($sub->paper_breakdown['papers'] as $paper)
                                            <div>
                                                {{ $paper['name'] }}:
                                                {{ $paper['absent'] ? __('Absent') : \App\Models\ExamSubject::formatMark($paper['obtained']) . '/' . \App\Models\ExamSubject::formatMark($paper['full']) }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300">{{ \App\Models\ExamSubject::formatMark($sub->full_marks) }}</td>
                            <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300">{{ $sub->written_marks !== null ? \App\Models\ExamSubject::formatMark($sub->written_marks) : '—' }}</td>
                            <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300">{{ $sub->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($sub->mcq_marks) : '—' }}</td>
                            <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300">{{ $sub->practical_marks !== null ? \App\Models\ExamSubject::formatMark($sub->practical_marks) : '—' }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-900 dark:text-white">
                                {{ $sub->is_absent ? __('ABS') : \App\Models\ExamSubject::formatMark($sub->obtained_marks) }}
                            </td>
                            <td class="px-4 py-3 text-center font-bold {{ $sub->is_passed ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $sub->letter_grade }}
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-900 dark:text-white">
                                {{ number_format((float) $sub->grade_point, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
