@php
    $currentLocale = app()->getLocale();
    $nextLocale = $currentLocale === 'bn' ? 'en' : 'bn';
    $nextLabel = $nextLocale === 'bn' ? 'বাংলা' : 'English';
    $nextHint = $nextLocale === 'bn' ? __('Switch to Bengali') : __('Switch to English');
@endphp

<form method="POST" action="{{ route('locale.update') }}" class="shrink-0">
    @csrf
    <input type="hidden" name="locale" value="{{ $nextLocale }}">
    <button type="submit" aria-label="{{ $nextHint }}" title="{{ $nextHint }}"
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-indigo-300 hover:bg-white hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-indigo-400/50 dark:hover:bg-slate-800 dark:hover:text-indigo-300">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18" />
            <path d="M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18z" />
        </svg>
        <span>{{ $nextLabel }}</span>
    </button>
</form>
