<x-app-layout :title="__('Edit Exam')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Edit Exam') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $exam->schoolClass->school_class_name }} · {{ $exam->academicYear->academic_year_name }}
                </p>
            </div>
            <a href="{{ route('admin.exams.index', ['academic_year_id' => $exam->academic_year_id, 'school_class_id' => $exam->school_class_id]) }}"
               class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Exams') }}
            </a>
        </div>

        <form method="POST" action="{{ route('admin.exams.update', $exam) }}"
              class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @method('PUT')

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                    {{ __('Exam Type') }} <span class="text-rose-500">*</span>
                </label>
                <select name="exam_type" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @foreach ($examTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('exam_type', $exam->exam_type->value) === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
                @error('exam_type')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Exam Name (English)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="exam_name" value="{{ old('exam_name', $exam->exam_name) }}" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('exam_name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Exam Name (Bengali)') }}
                    </label>
                    <input type="text" name="exam_name_bn" value="{{ old('exam_name_bn', $exam->exam_name_bn) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('exam_name_bn')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Start Date (Optional)') }}
                    </label>
                    <input type="date" name="start_date" value="{{ old('start_date', $exam->start_date?->toDateString()) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('start_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('End Date (Optional)') }}
                    </label>
                    <input type="date" name="end_date" value="{{ old('end_date', $exam->end_date?->toDateString()) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('end_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-6 pt-1">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $exam->is_active))
                           class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>{{ __('Active') }}</span>
                </label>

                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="is_mark_entry_open" value="0">
                    <input type="checkbox" name="is_mark_entry_open" value="1" @checked(old('is_mark_entry_open', $exam->is_mark_entry_open))
                           class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>{{ __('Mark Entry Open') }}</span>
                </label>
            </div>
            @error('is_mark_entry_open')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                <a href="{{ route('admin.exams.index', ['academic_year_id' => $exam->academic_year_id, 'school_class_id' => $exam->school_class_id]) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ __('Update Exam') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
