<div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
    <div class="sm:col-span-3">
        <label for="shift_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Shift Name') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="text"
            id="shift_name"
            name="shift_name"
            value="{{ old('shift_name', $shift->shift_name) }}"
            placeholder="{{ __('e.g. Morning') }}"
            required
            maxlength="100"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('shift_name')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="start_time" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Start Time') }}
        </label>
        <input
            type="time"
            id="start_time"
            name="start_time"
            value="{{ old('start_time', $shift->start_time ? substr((string) $shift->start_time, 0, 5) : '') }}"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('start_time')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="end_time" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('End Time') }}
        </label>
        <input
            type="time"
            id="end_time"
            name="end_time"
            value="{{ old('end_time', $shift->end_time ? substr((string) $shift->end_time, 0, 5) : '') }}"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('end_time')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-end">
        <label class="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $shift->is_active ?? true))
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
            />
            <span class="text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Active') }}
            </span>
        </label>
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
    <a
        href="{{ route('admin.shifts.index') }}"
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
