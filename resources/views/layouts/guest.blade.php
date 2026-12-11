<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <meta name="description" content="{{ $site->localizedSchoolName() }} — {{ $site->localizedMotto() }}" />
    <title>{{ $title !== '' ? $title . ' | ' : '' }}{{ $site->localizedSchoolName() }}</title>

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ $site->faviconUrl() }}">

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
                @if ($site->ein)
                    <span><span class="font-semibold text-amber-400">EIN:</span> <span
                            class="font-bold text-white">{{ $site->ein }}</span></span>
                    <span class="h-3 w-px bg-white/20"></span>
                @endif
                @if ($site->school_code)
                    <span><span class="font-semibold text-amber-400">{{ __('School code:') }}</span> <span
                            class="font-bold text-white">{{ $site->school_code }}</span></span>
                    <span class="h-3 w-px bg-white/20"></span>
                @endif
                @if ($site->established_year)
                    <span><span class="font-semibold text-amber-400">{{ __('Established:') }}</span> <span
                            class="font-bold text-white">{{ $site->established_year }}</span></span>
                @endif
            </div>

            <nav class="flex flex-wrap items-center gap-x-4 gap-y-1" aria-label="{{ __('Utility') }}">
                @if ($site->show_notice_board)
                    <a href="{{ route('notices.index') }}" class="transition hover:text-white">{{ __('Notice board') }}</a>
                @endif
                <a href="#" class="transition hover:text-white">{{ __('Exam results') }}</a>
                @if ($site->show_online_admission)
                    <a href="{{ Route::has('register') ? route('register') : '#' }}"
                        class="transition hover:text-white">{{ __('Online admission') }}</a>
                @endif
                @if ($site->show_selected_list)
                    <a href="{{ route('admission.selected-list') }}"
                        class="font-semibold text-amber-400 transition hover:text-amber-300">{{ __('Selected List') }}</a>
                @endif
                @if ($site->show_contact_page)
                    <a href="{{ route('contacts.index') }}" class="transition hover:text-white">{{ __('Contact') }}</a>
                @endif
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

                <img src="{{ $site->logoUrl() }}" class="h-13 w-auto shrink-0 rounded-[10px]" alt="{{ __('School Logo') }}">

                <div class="min-w-0">
                    <h1
                        class="font-display text-base mb-1 leading-tight font-bold text-emerald-950 sm:text-xl dark:text-white">
                        {{ $site->localizedSchoolName() }}
                    </h1>
                    <p
                        class="mt-0.5 text-[9px] font-semibold tracking-[0.2em] text-slate-500 uppercase sm:text-[10px] dark:text-slate-400">
                        {{ __('High School') }} <span class="text-amber-600 dark:text-amber-400">&middot;</span>
                        {{ __('Mymensingh') }}
                    </p>
                    <p
                        class="mt-1.5 flex items-center gap-2 text-[10px] font-medium text-amber-700 sm:text-[11px] dark:text-amber-400">
                        <span class="h-px w-5 shrink-0 bg-amber-600 dark:bg-amber-400"></span>
                        {{ $site->localizedMotto() }}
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
                            {{ $siteContact?->phone ?: '01571719052' }}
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
                {{-- Home --}}
                <a href="{{ url('/') }}" class="public-nav-link"
                    @if (request()->is('/')) aria-current="page" @endif>
                    {{ __('Home') }}
                </a>

                {{-- About us --}}
                <div class="group relative">
                    <a href="#" class="public-nav-link">
                        {{ __('About us') }}
                        <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:rotate-180 group-focus-within:rotate-180"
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
                    <a href="#" class="public-nav-link">
                        {{ __('Academics') }}
                        <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:rotate-180 group-focus-within:rotate-180"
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

                @if ($site->show_online_admission)
                    <a href="#" class="public-nav-link">{{ __('Admission') }}</a>
                @endif
                @if ($site->show_notice_board)
                    <a href="{{ route('notices.index') }}" class="public-nav-link"
                        @if (request()->routeIs('notices.*')) aria-current="page" @endif>{{ __('Notices') }}</a>
                @endif
                <a href="#" class="public-nav-link">{{ __('Gallery') }}</a>
                <a href="#" class="public-nav-link">{{ __('Events') }}</a>
                @if ($site->show_contact_page)
                    <a href="{{ route('contacts.index') }}" class="public-nav-link"
                        @if (request()->routeIs('contacts.*')) aria-current="page" @endif>{{ __('Contact') }}</a>
                @endif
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
                <a href="{{ url('/') }}"
                    class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5 @if (request()->is('/')) bg-amber-500/10 text-amber-600 dark:text-amber-400 @endif"
                    @if (request()->is('/')) aria-current="page" @endif>{{ __('Home') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('About us') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Academics') }}</a>
                @if ($site->show_online_admission)
                    <a href="#"
                        class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Admission') }}</a>
                @endif
                @if ($site->show_notice_board)
                    <a href="{{ route('notices.index') }}"
                        class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5 @if (request()->routeIs('notices.*')) bg-amber-500/10 text-amber-600 dark:text-amber-400 @endif"
                        @if (request()->routeIs('notices.*')) aria-current="page" @endif>{{ __('Notices') }}</a>
                @endif
                <a href="#"
                    class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Gallery') }}</a>
                <a href="#"
                    class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5">{{ __('Events') }}</a>
                @if ($site->show_contact_page)
                    <a href="{{ route('contacts.index') }}"
                        class="rounded-lg px-3 py-2 font-medium transition hover:bg-stone-50 dark:hover:bg-white/5 @if (request()->routeIs('contacts.*')) bg-amber-500/10 text-amber-600 dark:text-amber-400 @endif"
                        @if (request()->routeIs('contacts.*')) aria-current="page" @endif>{{ __('Contact') }}</a>
                @endif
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
                    {{ $siteContact?->phone ?: '01571719052' }}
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

                        <img src="{{ $site->logoUrl() }}" class="h-13 w-auto shrink-0 rounded-[10px]"
                            alt="{{ __('School Logo') }}">

                        <div>
                            <p class="font-display mb-1 text-sm leading-tight font-bold text-white">
                                {{ $site->localizedSchoolName() }}
                            </p>
                            <p class="text-[10px] tracking-[0.18em] text-emerald-200/70 uppercase dark:text-slate-400">
                                High School &middot; Mymensingh
                            </p>
                        </div>
                    </div>
                    @if ($site->localizedTagline() !== '')
                        <p class="mt-4 max-w-xs text-sm leading-relaxed">
                            {{ $site->localizedTagline() }}
                        </p>
                    @endif
                </div>

                <div>
                    <h2 class="font-display text-sm font-semibold text-white">{{ __('Quick links') }}</h2>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ url('/') }}"
                                class="transition hover:text-amber-400">{{ __('Home') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('About us') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Academics') }}</a></li>
                        @if ($site->show_online_admission)
                            <li><a href="#" class="transition hover:text-amber-400">{{ __('Admission') }}</a></li>
                        @endif
                        @if ($site->show_notice_board)
                            <li><a href="{{ route('notices.index') }}" class="transition hover:text-amber-400">{{ __('Notices') }}</a></li>
                        @endif
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-sm font-semibold text-white">{{ __('Explore') }}</h2>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Gallery') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Events') }}</a></li>
                        <li><a href="#" class="transition hover:text-amber-400">{{ __('Results') }}</a></li>
                        @if ($site->show_online_admission)
                            <li><a href="#" class="transition hover:text-amber-400">{{ __('Admission guide') }}</a>
                            </li>
                        @endif
                        @if ($site->show_contact_page)
                            <li><a href="{{ route('contacts.index') }}" class="transition hover:text-amber-400">{{ __('Contact') }}</a></li>
                        @endif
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
                            {{ $siteContact?->localizedAddress() ?: __('Mymensingh, Bangladesh') }}
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            {{ $siteContact?->phone ?: '01571719052' }}
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="m2 7 10 6 10-6" />
                            </svg>
                            {{ $siteContact?->email ?: 'nasirabad.ghschool@gmail.com' }}
                        </li>
                    </ul>

                    @if ($site->socialLinks() !== [])
                        @php
                            $brandClasses = [
                                'facebook' => 'bg-[#1877F2] hover:bg-[#0C5CD6]',
                                'instagram' => 'bg-linear-to-br from-[#833AB4] via-[#E1306C] to-[#FCAF45] hover:opacity-90',
                                'youtube' => 'bg-[#FF0033] hover:bg-[#CC0029]',
                                'whatsapp' => 'bg-[#25D366] hover:bg-[#1EBE57]',
                            ];
                        @endphp
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($site->socialLinks() as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer"
                                   aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-white transition {{ $brandClasses[$link['key']] ?? 'bg-slate-500 hover:bg-slate-600' }}">
                                    @switch($link['key'])
                                        @case('facebook')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.45 2.89h-2.33v6.99A10 10 0 0 0 22 12z" />
                                            </svg>
                                            @break
                                        @case('instagram')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="2" y="2" width="20" height="20" rx="5" />
                                                <circle cx="12" cy="12" r="4" />
                                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                                            </svg>
                                            @break
                                        @case('whatsapp')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.01-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.23 5.1 4.53.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.58-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.13-.27-.2-.57-.35z" />
                                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm0 18.15a9.8 9.8 0 0 1-5-1.37l-.36-.21-3.12.82.83-3.04-.23-.37a9.78 9.78 0 0 1-1.5-5.22c0-5.4 4.4-9.8 9.8-9.8 2.62 0 5.08 1.02 6.93 2.87a9.77 9.77 0 0 1 2.87 6.94c0 5.4-4.4 9.8-9.8 9.8z" />
                                            </svg>
                                            @break
                                        @default
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="2" y="5" width="20" height="14" rx="4" />
                                                <path d="m10 9 5 3-5 3z" fill="currentColor" stroke="none" />
                                            </svg>
                                    @endswitch
                                    <span class="sr-only">{{ $link['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div
                class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs sm:flex-row">
                <p>&copy; {{ now()->year }} {{ $site->localizedSchoolName() }}.
                    {{ $site->localizedFooterNote() ?: __('All rights reserved.') }}</p>
                <p>{{ $site->localizedMotto() }}</p>
            </div>
        </div>
    </footer>
</body>

</html>
