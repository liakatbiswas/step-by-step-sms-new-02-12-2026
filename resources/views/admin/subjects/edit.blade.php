<x-app-layout :title="__('Edit Subject')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Edit Subject') }}</h1>
            <a href="{{ route('admin.subjects.index') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Subject Catalog') }}
            </a>
        </div>

        <form method="POST" action="{{ route('admin.subjects.update', $subject) }}"
              class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @method('PUT')
            @include('admin.subjects._form', ['subject' => $subject])

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('admin.subjects.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ __('Update Subject') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
