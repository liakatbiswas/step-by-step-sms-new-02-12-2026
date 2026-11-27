<x-guest-layout>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <div
            class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div>
                    <h1 class="text-lg font-bold text-slate-900 dark:text-white sm:text-xl">
                        {{ __('Nasirabad Girls\' High School') }}
                    </h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Admission Selected Applicants List') }}
                        @if ($selectedYear)
                            — {{ $selectedYear->academic_year_name }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('locale.update') }}"
                    class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    @csrf
                    <button type="submit" name="locale" value="en"
                        class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">EN</button>
                    <button type="submit" name="locale" value="bn"
                        class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold {{ app()->getLocale() === 'bn' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">বাংলা</button>
                </form>

                @if ($applications->total() > 0)
                    <a href="{{ route('admission.selected-list.pdf', request()->query()) }}"
                        class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700">
                        {{ __('Download PDF') }}
                    </a>
                @endif

                <a href="{{ route('register') }}"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    {{ __('Admission Form') }}
                </a>
            </div>
        </div>

        @if ($academicYears->isEmpty())
            <div
                class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-xs dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                {{ __('No selected applicants list has been published yet.') }}
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                    <form method="GET" action="{{ route('admission.selected-list') }}"
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <input type="search" name="search" value="{{ $filters['search'] }}"
                            placeholder="{{ __('Application Number or Name...') }}"
                            class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />

                        <select name="academic_year_id"
                            class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" @selected($filters['academic_year_id'] === $year->id)>
                                    {{ $year->academic_year_name }}</option>
                            @endforeach
                        </select>

                        <select name="school_class_id"
                            class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">{{ __('All Classes') }}</option>
                            @foreach ($schoolClasses as $schoolClass)
                                <option value="{{ $schoolClass->id }}" @selected($filters['school_class_id'] === $schoolClass->id)>
                                    {{ $schoolClass->school_class_name }}</option>
                            @endforeach
                        </select>

                        <select name="shift_id"
                            class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">{{ __('All Shifts') }}</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" @selected($filters['shift_id'] === $shift->id)>
                                    {{ $shift->shift_name }}</option>
                            @endforeach
                        </select>

                        <div class="flex items-center gap-2">
                            <button type="submit"
                                class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700">
                                {{ __('Search') }}
                            </button>
                            <a href="{{ route('admission.selected-list') }}"
                                class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                {{ __('Reset') }}
                            </a>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                        <thead
                            class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">{{ __('Application Number') }}</th>
                                <th class="px-4 py-3">{{ __('Student Name') }}</th>
                                <th class="px-4 py-3">{{ __('School Class') }}</th>
                                <th class="px-4 py-3">{{ __('Selected Shift') }}</th>
                                <th class="px-4 py-3">{{ __('Selected Group') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($applications as $index => $application)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                        {{ $applications->firstItem() + $index }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                                        {{ $application->application_number }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-white">
                                            {{ $application->student_name_en }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $application->student_name_bn }}</div>
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-4 py-3 font-medium text-slate-800 dark:text-slate-200">
                                        {{ $application->schoolClass?->school_class_name }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-4 py-3 font-medium text-emerald-700 dark:text-emerald-400">
                                        {{ $application->selectedShift?->shift_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700 dark:text-slate-300">
                                        {{ $application->selected_group?->label() ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                        {{ __('No matching selected applicants found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($applications->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        {{ $applications->links() }}
                    </div>
                @endif
            </div>

            <p class="mt-4 text-center text-xs text-slate-500 dark:text-slate-400">
                {{ __('Selected applicants must appear at the school office with required documents to complete final admission.') }}
            </p>
        @endif
    </div>
</x-guest-layout>
