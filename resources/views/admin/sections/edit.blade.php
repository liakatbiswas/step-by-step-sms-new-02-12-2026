<x-app-layout :title="__('Edit Section')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">
                {{ __('Edit Section') }}: {{ $section->section_name }}
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Update the details of this section.') }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('admin.sections.update', $section) }}">
                @csrf
                @method('PUT')
                @include('admin.sections._form', [
                    'submitLabel' => __('Update Section'),
                ])
            </form>
        </div>
    </div>
</x-app-layout>
