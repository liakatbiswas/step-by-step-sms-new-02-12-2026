<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('Published Result Correction History') }}</h1>
                <p class="text-sm text-slate-600 mt-1">
                    {{ __('Permanent audit log of all post-publication mark corrections.') }}
                </p>
            </div>
            <a
                href="{{ route('admin.result-schemes.index') }}"
                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                &larr; {{ __('Back to Result Schemes') }}
            </a>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.results.correction-logs') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Result Scheme') }}</label>
                    <select name="publication_id" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">{{ __('All Corrected Results') }}</option>
                        @foreach ($publications as $pub)
                            <option value="{{ $pub->id }}" @selected($selectedPublicationId === $pub->id)>
                                {{ $pub->resultScheme->academicYear->academic_year_name }} — {{ $pub->resultScheme->schoolClass->school_class_name }} — {{ $pub->resultScheme->scheme_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Search Student') }}</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Student ID or Name...') }}"
                        class="w-full rounded-lg border-slate-300 text-sm"
                    >
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('admin.results.correction-logs') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- Logs Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('Date & Time') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Result Scheme') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Student') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Exam & Subject') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Old Marks') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('New Marks') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Reason') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Corrected By') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $log->corrected_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <a href="{{ route('admin.results.show', $log->publication->resultScheme) }}" class="font-medium text-indigo-600 hover:underline">
                                        {{ $log->publication->resultScheme->scheme_name }}
                                    </a>
                                    <div class="text-slate-500">
                                        {{ $log->publication->resultScheme->schoolClass->school_class_name }} · {{ $log->publication->resultScheme->academicYear->academic_year_name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $log->student->student_name_en }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $log->student->student_id }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-medium text-slate-800">{{ $log->examSubject->academicSubject->subject->subject_name }}</div>
                                    <div class="text-slate-500">{{ $log->exam->exam_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div class="font-medium">{{ $log->old_entry_state->label() }}</div>
                                    <div>
                                        W: {{ $log->old_written_marks !== null ? \App\Models\ExamSubject::formatMark($log->old_written_marks) : '—' }},
                                        M: {{ $log->old_mcq_marks !== null ? \App\Models\ExamSubject::formatMark($log->old_mcq_marks) : '—' }},
                                        P: {{ $log->old_practical_marks !== null ? \App\Models\ExamSubject::formatMark($log->old_practical_marks) : '—' }}
                                    </div>
                                    <div class="font-semibold">{{ __('Total') }}: {{ $log->old_total_marks !== null ? \App\Models\ExamSubject::formatMark($log->old_total_marks) : '—' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-indigo-800">
                                    <div class="font-semibold">{{ $log->new_entry_state->label() }}</div>
                                    <div>
                                        W: {{ $log->new_written_marks !== null ? \App\Models\ExamSubject::formatMark($log->new_written_marks) : '—' }},
                                        M: {{ $log->new_mcq_marks !== null ? \App\Models\ExamSubject::formatMark($log->new_mcq_marks) : '—' }},
                                        P: {{ $log->new_practical_marks !== null ? \App\Models\ExamSubject::formatMark($log->new_practical_marks) : '—' }}
                                    </div>
                                    <div class="font-bold">{{ __('Total') }}: {{ $log->new_total_marks !== null ? \App\Models\ExamSubject::formatMark($log->new_total_marks) : '—' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 max-w-xs">
                                    {{ $log->reason }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                                    {{ $log->corrector?->name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">
                                    {{ __('No published mark corrections have been recorded yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
