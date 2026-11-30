@php
    $subject = $subject ?? null;
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Subject Name (English)') }} <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="subject_name" value="{{ old('subject_name', $subject?->subject_name) }}" required
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('subject_name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Subject Name (Bengali)') }}
        </label>
        <input type="text" name="subject_name_bn" value="{{ old('subject_name_bn', $subject?->subject_name_bn) }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('subject_name_bn')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Subject Code') }} <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="subject_code" value="{{ old('subject_code', $subject?->subject_code) }}" required
               placeholder="e.g. 101"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('subject_code')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Display Order') }}
        </label>
        <input type="number" min="0" max="9999" name="display_order"
               value="{{ old('display_order', $subject?->display_order ?? 0) }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('display_order')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Paper Number (Optional)') }}
        </label>
        <select name="paper_number"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            <option value="">{{ __('Single Paper Subject') }}</option>
            <option value="1" @selected((string) old('paper_number', $subject?->paper_number) === '1')>{{ __('1st Paper') }}</option>
            <option value="2" @selected((string) old('paper_number', $subject?->paper_number) === '2')>{{ __('2nd Paper') }}</option>
        </select>
        @error('paper_number')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ __('Paper Group Code (For 1st & 2nd Paper Pairing)') }}
        </label>
        <input type="text" name="paper_group_code"
               value="{{ old('paper_group_code', $subject?->paper_group_code) }}"
               placeholder="e.g. BANGLA or ENGLISH"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Use the same group code on 1st Paper and 2nd Paper so results can be combined when required.') }}
        </p>
        @error('paper_group_code')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-5 flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" id="is_active" name="is_active" value="1"
           @checked(old('is_active', $subject?->is_active ?? true))
           class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
    <label for="is_active" class="text-sm font-medium text-slate-700 dark:text-slate-300">
        {{ __('Active') }}
    </label>
</div>
