            <div
                class="rounded-2xl border border-rose-200 bg-white p-10 text-center shadow-xs dark:border-rose-900/50 dark:bg-slate-900">
                <div
                    class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 8v4M12 16h.01" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    {{ __('The registration period has ended.') }}
                </h2>
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Please contact the school office for further information.') }}
                </p>
                <div class="mt-6">
                    <a href="{{ url('/') }}"
                        class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                        {{ __('Back to Home') }}
                    </a>
                </div>
            </div>
