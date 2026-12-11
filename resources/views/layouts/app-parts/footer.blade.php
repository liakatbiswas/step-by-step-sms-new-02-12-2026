<footer
    class="flex flex-col items-center justify-between gap-2 border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-500 sm:flex-row sm:text-left">
    <p>
        &copy; {{ now()->year }} {{ $site->localizedSchoolName() }} &mdash;
        {{ $site->localizedFooterNote() ?: __('All rights reserved.') }}
    </p>
    <p>
        {{ __('Developed by') }}
        <span class="font-medium text-slate-700 dark:text-slate-300">
            Nusrat Jahan
        </span>
    </p>
</footer>
