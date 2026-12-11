<x-guest-layout :title="__('Contact us')">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="border-b border-stone-200 pb-6 dark:border-white/10">
            <p class="text-xs font-semibold tracking-[0.2em] text-amber-700 uppercase dark:text-amber-400">
                {{ __('Nasirabad Girls\' High School') }}
            </p>
            <h1 class="font-display mt-2 text-3xl font-bold text-emerald-950 dark:text-white">{{ __('Contact us') }}</h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Reach the school office for admissions, academics and general enquiries.') }}
            </p>
        </div>

        @if (! $contact)
            <div class="mt-8 rounded-xl border border-stone-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-white/10 dark:bg-emerald-950 dark:text-slate-400">
                {{ __('No contact details have been published yet.') }}
            </div>
        @else
            <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
                <article class="rounded-xl border border-stone-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-emerald-950">
                    <h2 class="font-display text-xl font-bold text-emerald-950 dark:text-white">{{ $contact->localizedLabel() }}</h2>

                    @if ($contact->localizedPersonName() !== '')
                        <p class="mt-2 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                            {{ $contact->localizedPersonName() }}
                            @if ($contact->localizedPersonDesignation() !== '')
                                <span class="font-normal text-slate-500 dark:text-slate-400">· {{ $contact->localizedPersonDesignation() }}</span>
                            @endif
                        </p>
                    @endif

                    <div class="mt-5 flex items-start gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span class="whitespace-pre-line">{{ $contact->localizedAddress() }}</span>
                    </div>

                    @if ($contact->directionsUrl())
                        <div class="mt-4 flex items-start gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m3 11 19-9-9 19-2-8-8-2z" />
                            </svg>
                            <a href="{{ $contact->directionsUrl() }}" target="_blank" rel="noopener noreferrer"
                               class="hover:text-amber-600 dark:hover:text-amber-400">
                                <span class="font-mono text-xs">{{ $contact->coordinates() }}</span>
                                <span class="ms-2">{{ __('Get directions') }}</span>
                            </a>
                        </div>
                    @endif

                    @if ($contact->phone)
                        <div class="mt-4 flex items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                            <svg class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            <a href="{{ $contact->phoneHref() }}" class="hover:text-amber-600 dark:hover:text-amber-400">{{ $contact->phone }}</a>
                        </div>
                    @endif

                    @if ($contact->email)
                        <div class="mt-4 flex items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                            <svg class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="m2 7 10 6 10-6" />
                            </svg>
                            <a href="{{ $contact->emailHref() }}" class="break-all hover:text-amber-600 dark:hover:text-amber-400">{{ $contact->email }}</a>
                        </div>
                    @endif

                    @if ($contact->localizedOfficeHours() !== '')
                        <div class="mt-4 flex items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                            <svg class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>{{ $contact->localizedOfficeHours() }}</span>
                        </div>
                    @endif
                </article>

                @if ($contact->mapEmbedUrl())
                    <div class="self-start lg:sticky lg:top-6">
                        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-xs dark:border-white/10 dark:bg-emerald-950">
                            <iframe src="{{ $contact->mapEmbedUrl() }}"
                                    title="{{ __('School location map') }}"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    class="h-[420px] w-full border-0"></iframe>
                        </div>
                        @if ($contact->directionsUrl() || $contact->hasMapLink())
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($contact->directionsUrl())
                                    <a href="{{ $contact->directionsUrl() }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-amber-600">
                                        {{ __('Get directions') }}
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M7 17 17 7M8 7h9v9" />
                                        </svg>
                                    </a>
                                @endif
                                @if ($contact->hasMapLink())
                                    <a href="{{ $contact->map_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                        {{ __('Find us on the map') }}
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M7 17 17 7M8 7h9v9" />
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </section>
</x-guest-layout>
