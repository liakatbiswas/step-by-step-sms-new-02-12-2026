<x-app-layout :title="__('Mark Entry Sheet')">
    @php
        $hasWritten = $examSubject->hasWritten();
        $hasMcq = $examSubject->hasMcq();
        $hasPractical = $examSubject->hasPractical();

        $initialRows = $enrollments->mapWithKeys(function ($enrollment) use ($marksByStudent) {
            $mark = $marksByStudent->get($enrollment->student_id);
            $oldRow = old("rows.{$enrollment->id}");

            return [
                $enrollment->id => [
                    'entry_state' => $oldRow['entry_state'] ?? ($mark?->entry_state?->value ?? \App\Enums\MarkEntryState::NotEntered->value),
                    'written_marks' => $oldRow['written_marks'] ?? ($mark?->written_marks !== null ? \App\Models\ExamSubject::formatMark($mark->written_marks) : ''),
                    'mcq_marks' => $oldRow['mcq_marks'] ?? ($mark?->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($mark->mcq_marks) : ''),
                    'practical_marks' => $oldRow['practical_marks'] ?? ($mark?->practical_marks !== null ? \App\Models\ExamSubject::formatMark($mark->practical_marks) : ''),
                ],
            ];
        });
    @endphp

    <div class="space-y-6"
         x-data="{
             rows: @js($initialRows),
             hasWritten: @js($hasWritten),
             hasMcq: @js($hasMcq),
             hasPractical: @js($hasPractical),
             onMarkInput(id) {
                 if (this.rows[id] && this.rows[id].entry_state !== 'scored') {
                     this.rows[id].entry_state = 'scored';
                 }
             },
             setState(id, state) {
                 if (!this.rows[id]) return;
                 this.rows[id].entry_state = state;
                 if (state !== 'scored') {
                     this.rows[id].written_marks = '';
                     this.rows[id].mcq_marks = '';
                     this.rows[id].practical_marks = '';
                 }
             },
             rowTotal(id) {
                 const r = this.rows[id];
                 if (!r || r.entry_state !== 'scored') return '—';
                 const sum = (this.hasWritten ? (parseFloat(r.written_marks) || 0) : 0)
                     + (this.hasMcq ? (parseFloat(r.mcq_marks) || 0) : 0)
                     + (this.hasPractical ? (parseFloat(r.practical_marks) || 0) : 0);
                 return Math.round(sum * 100) / 100;
             }
         }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $examSubject->academicSubject->subject->displayName() }}
                    <span class="font-mono text-base font-normal text-slate-500">({{ $examSubject->academicSubject->subject->subject_code }})</span>
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $exam->displayName() }} · {{ $classroom->displayLabel() }} · {{ $examSubject->academicSubject->groupLabel() }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                @php $status = $sheet?->status ?? \App\Enums\MarkWorkflowStatus::Draft; @endphp
                <span class="inline-flex rounded-md px-3 py-1 text-xs font-semibold {{ $status->badgeClasses() }}">
                    {{ $status->label() }}
                </span>
                <a href="{{ route('marks.index', ['academic_year_id' => $exam->academic_year_id, 'exam_id' => $exam->id]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    ← {{ __('Back') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($sheet?->review_note && $sheet->status === \App\Enums\MarkWorkflowStatus::Draft)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="font-semibold">{{ __('Returned for Revision:') }}</div>
                <p class="mt-1">{{ $sheet->review_note }}</p>
            </div>
        @endif

        {{-- Summary Bar --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs text-slate-500">{{ __('Eligible Students') }}</div>
                <div class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ $enrollments->count() }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-white p-3.5 dark:border-emerald-900/60 dark:bg-slate-900">
                <div class="text-xs text-emerald-600">{{ __('Scored') }}</div>
                <div class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-300">{{ $counts['scored'] }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-white p-3.5 dark:border-rose-900/60 dark:bg-slate-900">
                <div class="text-xs text-rose-600">{{ __('Absent') }}</div>
                <div class="mt-1 text-xl font-bold text-rose-700 dark:text-rose-300">{{ $counts['absent'] }}</div>
            </div>
            <div class="rounded-xl border border-amber-200 bg-white p-3.5 dark:border-amber-900/60 dark:bg-slate-900">
                <div class="text-xs text-amber-600">{{ __('Not Entered') }}</div>
                <div class="mt-1 text-xl font-bold text-amber-700 dark:text-amber-300">{{ $counts['not_entered'] }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('marks.save', [$exam, $classroom, $examSubject]) }}"
              class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            @csrf

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Roll') }}</th>
                            <th class="px-4 py-3">{{ __('Student') }}</th>
                            <th class="px-4 py-3">{{ __('Entry State') }}</th>
                            @if ($hasWritten)
                                <th class="px-4 py-3">
                                    {{ __('Written') }}
                                    <span class="block text-[10px] font-normal normal-case text-slate-400">
                                        ({{ \App\Models\ExamSubject::formatMark($examSubject->written_full_marks) }} / {{ __('Pass') }} {{ \App\Models\ExamSubject::formatMark($examSubject->written_pass_marks) }})
                                    </span>
                                </th>
                            @endif
                            @if ($hasMcq)
                                <th class="px-4 py-3">
                                    {{ __('MCQ') }}
                                    <span class="block text-[10px] font-normal normal-case text-slate-400">
                                        ({{ \App\Models\ExamSubject::formatMark($examSubject->mcq_full_marks) }} / {{ __('Pass') }} {{ \App\Models\ExamSubject::formatMark($examSubject->mcq_pass_marks) }})
                                    </span>
                                </th>
                            @endif
                            @if ($hasPractical)
                                <th class="px-4 py-3">
                                    {{ __('Practical') }}
                                    <span class="block text-[10px] font-normal normal-case text-slate-400">
                                        ({{ \App\Models\ExamSubject::formatMark($examSubject->practical_full_marks) }} / {{ __('Pass') }} {{ \App\Models\ExamSubject::formatMark($examSubject->practical_pass_marks) }})
                                    </span>
                                </th>
                            @endif
                            <th class="px-4 py-3">
                                {{ __('Total') }}
                                <span class="block text-[10px] font-normal normal-case text-slate-400">
                                    ({{ \App\Models\ExamSubject::formatMark($examSubject->total_full_marks) }})
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($enrollments as $enrollment)
                            @php
                                $isFourthForStudent = $enrollment->fourthSubject?->academic_subject_id === $examSubject->academic_subject_id;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                    {{ $enrollment->class_roll }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $enrollment->student->student_name_en }}</span>
                                        @if ($isFourthForStudent)
                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                {{ __('4th') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-xs text-slate-500">{{ $enrollment->student->student_id }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($isEditable)
                                        <select name="rows[{{ $enrollment->id }}][entry_state]"
                                                x-model="rows[{{ $enrollment->id }}].entry_state"
                                                @change="setState({{ $enrollment->id }}, $event.target.value)"
                                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            @foreach (\App\Enums\MarkEntryState::cases() as $stateOpt)
                                                <option value="{{ $stateOpt->value }}">{{ $stateOpt->label() }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        @php $st = $marksByStudent->get($enrollment->student_id)?->entry_state ?? \App\Enums\MarkEntryState::NotEntered; @endphp
                                        <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-semibold {{ $st->badgeClasses() }}">
                                            {{ $st->label() }}
                                        </span>
                                    @endif
                                </td>

                                @if ($hasWritten)
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($isEditable)
                                            <input type="number" step="0.5" min="0" max="{{ $examSubject->written_full_marks }}"
                                                   name="rows[{{ $enrollment->id }}][written_marks]"
                                                   x-model="rows[{{ $enrollment->id }}].written_marks"
                                                   @input="onMarkInput({{ $enrollment->id }})"
                                                   :disabled="rows[{{ $enrollment->id }}].entry_state === 'absent'"
                                                   class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/50">
                                        @else
                                            {{ $marksByStudent->get($enrollment->student_id)?->written_marks !== null ? \App\Models\ExamSubject::formatMark($marksByStudent->get($enrollment->student_id)->written_marks) : '—' }}
                                        @endif
                                    </td>
                                @endif

                                @if ($hasMcq)
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($isEditable)
                                            <input type="number" step="0.5" min="0" max="{{ $examSubject->mcq_full_marks }}"
                                                   name="rows[{{ $enrollment->id }}][mcq_marks]"
                                                   x-model="rows[{{ $enrollment->id }}].mcq_marks"
                                                   @input="onMarkInput({{ $enrollment->id }})"
                                                   :disabled="rows[{{ $enrollment->id }}].entry_state === 'absent'"
                                                   class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/50">
                                        @else
                                            {{ $marksByStudent->get($enrollment->student_id)?->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($marksByStudent->get($enrollment->student_id)->mcq_marks) : '—' }}
                                        @endif
                                    </td>
                                @endif

                                @if ($hasPractical)
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($isEditable)
                                            <input type="number" step="0.5" min="0" max="{{ $examSubject->practical_full_marks }}"
                                                   name="rows[{{ $enrollment->id }}][practical_marks]"
                                                   x-model="rows[{{ $enrollment->id }}].practical_marks"
                                                   @input="onMarkInput({{ $enrollment->id }})"
                                                   :disabled="rows[{{ $enrollment->id }}].entry_state === 'absent'"
                                                   class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/50">
                                        @else
                                            {{ $marksByStudent->get($enrollment->student_id)?->practical_marks !== null ? \App\Models\ExamSubject::formatMark($marksByStudent->get($enrollment->student_id)->practical_marks) : '—' }}
                                        @endif
                                    </td>
                                @endif

                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                    @if ($isEditable)
                                        <span x-text="rowTotal({{ $enrollment->id }})"></span>
                                    @else
                                        {{ $marksByStudent->get($enrollment->student_id)?->total_marks !== null ? \App\Models\ExamSubject::formatMark($marksByStudent->get($enrollment->student_id)->total_marks) : '—' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No eligible students found for this subject in this classroom.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($isEditable && $enrollments->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('You can save partial progress as Draft. All students must be Scored or Absent before submitting for verification.') }}
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="rounded-lg border border-indigo-600 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 dark:bg-slate-800 dark:text-indigo-300 dark:hover:bg-slate-700">
                            {{ __('Save Draft') }}
                        </button>
                        <button type="submit"
                                formaction="{{ route('marks.submit', [$exam, $classroom, $examSubject]) }}"
                                onclick="return confirm('{{ __('Submit this mark sheet for verification? You will not be able to edit it while under review.') }}')"
                                class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Save & Submit for Verification') }}
                        </button>
                    </div>
                </div>
            @endif
        </form>
    </div>
</x-app-layout>
