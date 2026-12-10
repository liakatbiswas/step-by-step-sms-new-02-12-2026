<x-app-layout :title="__('Edit Notice')" :crumbs="['Notices' => route('admin.notices.index'), __('Edit Notice') => null]">
    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Edit Notice') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Update the announcement shown on the public notice board.') }}
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.notices.update', $notice) }}" enctype="multipart/form-data"
              class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @method('PUT')
            @include('admin.notices._form', ['notice' => $notice])
            <div class="mt-6 flex justify-end gap-2">
                <a href="{{ route('admin.notices.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">{{ __('Cancel') }}</a>
                <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
