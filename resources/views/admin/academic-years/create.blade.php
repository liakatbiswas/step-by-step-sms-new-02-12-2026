<x-app-layout :title="__('Add Academic Year')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Add Academic Year') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Create a new academic year for the school.') }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('admin.academic-years.store') }}">
                @csrf
                @include('admin.academic-years._form', [
                    'submitLabel' => __('Create Academic Year'),
                ])
            </form>
        </div>
    </div>
</x-app-layout>
