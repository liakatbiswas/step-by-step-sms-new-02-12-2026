<x-app-layout>
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('Correct Published Marks') }}</h1>
                <p class="text-sm text-slate-600 mt-1">
                    {{ $scheme->scheme_name }} &middot; {{ $scheme->academicYear->academic_year_name }} &middot; {{ $scheme->schoolClass->school_class_name }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.results.correction-logs', ['publication_id' => $publication->id]) }}"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    {{ __('Correction History') }}
                </a>
                <a
                    href="{{ route('admin.results.student', [$publication, $studentResult]) }}"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    &larr; {{ __('Back to Student Result') }}
                </a>
            </div>
        </div>

        {{-- Important Re-Publication Warning --}}
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">{{ __('Post-Publication Correction Policy') }}</p>
            <p class="mt-1">
                {{ __('Every correction requires a clear reason and is permanently logged. Applying a correction will immediately recalculate the entire class result and merit list, and return publication status to Calculated — requiring explicit re-approval and re-publication.') }}
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Student Summary --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <div class="text-xs text-slate-500">{{ __('Student') }}</div>
                    <div class="font-semibold text-slate-900">{{ $studentResult->student->student_name_en }}</div>
                    <div class="text-xs font-mono text-slate-500">{{ $studentResult->student->student_id }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('Classroom & Roll') }}</div>
                    <div class="font-medium text-slate-800">{{ $studentResult->classroom->displayLabel() }}</div>
                    <div class="text-xs text-slate-500">{{ __('Roll') }}: {{ $studentResult->enrollment?->class_roll ?? '—' }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('Current GPA & Grade') }}</div>
                    <div class="font-semibold text-slate-900">
                        {{ number_format((float) $studentResult->gpa, 2) }} ({{ $studentResult->letter_grade }})
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ __('Total') }}: {{ \App\Models\ExamSubject::formatMark($studentResult->total_marks) }}
                    </div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('Publication Status') }}</div>
                    <div class="mt-0.5 font-semibold text-indigo-700">
                        {{ $publication->status->label() }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Raw Marks List with Per-Mark Correction Form --}}
        <div class="space-y-4">
            @forelse ($marks as $mark)
                @php
                    $examSubject = $mark->examSubject;
                    $subject = $examSubject->academicSubject->subject;
                    $isCurrentErrorMark = (int) old('target_mark_id') === (int) $mark->id;
                @endphp
                <div
                    x-data="{
                        open: {{ $isCurrentErrorMark ? 'true' : 'false' }},
                        state: '{{ $isCurrentErrorMark ? old('entry_state', $mark->entry_state->value) : $mark->entry_state->value }}'
                    }"
                    class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden"
                >
                    <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                        <div>
                            <div class="text-xs font-medium text-indigo-600">{{ $mark->exam->exam_name }}</div>
                            <div class="font-semibold text-slate-900">
                                {{ $subject->subject_name }}
                                @if ($subject->subject_name_bn)
                                    <span class="text-slate-500 font-normal">({{ $subject->subject_name_bn }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-600 mt-1 flex flex-wrap gap-3">
                                <span>{{ __('Status') }}: <strong>{{ $mark->entry_state->label() }}</strong></span>
                                @if ($examSubject->hasWritten())
                                    <span>{{ __('Written') }}: <strong>{{ $mark->written_marks !== null ? \App\Models\ExamSubject::formatMark($mark->written_marks) : '—' }}</strong> / {{ \App\Models\ExamSubject::formatMark($examSubject->written_full_marks) }}</span>
                                @endif
                                @if ($examSubject->hasMcq())
                                    <span>{{ __('MCQ') }}: <strong>{{ $mark->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($mark->mcq_marks) : '—' }}</strong> / {{ \App\Models\ExamSubject::formatMark($examSubject->mcq_full_marks) }}</span>
                                @endif
                                @if ($examSubject->hasPractical())
                                    <span>{{ __('Practical') }}: <strong>{{ $mark->practical_marks !== null ? \App\Models\ExamSubject::formatMark($mark->practical_marks) : '—' }}</strong> / {{ \App\Models\ExamSubject::formatMark($examSubject->practical_full_marks) }}</span>
                                @endif
                                <span>{{ __('Total') }}: <strong>{{ $mark->total_marks !== null ? \App\Models\ExamSubject::formatMark($mark->total_marks) : '—' }}</strong> / {{ \App\Models\ExamSubject::formatMark($examSubject->total_full_marks) }}</span>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="open = !open"
                            class="inline-flex items-center rounded-lg border border-indigo-300 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100 cursor-pointer"
                        >
                            <span x-text="open ? '{{ __('Cancel') }}' : '{{ __('Correct This Mark') }}'"></span>
                        </button>
                    </div>

                    <div x-show="open" x-cloak class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                        <form method="POST" action="{{ route('admin.results.correct.store', [$publication, $mark]) }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="target_mark_id" value="{{ $mark->id }}">

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('New Status') }} *</label>
                                    <select
                                        name="entry_state"
                                        x-model="state"
                                        class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="scored">{{ __('Scored') }}</option>
                                        <option value="absent">{{ __('Absent') }}</option>
                                    </select>
                                </div>

                                @if ($examSubject->hasWritten())
                                    <div x-show="state === 'scored'">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">
                                            {{ __('Written') }} (0–{{ \App\Models\ExamSubject::formatMark($examSubject->written_full_marks) }})
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $examSubject->written_full_marks }}"
                                            name="written_marks"
                                            value="{{ $isCurrentErrorMark ? old('written_marks', $mark->written_marks) : $mark->written_marks }}"
                                            class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </div>
                                @endif

                                @if ($examSubject->hasMcq())
                                    <div x-show="state === 'scored'">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">
                                            {{ __('MCQ') }} (0–{{ \App\Models\ExamSubject::formatMark($examSubject->mcq_full_marks) }})
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $examSubject->mcq_full_marks }}"
                                            name="mcq_marks"
                                            value="{{ $isCurrentErrorMark ? old('mcq_marks', $mark->mcq_marks) : $mark->mcq_marks }}"
                                            class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </div>
                                @endif

                                @if ($examSubject->hasPractical())
                                    <div x-show="state === 'scored'">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">
                                            {{ __('Practical') }} (0–{{ \App\Models\ExamSubject::formatMark($examSubject->practical_full_marks) }})
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $examSubject->practical_full_marks }}"
                                            name="practical_marks"
                                            value="{{ $isCurrentErrorMark ? old('practical_marks', $mark->practical_marks) : $mark->practical_marks }}"
                                            class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Reason for Correction') }} *</label>
                                <textarea
                                    name="reason"
                                    rows="2"
                                    required
                                    minlength="5"
                                    placeholder="{{ __('Explain why this published mark is being corrected (e.g. re-scrutiny tally error)...') }}"
                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >{{ $isCurrentErrorMark ? old('reason') : '' }}</textarea>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="stay_on_student" value="1" class="rounded border-slate-300 text-indigo-600">
                                    {{ __('Stay on this student after saving (to correct another subject)') }}
                                </label>
                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 cursor-pointer"
                                >
                                    {{ __('Apply Correction & Recalculate') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    {{ __('No mark records found for this student in the selected result scheme.') }}
                </div>
            @endforelse
        </div>

        {{-- Previous Corrections for This Student --}}
        @if ($studentLogs->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                    <h2 class="text-sm font-semibold text-slate-800">{{ __('Correction Log for This Student') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">{{ __('Date & Time') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Exam & Subject') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Old -> New') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Reason') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Corrected By') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($studentLogs as $log)
                                <tr>
                                    <td class="px-4 py-2.5 whitespace-nowrap text-xs text-slate-600">
                                        {{ $log->corrected_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-medium text-slate-900">{{ $log->examSubject->academicSubject->subject->subject_name }}</div>
                                        <div class="text-xs text-slate-500">{{ $log->exam->exam_name }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <span class="text-slate-600">
                                            {{ $log->old_entry_state->label() }} ({{ $log->old_total_marks !== null ? \App\Models\ExamSubject::formatMark($log->old_total_marks) : '—' }})
                                        </span>
                                        <span class="mx-1 text-slate-400">&rarr;</span>
                                        <span class="font-semibold text-indigo-700">
                                            {{ $log->new_entry_state->label() }} ({{ $log->new_total_marks !== null ? \App\Models\ExamSubject::formatMark($log->new_total_marks) : '—' }})
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-slate-700 max-w-xs">{{ $log->reason }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-700">{{ $log->corrector?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
