<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <meta name="description" content="{{ __(config('app.name')) }} — {{ __('Knowledge, Character, Creativity.') }}" />
    <title>{{ $title !== '' ? $title . ' | ' : '' }}{{ __(config('app.name')) }}</title>

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <title>{{ __($title ?? 'Home') }} | {{ config('app.name', 'NGHS') }}</title>

    <script>
        (function() {
            try {
                var s = localStorage.getItem('theme');
                if (s === 'dark' || (!s && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="flex min-h-screen flex-col bg-stone-50 font-sans text-slate-600 antialiased transition-colors duration-300 dark:bg-slate-950 dark:text-slate-400">

    {{-- ============ Top utility bar ============ --}}
    <div class="bg-emerald-950 text-emerald-100/80 dark:bg-black/40">
        <div
            class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-1.5 px-4 py-2 text-[11px] sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span><span class="font-semibold text-amber-400">EIN:</span> <span
                        class="font-bold text-white">111846</span></span>
                <span class="h-3 w-px bg-white/20"></span>
                <span><span class="font-semibold text-amber-400">{{ __('School code:') }}</span> <span
                        class="font-bold text-white">1084</span></span>
                <span class="h-3 w-px bg-white/20"></span>
                <span><span class="font-semibold text-amber-400">{{ __('Established:') }}</span> <span
                        class="font-bold text-white">1964</span></span>
            </div>

            <nav class="flex flex-wrap items-center gap-x-4 gap-y-1" aria-label="{{ __('Utility') }}">
                <a href="{{ route('notices.index') }}" class="transition hover:text-white">{{ __('Notice board') }}</a>
                <a href="#" class="transition hover:text-white">{{ __('Exam results') }}</a>
                <a href="{{ Route::has('register') ? route('register') : '#' }}"
                    class="transition hover:text-white">{{ __('Online admission') }}</a>
                <a href="{{ route('admission.selected-list') }}"
                    class="font-semibold text-amber-400 transition hover:text-amber-300">{{ __('Selected List') }}</a>
                <a href="#" class="transition hover:text-white">{{ __('Contact') }}</a>
                <span class="hidden h-3 w-px bg-white/20 sm:block"></span>

                @auth
                    <a href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}"
                        class="inline-flex items-center gap-1.5 font-semibold text-amber-400 transition hover:text-amber-300">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        {{ __('Dashboard') }}
                    </a>
                @else
                    <a href="{{ Route::has('login') ? route('login') : '#' }}"
                        class="inline-flex items-center gap-1.5 font-semibold text-amber-400 transition hover:text-amber-300">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        {{ __('Login') }}
                    </a>
                @endauth
            </nav>
        </div>
    </div>

    {{-- ============ Main header ============ --}}
    <header class="border-b border-stone-200 bg-white dark:border-white/10 dark:bg-emerald-950">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-5 px-4 py-4 sm:px-6 lg:px-8">

            {{-- Brand --}}
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-3.5">

                <img src="{{ asset('logo.jpg') }}" class="h-13 w-auto shrink-0" alt="{{ __('School Logo') }}">

                <div class="min-w-0">
                    <h1
                        class="font-display text-base mb-1 leading-tight font-bold text-emerald-950 sm:text-xl dark:text-white">
                        {{ __('Nasirabad Girls\' High School') }}
                    </h1>
                    <p
                        class="mt-0.5 text-[9px] font-semibold tracking-[0.2em] text-slate-500 uppercase sm:text-[10px] dark:text-slate-400">
                        {{ __('High School') }} <span class="text-amber-600 dark:text-amber-400">&middot;</span>
                        {{ __('Mymensingh') }}
                    </p>
                    <p
                        class="mt-1.5 flex items-center gap-2 text-[10px] font-medium text-amber-700 sm:text-[11px] dark:text-amber-400">
                        <span class="h-px w-5 shrink-0 bg-amber-600 dark:bg-amber-400"></span>
                        {{ __('Knowledge') }} &middot; {{ __('Character') }} &middot; {{ __('Creativity') }}
                    </p>
                </div>
            </a>

            {{-- Actions --}}
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="hidden items-center gap-3 lg:flex">
                    <div
                        class="grid h-11 w-11 place-items-center rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-400">
                        <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path
                                d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ __('Hotline (8 AM – 4 PM)') }}</p>
                        <p class="font-display text-sm font-bold whitespace-nowrap text-emerald-950 dark:text-white">
                            01571719052
                        </p>
                    </div>
                </div>

                <span class="hidden h-8 w-px bg-stone-200 lg:block dark:bg-white/10"></span>

                @include('layouts.app-parts.locale-switcher')

                {{-- Theme toggle --}}
                <button type="button" data-theme-toggle aria-label="{{ __('Toggle dark mode') }}"
                    title="{{ __('Toggle dark mode') }}"
                    class="grid h-10 w-10 place-items-center rounded-full border border-stone-300 text-slate-500 transition-all duration-200 hover:border-amber-500 hover:text-amber-600 hover:shadow-md dark:border-white/15 dark:text-slate-300 dark:hover:border-amber-400 dark:hover:text-amber-400">
                    <svg class="size-4.5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                    <svg class="hidden size-4.5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path
                            d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                    </svg>
                </button>

                {{-- Search --}}
                <button type="button" aria-label="{{ __('Search') }}"
                    class="grid h-10 w-10 place-items-center rounded-full border border-stone-300 text-slate-500 transition-all duration-200 hover:border-amber-500 hover:text-amber-600 hover:shadow-md dark:border-white/15 dark:text-slate-300 dark:hover:border-amber-400 dark:hover:text-amber-400">
                    <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                </button>

                {{-- Apply now --}}
                <a href="#"
                    class="group inline-flex items-center gap-2 rounded-full bg-emerald-800 px-4 py-2.5 text-xs font-semibold whitespace-nowrap text-white shadow-lg shadow-emerald-900/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-700 hover:shadow-xl hover:shadow-emerald-900/30 sm:px-5 sm:py-3 sm:text-sm dark:bg-amber-500 dark:text-emerald-950 dark:shadow-amber-500/20 dark:hover:bg-amber-400 dark:hover:shadow-amber-500/30">
                    {{ __('Apply now') }}
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
            </div>
        </div>
    </header>

    {{-- ============ Navigation ============ --}}
    <div class="border-b border-stone-200 bg-white dark:border-white/10 dark:bg-emerald-950">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">

            <nav class="hidden items-center gap-6 lg:flex xl:gap-8" aria-label="{{ __('Main') }}">
                {{-- Home (active) --}}
                <a href="{{ url('/') }}" @class([
                    'relative py-4 text-sm',
                    'font-semibold text-emerald-950 dark:text-white' => request()->is('/'),
                    'font-medium transition hover:text-amber-600 dark:hover:text-amber-400' => !request()->is(
                        '/'),
                ])>
                    {{ __('Home') }}
                    @if (request()->is('/'))
                        <span class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-amber-500"></span>
                    @endif
                </a>

                {{-- About us --}}
                <div class="group relative">
                    <a href="#"
                        class="inline-flex items-center gap-1 py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">
                        {{ __('About us') }}
                        <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:rotate-180"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </a>
                    <div
                        class="invisible absolute top-full left-0 z-30 w-52 translate-y-2 rounded-xl border border-stone-200 bg-white p-1.5 opacity-0 shadow-xl transition-all duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 dark:border-white/10 dark:bg-emerald-900">
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Our history') }}</a>
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Mission & vision') }}</a>
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Faculty') }}</a>
                    </div>
                </div>

                {{-- Academics --}}
                <div class="group relative">
                    <a href="#"
                        class="inline-flex items-center gap-1 py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">
                        {{ __('Academics') }}
                        <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:rotate-180"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </a>
                    <div
                        class="invisible absolute top-full left-0 z-30 w-52 translate-y-2 rounded-xl border border-stone-200 bg-white p-1.5 opacity-0 shadow-xl transition-all duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 dark:border-white/10 dark:bg-emerald-900">
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Curriculum') }}</a>
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Class schedule') }}</a>
                        <a href="#"
                            class="block rounded-lg px-3 py-2 text-sm transition hover:bg-stone-50 hover:text-emerald-950 dark:hover:bg-white/5 dark:hover:text-white">{{ __('Examinations') }}</a>
                    </div>
                </div>

                <a href="#"
                    class="py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">{{ __('Admission') }}</a>
                <a href="{{ route('notices.index') }}"
                    class="py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">{{ __('Notices') }}</a>
                <a href="#"
                    class="py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">{{ __('Gallery') }}</a>
                <a href="#"
                    class="py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">{{ __('Events') }}</a>
                <a href="#"
                    class="py-4 text-sm font-medium transition hover:text-amber-600 dark:hover:text-amber-400">{{ __('Contact') }}</a>
            </nav>

            <div class="hidden items-center gap-5 lg:flex">
                <a href="#"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-950 transition hover:text-amber-600 dark:text-white dark:hover:text-amber-400">
                    <svg class="h-4 w-4 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4z" />
                        <path d="M7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3" />
                    </svg>
                    Results
                </a>
                <a href="#"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-950 transition hover:text-amber-600 dark:text-white dark:hover:text-amber-400">
                    <svg class="h-4 w-4 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path d="M14 2v6h6M8 13h8M8 17h6" />
                    </svg>
                    {{ __('Admission guide') }}
                </a>
            </div>

            {{-- Mobile menu button --}}
            <button type="button" data-mobile-nav-toggle aria-label="Toggle menu" aria-expanded="false"
                class="grid h-10 w-10 place-items-center rounded-lg border border-stone-300 text-emerald-950 transition hover:border-amber-500 hover:text-amber-600 lg:hidden dark:border-white/15 dark:text-white dark:hover:border-amber-400 dark:hover:text-amber-400">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>

        {{-- Mobile navigation panel --}}
        <div id="mobileNav"
            class="hidden border-t border-stone-200 bg-white px-4 py-3 lg:hidden dark:border-white/10 dark:bg-emerald-950">
            <nav class="grid gap-1 text-sm" aria-label="{{ __('Mobile') }}">
                <a href="{{ url('/') }}" @class([
                    'rounded-lg px-3 py-2',
                    'bg-amber-500/10 font-semibold text-amber-600 dark:text-amber-400' => request()->is(
                        '/'),
                    'transition hover:bg-stone-50 dark:hover:bg-white/5' => !request()->is('/'),
                ])>{{ __('Home') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('About us') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Academics') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Admission') }}</a>
                <a href="{{ route('notices.index') }}"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Notices') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Gallery') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Events') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Contact') }}</a>
            </nav>
            <div class="mt-3 grid grid-cols-2 gap-2 border-t border-stone-200 pt-3 dark:border-white/10">
                <a href="#"
                    class="rounded-lg bg-stone-100 px-3 py-2 text-center text-sm font-semibold text-emerald-950 dark:bg-white/5 dark:text-white">{{ __('Results') }}</a>
                <a href="#"
                    class="rounded-lg bg-stone-100 px-3 py-2 text-center text-sm font-semibold text-emerald-950 dark:bg-white/5 dark:text-white">{{ __('Admission guide') }}</a>
            </div>
            <div
                class="mt-3 border-t border-stone-200 pt-3 text-xs text-slate-500 dark:border-white/10 dark:text-slate-400">
                <p class="font-semibold text-amber-600 dark:text-amber-400">{{ __('Hotline (8 AM – 4 PM)') }}</p>
                <p class="font-display mt-0.5 text-sm font-bold text-emerald-950 dark:text-white">
                    01571719052
                </p>
            </div>
        </div>
    </div>

    {{-- Accent rule --}}
    <div class="h-1 shrink-0 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

    {{-- ============ Page content ============ --}}
    <main class="flex-1">

        {{ $slot }}

    </main>

    {{-- ============ Footer ============ --}}
    <footer
        class="relative mt-auto overflow-hidden bg-emerald-950 text-emerald-100/60 dark:bg-slate-950 dark:text-slate-400">
        <div class="pointer-events-none absolute -top-24 -right-20 h-64 w-64 rounded-full border border-white/5"></div>
        <div class="pointer-events-none absolute -top-14 -right-10 h-64 w-64 rounded-full border border-white/5"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">

                <div>
                    <div class="flex items-center gap-3">

                        <img src="{{ asset('logo.jpg') }}" class="h-13 w-auto shrink-0"
                            alt="{{ __('School Logo') }}">

                        <div>
                            <p class="font-display mb-1 text-sm leading-tight font-bold text-white">
                                {{ __('Nasirabad Girls\' High School') }}
                            </p>
                            <p class="text-[10px] tracking-[0.18em] text-emerald-200/70 uppercase dark:text-slate-400">
                                High School &middot; Mymensingh
                            </p>
                        </div>
                    </div>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed">
                        {{ __('Nurturing curious minds since 1964. We believe in shaping character alongside knowledge, with creativity at the heart of everything we do.') }}
                    </p>
                </div>

                <div>
                    <h2 class="font-display text-sm font-semibold text-white">{{ __('Quick links') }}</h2>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ url('/') }}"
                                class="transition hover:text-amber-400">{{ __('Home') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('About us') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Academics') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Admission') }}</a></li>
                        <li><a href="{{ route('notices.index') }}" class="transition hover:text-amber-400">{{ __('Notices') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-sm font-semibold text-white">{{ __('Explore') }}</h2>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Gallery') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Events') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Results') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Admission guide') }}</a>
                        </li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Contact') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-sm font-semibold text-white">{{ __('Get in touch') }}</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            {{ __('Mymensingh, Bangladesh') }}
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            01571719052
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="m2 7 10 6 10-6" />
                            </svg>
                            nasirabad.ghschool@gmail.com
                        </li>
                    </ul>
                </div>
            </div>

            <div
                class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs sm:flex-row">
                <p>&copy; {{ now()->year }} {{ __('Nasirabad Girls\' High School') }}.
                    {{ __('All rights reserved.') }}</p>
                <p>{{ __('Knowledge') }} <span class="text-amber-400">&middot;</span> {{ __('Character') }} <span
                        class="text-amber-400">&middot;</span> {{ __('Creativity') }}</p>
            </div>
        </div>
    </footer>
</body>

</html>
