<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="academic_year_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Academic Year Name') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="text"
            id="academic_year_name"
            name="academic_year_name"
            value="{{ old('academic_year_name', $academicYear->academic_year_name) }}"
            placeholder="{{ __('e.g. 2026') }}"
            required
            maxlength="100"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('academic_year_name')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="year" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Year') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="number"
            id="year"
            name="year"
            value="{{ old('year', $academicYear->year) }}"
            placeholder="2026"
            min="2000"
            max="2100"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('4-digit year used in Application Numbers and permanent Student IDs.') }}
        </p>
        @error('year')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="start_date" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Start Date') }}
        </label>
        <input
            type="date"
            id="start_date"
            name="start_date"
            value="{{ old('start_date', $academicYear->start_date?->format('Y-m-d')) }}"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('start_date')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="end_date" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('End Date') }}
        </label>
        <input
            type="date"
            id="end_date"
            name="end_date"
            value="{{ old('end_date', $academicYear->end_date?->format('Y-m-d')) }}"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('end_date')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
        <input
            type="checkbox"
            name="is_current"
            value="1"
            @checked(old('is_current', $academicYear->is_current))
            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
        />
        <span>
            <span class="block text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Current Academic Year') }}
            </span>
            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                {{ __('Setting this will automatically unset the previous current academic year.') }}
            </span>
        </span>
    </label>

    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            @checked(old('is_active', $academicYear->is_active ?? true))
            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
        />
        <span>
            <span class="block text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Active') }}
            </span>
            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                {{ __('Active academic years are available for admissions and classroom setup.') }}
            </span>
        </span>
    </label>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
    <a
        href="{{ route('admin.academic-years.index') }}"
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
