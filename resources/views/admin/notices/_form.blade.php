<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="title_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Title (English)') }}</label>
            <input id="title_en" name="title_en" type="text" value="{{ old('title_en', $notice->title_en) }}" required maxlength="200"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="title_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Title (Bengali)') }}</label>
            <input id="title_bn" name="title_bn" type="text" value="{{ old('title_bn', $notice->title_bn) }}" maxlength="200"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="category_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Category (English)') }}</label>
            <input id="category_en" name="category_en" type="text" value="{{ old('category_en', $notice->category_en) }}" maxlength="80"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="category_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Category (Bengali)') }}</label>
            <input id="category_bn" name="category_bn" type="text" value="{{ old('category_bn', $notice->category_bn) }}" maxlength="80"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div>
        <label for="body_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Body (English)') }}</label>
        <textarea id="body_en" name="body_en" rows="4" required maxlength="5000"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('body_en', $notice->body_en) }}</textarea>
    </div>

    <div>
        <label for="body_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Body (Bengali)') }}</label>
        <textarea id="body_bn" name="body_bn" rows="4" maxlength="5000"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('body_bn', $notice->body_bn) }}</textarea>
    </div>

    <div>
        <label for="pdf" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('PDF attachment') }}</label>
        <input id="pdf" name="pdf" type="file" accept="application/pdf,.pdf"
               class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-400 dark:file:bg-slate-700 dark:file:text-slate-200" />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Optional, PDF only, max 10MB.') }}</p>
        @error('pdf')
            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
        @if ($notice->hasPdf())
            <div class="mt-2 flex flex-wrap items-center gap-4 text-xs">
                <a href="{{ route('notices.pdf', $notice) }}" target="_blank" rel="noopener noreferrer"
                   class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">{{ __('View current PDF') }}</a>
                <label class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="remove_pdf" value="1" @checked(old('remove_pdf'))
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                    {{ __('Remove PDF file') }}
                </label>
            </div>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="published_date" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Published Date') }}</label>
            <input id="published_date" name="published_date" type="date"
                   value="{{ old('published_date', $notice->published_date?->toDateString()) }}" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <label class="flex items-end gap-2 pb-2 text-sm text-slate-700 dark:text-slate-200">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $notice->is_published))
                   class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
            {{ __('Published (visible on the public notice board)') }}
        </label>
    </div>
</div>
