<x-app-layout :title="__('Review Mark Sheet')">
    @php
        $examSubject = $markSheet->examSubject;
        $hasWritten = $examSubject->hasWritten();
        $hasMcq = $examSubject->hasMcq();
        $hasPractical = $examSubject->hasPractical();
        $canVerify = $markSheet->status === \App\Enums\MarkWorkflowStatus::Submitted && auth()->user()->can('marks.verify');
        $canApprove = $markSheet->status === \App\Enums\MarkWorkflowStatus::Verified && auth()->user()->can('marks.approve');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $examSubject->academicSubject->subject->displayName() }} — {{ $markSheet->classroom->displayLabel() }}
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $markSheet->exam->displayName() }} · {{ $markSheet->exam->academicYear->academic_year_name }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-md px-3 py-1 text-xs font-semibold {{ $markSheet->status->badgeClasses() }}">
                    {{ $markSheet->status->label() }}
                </span>
                <a href="{{ route('marks.review.index', ['academic_year_id' => $markSheet->exam->academic_year_id, 'exam_id' => $markSheet->exam_id]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    ← {{ __('Back to Queue') }}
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

        {{-- Workflow Timeline --}}
        <div class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 text-xs sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ __('1. Submitted') }}</div>
                <div class="mt-1 text-slate-500">
                    {{ $markSheet->submittedBy?->name ?? '—' }}
                    @if ($markSheet->submitted_at)
                        · {{ $markSheet->submitted_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                    @endif
                </div>
            </div>
            <div>
                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ __('2. Verified') }}</div>
                <div class="mt-1 text-slate-500">
                    {{ $markSheet->verifiedBy?->name ?? '—' }}
                    @if ($markSheet->verified_at)
                        · {{ $markSheet->verified_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                    @endif
                </div>
            </div>
            <div>
                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ __('3. Approved') }}</div>
                <div class="mt-1 text-slate-500">
                    {{ $markSheet->approvedBy?->name ?? '—' }}
                    @if ($markSheet->approved_at)
                        · {{ $markSheet->approved_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                    @endif
                </div>
            </div>
        </div>

        {{-- Read-only Marks Table --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Roll') }}</th>
                            <th class="px-4 py-3">{{ __('Student') }}</th>
                            <th class="px-4 py-3">{{ __('State') }}</th>
                            @if ($hasWritten)<th class="px-4 py-3">{{ __('Written') }} ({{ \App\Models\ExamSubject::formatMark($examSubject->written_full_marks) }})</th>@endif
                            @if ($hasMcq)<th class="px-4 py-3">{{ __('MCQ') }} ({{ \App\Models\ExamSubject::formatMark($examSubject->mcq_full_marks) }})</th>@endif
                            @if ($hasPractical)<th class="px-4 py-3">{{ __('Practical') }} ({{ \App\Models\ExamSubject::formatMark($examSubject->practical_full_marks) }})</th>@endif
                            <th class="px-4 py-3">{{ __('Total') }} ({{ \App\Models\ExamSubject::formatMark($examSubject->total_full_marks) }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($enrollments as $enrollment)
                            @php
                                $mark = $marksByStudent->get($enrollment->student_id);
                                $st = $mark?->entry_state ?? \App\Enums\MarkEntryState::NotEntered;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $enrollment->class_roll }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $enrollment->student->student_name_en }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $enrollment->student->student_id }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-semibold {{ $st->badgeClasses() }}">{{ $st->label() }}</span>
                                </td>
                                @if ($hasWritten)
                                    <td class="whitespace-nowrap px-4 py-3">{{ $mark?->written_marks !== null ? \App\Models\ExamSubject::formatMark($mark->written_marks) : '—' }}</td>
                                @endif
                                @if ($hasMcq)
                                    <td class="whitespace-nowrap px-4 py-3">{{ $mark?->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($mark->mcq_marks) : '—' }}</td>
                                @endif
                                @if ($hasPractical)
                                    <td class="whitespace-nowrap px-4 py-3">{{ $mark?->practical_marks !== null ? \App\Models\ExamSubject::formatMark($mark->practical_marks) : '—' }}</td>
                                @endif
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                    {{ $mark?->total_marks !== null ? \App\Models\ExamSubject::formatMark($mark->total_marks) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Review Action Panel --}}
        @if ($canVerify || $canApprove)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <form method="POST"
                      action="{{ $canVerify ? route('marks.review.verify', $markSheet) : route('marks.review.approve', $markSheet) }}"
                      class="space-y-3 rounded-xl border border-emerald-200 bg-white p-5 dark:border-emerald-900/60 dark:bg-slate-900">
                    @csrf
                    <h2 class="text-base font-semibold text-emerald-800 dark:text-emerald-300">
                        {{ $canVerify ? __('Verify Mark Sheet') : __('Approve Mark Sheet') }}
                    </h2>
                    <textarea name="review_note" rows="2" maxlength="500"
                              placeholder="{{ __('Optional verification/approval note...') }}"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white"></textarea>
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        {{ $canVerify ? __('Confirm Verification') : __('Final Approve & Lock') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('marks.review.return', $markSheet) }}"
                      class="space-y-3 rounded-xl border border-rose-200 bg-white p-5 dark:border-rose-900/60 dark:bg-slate-900">
                    @csrf
                    <h2 class="text-base font-semibold text-rose-800 dark:text-rose-300">
                        {{ __('Return to Draft for Correction') }}
                    </h2>
                    <textarea name="review_note" rows="2" required minlength="5" maxlength="500"
                              placeholder="{{ __('Mandatory reason explaining what the teacher needs to fix...') }}"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white"></textarea>
                    <button type="submit"
                            class="rounded-lg bg-rose-600 px-5 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                        {{ __('Return to Draft') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
