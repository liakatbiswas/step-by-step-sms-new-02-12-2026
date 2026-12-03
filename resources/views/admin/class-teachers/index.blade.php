<x-app-layout :title="__('Class Teachers')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Class Teachers') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Assign one Class Teacher per classroom (class, shift, and section) for each academic year.') }}
                </p>
            </div>
            <a href="{{ route('admin.teaching-assignments.index', ['academic_year_id' => $selectedYearId]) }}"
               class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                {{ __('Teaching Assignments') }}
            </a>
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

        <form method="GET" action="{{ route('admin.class-teachers.index') }}"
              class="flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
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

        @if ($teachers->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                {{ __('No active users with the Teacher role were found. Create or activate a Teacher user first.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.class-teachers.sync') }}"
              class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            @csrf
            <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Classroom') }}</th>
                            <th class="px-4 py-3">{{ __('Active Students') }}</th>
                            <th class="px-4 py-3">{{ __('Class Teacher') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($classrooms as $classroom)
                            @php
                                $selectedTeacher = old("assignments.{$classroom->id}", $classroom->class_teacher_id);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">
                                    {{ $classroom->displayLabel() }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                    {{ $classroom->active_students_count }} / {{ $classroom->capacity }}
                                </td>
                                <td class="px-4 py-3">
                                    <select name="assignments[{{ $classroom->id }}]"
                                            class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        <option value="">— {{ __('Not Assigned') }} —</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}" @selected((string) $selectedTeacher === (string) $teacher->id)>
                                                {{ $teacher->name }} ({{ $teacher->email ?? $teacher->phone }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No classrooms found for this academic year.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($classrooms->isNotEmpty())
                <div class="flex justify-end border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Save Class Teachers') }}
                    </button>
                </div>
            @endif
        </form>
    </div>
</x-app-layout>
