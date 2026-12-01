<x-app-layout :title="__('Exams')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Exams') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Create exams for one or all classes, set up subjects with 1 click, and control mark entry.') }}
                </p>
            </div>
            <a href="{{ route('admin.exams.create', array_filter(['academic_year_id' => $selectedYearId, 'school_class_id' => $selectedClassId])) }}"
               class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                + {{ __('Create Exam') }}
            </a>
        </div>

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

        <form method="GET" action="{{ route('admin.exams.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Year') }}</label>
                <select name="academic_year_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>
                            {{ $year->academic_year_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Class') }}</label>
                <select name="school_class_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Classes') }}</option>
                    @foreach ($schoolClasses as $class)
                        <option value="{{ $class->id }}" @selected($selectedClassId == $class->id)>
                            {{ $class->school_class_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Exam Type') }}</label>
                <select name="exam_type"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Types') }}</option>
                    @foreach ($examTypes as $type)
                        <option value="{{ $type->value }}" @selected($selectedType === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('admin.exams.index') }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Exam') }}</th>
                            <th class="px-4 py-3">{{ __('Class & Year') }}</th>
                            <th class="px-4 py-3">{{ __('Type') }}</th>
                            <th class="px-4 py-3">{{ __('Subjects') }}</th>
                            <th class="px-4 py-3">{{ __('Mark Entry') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($exams as $exam)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $exam->displayName() }}</span>
                                        @if (! $exam->is_active)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                {{ __('Inactive') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($exam->start_date)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $exam->start_date->format('d M Y') }}
                                            @if ($exam->end_date)
                                                – {{ $exam->end_date->format('d M Y') }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $exam->schoolClass->school_class_name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $exam->academicYear->academic_year_name }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                    {{ $exam->exam_type->label() }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('admin.exams.subjects.edit', $exam) }}"
                                       class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold {{ $exam->exam_subjects_count > 0 ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/40 dark:text-indigo-300' : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                        @if ($exam->exam_subjects_count > 0)
                                            {{ $exam->exam_subjects_count }} {{ __('Subjects') }} · {{ __('Configure') }}
                                        @else
                                            {{ __('Setup Subjects') }} →
                                        @endif
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <form method="POST" action="{{ route('admin.exams.toggle-mark-entry', $exam) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $exam->is_mark_entry_open ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                            {{ $exam->is_mark_entry_open ? __('Open') : __('Closed') }}
                                        </button>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('admin.exams.edit', $exam) }}"
                                           class="text-indigo-600 hover:underline dark:text-indigo-400">
                                            {{ __('Edit') }}
                                        </a>
                                        <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}"
                                              onsubmit="return confirm('{{ __('Delete this exam and its subject setup?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline dark:text-rose-400">
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No exams found for the selected filter.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($exams->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $exams->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
