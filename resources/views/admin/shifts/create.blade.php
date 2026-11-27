<x-app-layout :title="__('Add Shift')" :crumbs="['Shifts' => route('admin.shifts.index'), 'Add Shift' => null]">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Create a new shift for the school.') }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('admin.shifts.store') }}">
                @csrf
                @include('admin.shifts._form', [
                    'submitLabel' => __('Create Shift'),
                ])
            </form>
        </div>
    </div>
</x-app-layout>
