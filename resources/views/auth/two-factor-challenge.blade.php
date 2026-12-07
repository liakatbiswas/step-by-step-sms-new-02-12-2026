<x-guest-layout title="{{ __('Two-Factor Challenge') }}">

    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <h1 class="font-display text-center text-xl font-semibold text-emerald-950 dark:text-white">
                        {{ __('Two-factor authentication') }}</h1>
                    <p class="mt-1 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Enter the 6-digit code from your authenticator app, or use a recovery code.') }}</p>

                    @if (session('status'))
                        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4 text-sm">
                        @csrf

                        <div>
                            <label for="code" class="mb-1 block font-medium text-slate-800 dark:text-slate-200">
                                {{ __('Authentication code') }}</label>
                            <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                                   autofocus maxlength="10"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tracking-widest dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            @error('code')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">
                            {{ __('Verify and continue') }}
                        </button>
                    </form>

                    <details class="mt-5 border-t border-slate-200 pt-4 dark:border-white/10">
                        <summary class="cursor-pointer text-xs font-medium text-slate-600 dark:text-slate-300">
                            {{ __('Use a recovery code instead') }}</summary>

                        <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label for="recovery_code" class="mb-1 block text-xs text-slate-600 dark:text-slate-300">
                                    {{ __('Recovery code') }}</label>
                                <input id="recovery_code" type="text" name="recovery_code" autocomplete="one-time-code"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                @error('recovery_code')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5">
                                {{ __('Use recovery code') }}
                            </button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </section>
</x-guest-layout>
