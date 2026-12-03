<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $pageSubtitle }}</p>
        </div>

        @if ($wards->count() > 1)
            <form method="GET" action="{{ $filterRoute }}"
                  class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Filter by Student') }}</label>
                <select name="student_id" onchange="this.form.submit()"
                        class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Linked Students') }}</option>
                    @foreach ($wards as $ward)
                        <option value="{{ $ward->id }}" @selected($selectedStudentId == $ward->id)>
                            {{ $ward->student_name_en }} ({{ $ward->student_id }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Result & Year') }}</th>
                            <th class="px-4 py-3">{{ __('Student') }}</th>
                            <th class="px-4 py-3">{{ __('Class & Roll') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('GPA / Grade') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Merit') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($results as $sr)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $sr->publication->resultScheme->displayName() }}</div>
                                    <div class="text-xs text-slate-500">{{ $sr->academicYear->academic_year_name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $sr->student->student_name_en }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $sr->student->student_id }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $sr->schoolClass->school_class_name }} ({{ $sr->shift->shift_name }} - {{ $sr->classroom->section->section_name }})
                                    · {{ __('Roll') }} {{ $sr->class_roll_snapshot }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="font-bold text-slate-900 dark:text-white">{{ number_format((float) $sr->gpa, 2) }}</span>
                                    <span class="ml-1 rounded px-1.5 py-0.5 text-xs font-semibold {{ $sr->is_passed ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $sr->letter_grade }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-semibold text-indigo-700 dark:text-indigo-400">
                                    {{ $sr->merit_position ? '#' . $sr->merit_position : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route($detailRouteName, $sr) }}"
                                       class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                        {{ __('View Result') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    {{ __('No published results available yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($results instanceof \Illuminate\Pagination\LengthAwarePaginator && $results->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $results->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
