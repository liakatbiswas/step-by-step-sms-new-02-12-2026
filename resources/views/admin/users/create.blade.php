<x-app-layout title="Create User">
    <div class="mx-auto max-w-3xl">
        <div class="mb-5 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-white">{{ __('Create Administrative User') }}
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Create an Admin, Teacher, Clerk, or Staff account.') }}
                </p>
            </div>
            <a href="{{ route('admin.users.index') }}"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                {{ __('Back to Users') }}
            </a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                @include('admin.users._form')

                <div class="mt-6 flex justify-end gap-2">
                    <a href="{{ route('admin.users.index') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        {{ __('Create Account') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
