<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="section_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Section Name') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="text"
            id="section_name"
            name="section_name"
            value="{{ old('section_name', $section->section_name) }}"
            placeholder="{{ __('e.g. A') }}"
            required
            maxlength="100"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        @error('section_name')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-end">
        <label class="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $section->is_active ?? true))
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
        href="{{ route('admin.sections.index') }}"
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
