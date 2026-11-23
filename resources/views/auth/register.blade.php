@php
    $inputBase =
        'w-full rounded-lg border bg-white px-3 py-2 text-slate-800 transition focus:ring-2 focus:outline-none dark:bg-emerald-900 dark:text-white ' .
        '[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-slate-800)] [&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-white)] ' .
        'dark:[&:-webkit-autofill]:[-webkit-text-fill-color:var(--color-white)] dark:[&:-webkit-autofill]:shadow-[inset_0_0_0_1000px_var(--color-emerald-900)]';
    $inputOk =
        'border-stone-300 focus:border-amber-500 focus:ring-amber-500/20 dark:border-white/15 dark:focus:border-amber-400';
    $inputErr = 'border-red-400 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/60';
    $label = 'mb-1 block font-medium text-emerald-950 dark:text-slate-200';
    $errText = 'mt-1 text-xs text-red-600 dark:text-red-400';
@endphp

<x-guest-layout title="Register">

    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div
                class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <h1 class="font-display text-center text-xl font-semibold text-emerald-950 dark:text-white">
                        {{ __('Create an Account') }}</h1>
                    <p class="mt-1 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Register a new user account') }}</p>

                    <form method="POST" action="{{ route('register') }}" class="space-y-4 text-sm">
                        @csrf

                        <div>
                            <label for="name" class="{{ $label }}">{{ __('Full Name') }}</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required
                                autofocus autocomplete="name" @class([
                                    $inputBase,
                                    $inputOk => !$errors->has('name'),
                                    $inputErr => $errors->has('name'),
                                ])>
                            @error('name')
                                <p class="{{ $errText }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="{{ $label }}">{{ __('Email Address') }}</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                autocomplete="username" @class([
                                    $inputBase,
                                    $inputOk => !$errors->has('email'),
                                    $inputErr => $errors->has('email'),
                                ])>
                            @error('email')
                                <p class="{{ $errText }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="{{ $label }}">{{ __('Password') }}</label>
                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                @class([
                                    $inputBase,
                                    $inputOk => !$errors->has('password'),
                                    $inputErr => $errors->has('password'),
                                ])>
                            @error('password')
                                <p class="{{ $errText }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation"
                                class="{{ $label }}">{{ __('Confirm Password') }}</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required
                                autocomplete="new-password" @class([$inputBase, $inputOk])>
                        </div>

                        <button type="submit"
                            class="w-full cursor-pointer rounded-lg bg-emerald-800 px-4 py-2.5 font-semibold text-white shadow-lg shadow-emerald-900/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-700 dark:bg-amber-500 dark:text-emerald-950 dark:shadow-amber-500/20 dark:hover:bg-amber-400">
                            {{ __('Register') }}
                        </button>
                    </form>

                    <p class="mt-5 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Already have an account?') }}
                        <a href="{{ route('login') }}"
                            class="font-medium text-amber-600 hover:underline dark:text-amber-400">{{ __('Log in') }}</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

</x-guest-layout>
