<x-app-layout title="Temporary Password">
    <div class="mx-auto max-w-xl">
        <div
            class="rounded-xl border border-amber-300 bg-white p-6 shadow-xs dark:border-amber-500/40 dark:bg-slate-900">
            <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $heading }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Share this temporary password privately with the user. It is shown only once and cannot be retrieved again.') }}
            </p>

            <dl class="mt-5 space-y-3 rounded-lg bg-slate-50 p-4 text-sm dark:bg-slate-800/60">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Name') }}</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">{{ $user->name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Email') }}</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">{{ $user->email }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Expires At (Bangladesh Time)') }}</dt>
                    <dd class="font-medium text-amber-700 dark:text-amber-400">
                        {{ $user->temporary_password_expires_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                    </dd>
                </div>
            </dl>

            <div class="mt-4" x-data="{ copied: false }">
                <label
                    class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Temporary Password') }}
                </label>
                <div class="flex items-center gap-2">
                    <code
                        class="flex-1 select-all rounded-lg border border-slate-200 bg-slate-100 px-3 py-2.5 font-mono text-base font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ $temporaryPassword }}</code>
                    <button type="button"
                        @click="navigator.clipboard?.writeText(@js($temporaryPassword)); copied = true; setTimeout(() => copied = false, 2000)"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-3.5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                        <span x-show="!copied">{{ __('Copy') }}</span>
                        <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                    </button>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <a href="{{ route('admin.users.index') }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    {{ __('Done, Back to Users') }}
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
