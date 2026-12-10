<x-guest-layout :title="__('Notice board')">
    <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="border-b border-stone-200 pb-6 dark:border-white/10">
            <p class="text-xs font-semibold tracking-[0.2em] text-amber-700 uppercase dark:text-amber-400">
                {{ __('Nasirabad Girls\' High School') }}
            </p>
            <h1 class="font-display mt-2 text-3xl font-bold text-emerald-950 dark:text-white">{{ __('Notice board') }}</h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Latest announcements and updates from the school office.') }}
            </p>
        </div>

        @if ($notices === [])
            <div class="mt-8 rounded-xl border border-stone-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-white/10 dark:bg-emerald-950 dark:text-slate-400">
                {{ __('No notices have been published yet.') }}
            </div>
        @else
            <div class="mt-8 space-y-4">
                @foreach ($notices as $notice)
                    <article class="rounded-xl border border-stone-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-emerald-950">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="inline-flex rounded-md bg-amber-100 px-2.5 py-1 font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">
                                {{ $notice->localizedCategory() }}
                            </span>
                            <time class="font-semibold text-slate-500 dark:text-slate-400">
                                {{ $notice->published_date->format('d M Y') }}
                            </time>
                        </div>
                        <h2 class="font-display mt-3 text-lg font-bold text-emerald-950 dark:text-white">{{ $notice->localizedTitle() }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $notice->localizedBody() }}</p>
                        @if ($notice->hasPdf())
                            <a href="{{ route('notices.pdf', $notice) }}" target="_blank" rel="noopener noreferrer"
                               class="mt-4 inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 3h7l5 5v13H7zM14 3v5h5M9 13h6M9 17h6" />
                                </svg>
                                {{ __('Read attached PDF') }}
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-guest-layout>
