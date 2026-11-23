<x-guest-layout title="Confirm Password">

    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div
                class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <h1 class="font-display text-center text-xl font-semibold text-emerald-950 dark:text-white">
                        {{ __('Confirm your password') }}</h1>
                    <p class="mt-1 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Please confirm your password to continue.') }}</p>

                    @if (session('status'))
                        <div
                            class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4 text-sm">
                        @csrf

                        <div>
                            <label for="password"
                                class="mb-1 block font-medium text-emerald-950 dark:text-slate-200">{{ __('Password') }}</label>
                            <input id="password" type="password" name="password" required
                                autocomplete="current-password" @class([
                                    'w-full rounded-lg border bg-white px-3 py-2 text-slate-800 transition focus:ring-2 focus:outline-none dark:bg-emerald-900 dark:text-white',
                                    'border-stone-300 focus:border-amber-500 focus:ring-amber-500/20 dark:border-white/15 dark:focus:border-amber-400' => !$errors->has(
                                        'password'),
                                    'border-red-400 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/60' => $errors->has(
                                        'password'),
                                ])>
                            @error('password')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                            class="w-full cursor-pointer rounded-lg bg-emerald-800 px-4 py-2.5 font-semibold text-white shadow-lg shadow-emerald-900/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-700 dark:bg-amber-500 dark:text-emerald-950 dark:shadow-amber-500/20 dark:hover:bg-amber-400">
                            {{ __('Confirm Password') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

</x-guest-layout>
