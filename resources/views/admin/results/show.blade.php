<x-app-layout :title="$resultPublication->resultScheme->displayName()">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $resultPublication->resultScheme->displayName() }}
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $resultPublication->schoolClass->school_class_name }} · {{ $resultPublication->academicYear->academic_year_name }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-md px-3 py-1 text-xs font-semibold {{ $resultPublication->status->badgeClasses() }}">
                    {{ $resultPublication->status->label() }}
                </span>

                @if (! $resultPublication->isPublished() && auth()->user()->can('results.calculate'))
                    <form method="POST" action="{{ route('admin.result-schemes.calculate', $resultPublication->resultScheme) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            {{ __('Recalculate') }}
                        </button>
                    </form>
                @endif

                @can('results.approve')
                    @if ($resultPublication->status === \App\Enums\ResultPublicationStatus::Calculated)
                        <form method="POST" action="{{ route('admin.results.approve', $resultPublication) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-sky-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-sky-700">
                                {{ __('Approve Results') }}
                            </button>
                        </form>
                    @endif
                @endcan

                @can('results.publish')
                    @if ($resultPublication->status === \App\Enums\ResultPublicationStatus::Approved)
                        <form method="POST" action="{{ route('admin.results.publish', $resultPublication) }}"
                              onsubmit="return confirm('{{ __('Publish these results? Students and guardians will be able to view them immediately.') }}')">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                {{ __('Publish Results') }}
                            </button>
                        </form>
                    @endif
                @endcan

                {{-- Header action button --}}
                <a
                    href="{{ route('admin.results.correction-logs', ['publication_id' => $resultPublication->id]) }}"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    {{ __('Correction History') }}
                </a>
            </div>
        </div>

        @if ($resultPublication->correctionLogs()->exists() && $resultPublication->status !== \App\Enums\ResultPublicationStatus::Published)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                {{ __('Marks were corrected after publication. Please review the recalculated merit list, then Re-Approve and Re-Publish.') }}
            </div>
        @endif

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs text-slate-500">{{ __('Total Students') }}</div>
                <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $totalCount }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-white p-4 dark:border-emerald-900/60 dark:bg-slate-900">
                <div class="text-xs text-emerald-600">{{ __('Passed') }}</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ $passedCount }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-white p-4 dark:border-rose-900/60 dark:bg-slate-900">
                <div class="text-xs text-rose-600">{{ __('Failed') }}</div>
                <div class="mt-1 text-2xl font-bold text-rose-700 dark:text-rose-300">{{ $failedCount }}</div>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-white p-4 dark:border-indigo-900/60 dark:bg-slate-900">
                <div class="text-xs text-indigo-600">{{ __('Pass Rate') }}</div>
                <div class="mt-1 text-2xl font-bold text-indigo-700 dark:text-indigo-300">{{ $passRate }}%</div>
            </div>
        </div>

        {{-- Merit Scope Filters --}}
        <form method="GET" action="{{ route('admin.results.show', $resultPublication) }}"
              class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-6 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Shift') }}</label>
                <select name="shift_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Shifts') }}</option>
                    @foreach ($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected($selectedShiftId == $shift->id)>{{ $shift->shift_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Section') }}</label>
                <select name="classroom_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Sections') }}</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($selectedClassroomId == $classroom->id)>
                            {{ $classroom->shift->shift_name }} - {{ $classroom->section->section_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if ($resultPublication->schoolClass->has_group)
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Group') }}</label>
                    <select name="academic_group" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->value }}" @selected($selectedGroup === $group->value)>{{ $group->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Result') }}</label>
                <select name="outcome" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All') }}</option>
                    <option value="passed" @selected($selectedOutcome === 'passed')>{{ __('Passed') }}</option>
                    <option value="failed" @selected($selectedOutcome === 'failed')>{{ __('Failed') }}</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Search') }}</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('ID, name, roll...') }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-indigo-600">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('admin.results.show', $resultPublication) }}" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        {{-- Merit List Table --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Merit') }}</th>
                            <th class="px-4 py-3">{{ __('Student') }}</th>
                            <th class="px-4 py-3">{{ __('Shift / Section / Roll') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Total Marks') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('GPA') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Grade') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Outcome') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Detail') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($studentResults as $sr)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-bold text-indigo-700 dark:text-indigo-400">
                                    {{ $sr->merit_position ? '#' . $sr->merit_position : '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $sr->student->student_name_en }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $sr->student->student_id }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $sr->shift->shift_name }} - {{ $sr->classroom->section->section_name }} · {{ __('Roll') }} {{ $sr->class_roll_snapshot }}
                                    @if ($sr->academic_group)
                                        <div class="text-slate-500">{{ $sr->academic_group->label() }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-semibold text-slate-900 dark:text-white">
                                    {{ \App\Models\ExamSubject::formatMark($sr->total_marks) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-bold text-slate-900 dark:text-white">
                                    {{ number_format((float) $sr->gpa, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-semibold">{{ $sr->letter_grade }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-semibold {{ $sr->is_passed ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' }}">
                                        {{ $sr->is_passed ? __('Passed') : __('Failed') . " ({$sr->failed_compulsory_count})" }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('admin.results.student', [$resultPublication, $sr]) }}"
                                       class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                        {{ __('Marksheet') }} →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-slate-500">{{ __('No student results found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($studentResults->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $studentResults->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
