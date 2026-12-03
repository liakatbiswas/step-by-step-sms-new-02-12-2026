<x-app-layout :title="__('Assign Teacher')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Assign Teacher to Classroom Subjects') }}</h1>
            <a href="{{ route('admin.teaching-assignments.index', ['academic_year_id' => $selectedYearId]) }}"
               class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Teaching Assignments') }}
            </a>
        </div>

        <form method="GET" action="{{ route('admin.teaching-assignments.create') }}"
              class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Year') }}</label>
            <select name="academic_year_id" onchange="this.form.submit()"
                    class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                @foreach ($academicYears as $year)
                    <option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>
                        {{ $year->academic_year_name }}
                    </option>
                @endforeach
            </select>
        </form>

        <form method="POST" action="{{ route('admin.teaching-assignments.store') }}"
              x-data="{
                  classroomClassMap: @js($classroomClassMap),
                  subjectsByClass: @js($subjectsByClass),
                  selectedClassroomId: @js((string) old('classroom_id', '')),
                  get availableSubjects() {
                      const classId = this.classroomClassMap[this.selectedClassroomId];
                      if (!classId) return [];
                      return this.subjectsByClass[String(classId)] || [];
                  }
              }"
              class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Classroom') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="classroom_id" x-model="selectedClassroomId" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">{{ __('Select Classroom') }}</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected(old('classroom_id') == $classroom->id)>
                                {{ $classroom->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                    @error('classroom_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Teacher') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="teacher_user_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">{{ __('Select Teacher') }}</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(old('teacher_user_id') == $teacher->id)>
                                {{ $teacher->name }} ({{ $teacher->email ?? $teacher->phone }})
                            </option>
                        @endforeach
                    </select>
                    @error('teacher_user_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">
                    {{ __('Subjects to Assign') }} <span class="text-rose-500">*</span>
                </label>

                <template x-if="!selectedClassroomId">
                    <p class="rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        {{ __('Select a classroom first to see its configured academic subjects.') }}
                    </p>
                </template>

                <template x-if="selectedClassroomId && availableSubjects.length === 0">
                    <p class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                        {{ __('No active academic subjects are configured for this class and academic year yet.') }}
                    </p>
                </template>

                <div x-show="availableSubjects.length > 0"
                     class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200 p-4 sm:grid-cols-2 dark:border-slate-800">
                    <template x-for="item in availableSubjects" :key="item.id">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 p-2.5 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50">
                            <input type="checkbox" name="academic_subject_ids[]" :value="item.id"
                                   class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm">
                                <span class="font-medium text-slate-900 dark:text-white" x-text="`[${item.code}] ${item.name}`"></span>
                                <span class="block text-xs text-slate-500 dark:text-slate-400" x-text="item.group"></span>
                            </span>
                        </label>
                    </template>
                </div>

                @error('academic_subject_ids')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('academic_subject_ids.*')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('admin.teaching-assignments.index', ['academic_year_id' => $selectedYearId]) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ __('Save Assignments') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
