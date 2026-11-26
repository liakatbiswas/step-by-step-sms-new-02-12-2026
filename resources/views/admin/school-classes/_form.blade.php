<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="school_class_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Class Name') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="text"
            id="school_class_name"
            name="school_class_name"
            value="{{ old('school_class_name', $schoolClass->school_class_name) }}"
            placeholder="{{ __('e.g. Class 6') }}"
            required
            maxlength="100"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('school_class_name')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="numeric_value" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Numeric Value') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="number"
            id="numeric_value"
            name="numeric_value"
            value="{{ old('numeric_value', $schoolClass->numeric_value) }}"
            placeholder="6"
            min="1"
            max="12"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Used for ordering, promotion sequence, and Student ID class code (e.g. 6 -> 06).') }}
        </p>
        @error('numeric_value')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
        <input
            type="checkbox"
            name="has_group"
            value="1"
            @checked(old('has_group', $schoolClass->has_group))
            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
        />
        <span>
            <span class="block text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Has Group (Science / Humanities / Business Studies)') }}
            </span>
            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                {{ __('Enable this for Classes 9 and 10 where students select an academic group.') }}
            </span>
        </span>
    </label>

    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            @checked(old('is_active', $schoolClass->is_active ?? true))
            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
        />
        <span>
            <span class="block text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Active') }}
            </span>
            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                {{ __('Inactive classes will be hidden from new admissions and classroom creation.') }}
            </span>
        </span>
    </label>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
    <a
        href="{{ route('admin.school-classes.index') }}"
        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
    >
        {{ __('Cancel') }}
    </a>
    <button
        type="submit"
        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
    >
        {{ $submitLabel }}
    </button>
</div>
