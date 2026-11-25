<x-guest-layout title="Change Password">
    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">
            <h1 class="text-center text-xl font-semibold text-slate-900 dark:text-white">{{ __('Change your password') }}
            </h1>
            <p class="mt-1 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                {{ __('You must set a new password before continuing.') }}
            </p>

            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        {{ __('Current / Temporary Password') }}
                    </label>
                    <input id="current_password" type="password" name="current_password" required autofocus
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('current_password', 'updatePassword')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        {{ __('New Password') }}
                    </label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('password', 'updatePassword')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        {{ __('Confirm New Password') }}
                    </label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                        autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>

                <button type="submit"
                    class="w-full cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ __('Update Password') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                @csrf
                <button type="submit" class="cursor-pointer text-sm text-slate-500 hover:text-indigo-600">
                    {{ __('Log out') }}
                </button>
            </form>
        </div>
    </section>
</x-guest-layout>
