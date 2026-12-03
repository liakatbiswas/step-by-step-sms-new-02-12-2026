<x-app-layout :title="__('My Teaching Assignments')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('My Teaching Assignments') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Your assigned Class Teacher classrooms and subject teaching responsibilities.') }}
                </p>
            </div>
            <a href="{{ route('teacher.students.index', ['academic_year_id' => $selectedYearId]) }}"
               class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                {{ __('View My Students') }}
            </a>
        </div>

        <form method="GET" action="{{ route('teacher.assignments.index') }}"
              class="flex items-end gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="w-full sm:w-64">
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
        </form>

        {{-- Class Teacher Section --}}
        <div class="space-y-3">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Class Teacher Responsibilities') }}</h2>
            @if ($classTeacherClassrooms->isEmpty())
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('You are not assigned as Class Teacher for any classroom in this academic year.') }}
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($classTeacherClassrooms as $classroom)
                        <div class="rounded-xl border border-indigo-200 bg-white p-5 dark:border-indigo-900/60 dark:bg-slate-900">
                            <div class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">
                                {{ __('Class Teacher') }}
                            </div>
                            <div class="mt-1 text-lg font-bold text-slate-900 dark:text-white">
                                {{ $classroom->displayLabel() }}
                            </div>
                            <div class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                {{ __('Active Students') }}: <span class="font-semibold">{{ $classroom->active_students_count }}</span>
                            </div>
                            <div class="mt-4">
                                <a href="{{ route('teacher.students.index', ['academic_year_id' => $selectedYearId, 'classroom_id' => $classroom->id]) }}"
                                   class="text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                    {{ __('View Classroom Students') }} →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Subject Teaching Assignments --}}
        <div class="space-y-3">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Subject Teaching Assignments') }}</h2>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('Classroom') }}</th>
                                <th class="px-4 py-3">{{ __('Subject') }}</th>
                                <th class="px-4 py-3">{{ __('Group Scope') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Students') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($teachingAssignments as $assignment)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $assignment->classroom->displayLabel() }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-mono text-xs text-slate-500">{{ $assignment->academicSubject->subject->subject_code }}</span>
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $assignment->academicSubject->subject->displayName() }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                        {{ $assignment->academicSubject->groupLabel() }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('teacher.students.index', ['academic_year_id' => $selectedYearId, 'classroom_id' => $assignment->classroom_id]) }}"
                                           class="text-indigo-600 hover:underline dark:text-indigo-400">
                                            {{ __('View Students') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                        {{ __('No active subject teaching assignments in this academic year.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
