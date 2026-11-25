<x-guest-layout title="Login">

    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div
                class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <h1 class="font-display text-center text-xl font-semibold text-emerald-950 dark:text-white">
                        {{ __('Welcome back') }}</h1>
                    <p class="mt-1 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Sign in to your account') }}</p>

                    @if (session('status'))
                        <div
                            class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-4 text-sm">
                        @csrf

                        <div>
                            {{-- <label for="email"
                                class="mb-1 block font-medium text-emerald-950 dark:text-slate-200">{{ __('Email Address') }}</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                autofocus autocomplete="username" @class([
                                    'w-full rounded-lg border bg-white px-3 py-2 text-slate-800 transition focus:ring-2 focus:outline-none dark:bg-emerald-900 dark:text-white',
                                    '[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-slate-800)] [&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-white)] dark:[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-white)] dark:[&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-emerald-900)]',
                                    'border-stone-300 focus:border-amber-500 focus:ring-amber-500/20 dark:border-white/15 dark:focus:border-amber-400' => !$errors->has(
                                        'email'),
                                    'border-red-400 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/60' => $errors->has(
                                        'email'),
                                ])>
                            @error('email')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror --}}

                            <label for="login"
                                class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                                {{ __('Email or Verified Mobile Number') }}
                            </label>
                            <input id="login" type="text" name="login" value="{{ old('login') }}"
                                placeholder="you@example.com / 01712345678" autocomplete="username" required autofocus
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            @error('login')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password"
                                class="mb-1 block font-medium text-emerald-950 dark:text-slate-200">{{ __('Password') }}</label>
                            <input id="password" type="password" name="password" required
                                autocomplete="current-password" @class([
                                    'w-full rounded-lg border bg-white px-3 py-2 text-slate-800 transition focus:ring-2 focus:outline-none dark:bg-emerald-900 dark:text-white',
                                    '[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-slate-800)] [&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-white)] dark:[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-white)] dark:[&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-emerald-900)]',
                                    'border-stone-300 focus:border-amber-500 focus:ring-amber-500/20 dark:border-white/15 dark:focus:border-amber-400' => !$errors->has(
                                        'password'),
                                    'border-red-400 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/60' => $errors->has(
                                        'password'),
                                ])>
                            @error('password')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="checkbox" name="remember"
                                    class="size-4 rounded accent-emerald-700 dark:accent-amber-500"
                                    @checked(old('remember'))>
                                <span>{{ __('Remember me') }}</span>
                            </label>
                        </div>

                        <button type="submit"
                            class="w-full cursor-pointer rounded-lg bg-emerald-800 px-4 py-2.5 font-semibold text-white shadow-lg shadow-emerald-900/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-700 dark:bg-amber-500 dark:text-emerald-950 dark:shadow-amber-500/20 dark:hover:bg-amber-400">
                            {{ __('Log in') }}
                        </button>
                    </form>

                    @if (Route::has('register'))
                        <p class="mt-5 text-center text-sm text-slate-500 dark:text-slate-400">
                            {{ __('New here?') }}
                            <a href="{{ route('register') }}"
                                class="font-medium text-amber-600 hover:underline dark:text-amber-400">{{ __('Create an account') }}</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>

</x-guest-layout>
