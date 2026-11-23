<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        {{-- Page Title --}}
        <h1 class="text-xl font-semibold text-slate-800 dark:text-white sm:text-2xl">
            {{ __($title) }}
        </h1>

        {{-- Breadcrumb --}}
        <nav class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400"
            aria-label="{{ __('Breadcrumb') }}">

            {{-- Dashboard Link --}}
            <a href="{{ route('dashboard') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">
                {{ __('Dashboard') }}
            </a>

            {{-- Dynamic Breadcrumbs --}}
            @foreach ($crumbs as $label => $url)
                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m9 18 6-6-6-6" />
                </svg>

                @if ($url && !$loop->last)
                    <a href="{{ $url }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">
                        {{ __($label) }}
                    </a>
                @else
                    <span class="font-medium text-slate-700 dark:text-slate-300">
                        {{ __($label) }}
                    </span>
                @endif
            @endforeach

        </nav>
    </div>
</div>
