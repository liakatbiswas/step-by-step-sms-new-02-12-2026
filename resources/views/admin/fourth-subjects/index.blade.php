<x-app-layout :title="__('Fourth Subject Assignment')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Fourth Subject Assignment') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Assign optional 4th subjects for Class 9–10 students based on their academic group.') }}
                </p>
            </div>
            @can('subjects.manage')
                <a href="{{ route('admin.academic-subjects.index', ['academic_year_id' => $selectedYearId]) }}"
                   class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    {{ __('Manage Academic Subjects') }}
                </a>
            @endcan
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

        <form method="GET" action="{{ route('admin.fourth-subjects.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
            <div>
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

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Classroom (Classes 9–10)') }}</label>
                <select name="classroom_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @forelse ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($selectedClassroomId == $classroom->id)>
                            {{ $classroom->displayLabel() }}
                        </option>
                    @empty
                        <option value="">{{ __('No Class 9–10 classrooms found') }}</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Group') }}</label>
                <select name="academic_group"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Groups') }}</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->value }}" @selected($selectedGroup === $group->value)>
                            {{ $group->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 sm:w-auto dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Load Students') }}
                </button>
            </div>
        </form>

        @if ($selectedClassroom)
            @if ($eligibleSubjects->isEmpty())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ __('No fourth-subject-eligible academic subjects are configured for this class and academic year yet.') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.fourth-subjects.sync') }}"
                  class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                <input type="hidden" name="academic_group" value="{{ $selectedGroup }}">

                <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $selectedClassroom->displayLabel() }}
                        <span class="ml-2 text-xs font-normal text-slate-500 dark:text-slate-400">
                            ({{ $enrollments->count() }} {{ __('students') }})
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" name="note" value="{{ old('note') }}"
                               placeholder="{{ __('Optional note (e.g. session start selection)') }}"
                               class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @if ($enrollments->isNotEmpty() && $eligibleSubjects->isNotEmpty())
                            <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                {{ __('Save Changes') }}
                            </button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('Roll') }}</th>
                                <th class="px-4 py-3">{{ __('Student') }}</th>
                                <th class="px-4 py-3">{{ __('Group') }}</th>
                                <th class="px-4 py-3">{{ __('Fourth Subject') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($enrollments as $enrollment)
                                @php
                                    $studentOptions = $eligibleSubjects->filter(
                                        fn ($as) => $as->matchesGroup($enrollment->academic_group)
                                    );
                                    $assignedSubject = $enrollment->fourthSubject?->academicSubject;
                                    $isGroupMismatch = $assignedSubject && ! $assignedSubject->matchesGroup($enrollment->academic_group);
                                    $currentSelection = old("selections.{$enrollment->id}", $enrollment->fourthSubject?->academic_subject_id);
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                        {{ $enrollment->class_roll }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-900 dark:text-white">
                                            {{ $enrollment->student->student_name_en }}
                                        </div>
                                        <div class="font-mono text-xs text-slate-500 dark:text-slate-400">
                                            {{ $enrollment->student->student_id }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                        {{ $enrollment->academic_group?->label() ?? __('Not Assigned') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($enrollment->academic_group === null)
                                            <span class="text-xs text-amber-600 dark:text-amber-400">
                                                {{ __('Assign academic group first.') }}
                                            </span>
                                        @else
                                            <select name="selections[{{ $enrollment->id }}]"
                                                    class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                <option value="">— {{ __('Not Assigned') }} —</option>
                                                @foreach ($studentOptions as $option)
                                                    <option value="{{ $option->id }}" @selected((string) $currentSelection === (string) $option->id)>
                                                        [{{ $option->subject->subject_code }}] {{ $option->subject->displayName() }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            @if ($isGroupMismatch)
                                                <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                                                    {{ __('Warning: Currently assigned (:subject) does not match the student\'s current group. Please choose a valid subject and save.', ['subject' => $assignedSubject->subject->displayName()]) }}
                                                </p>
                                            @endif

                                            @error("selections.{$enrollment->id}")
                                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                        {{ __('No active students found in this classroom.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($enrollments->isNotEmpty() && $eligibleSubjects->isNotEmpty())
                    <div class="flex justify-end border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        <button type="submit"
                                class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Save Changes') }}
                        </button>
                    </div>
                @endif
            </form>
        @endif
    </div>
</x-app-layout>
