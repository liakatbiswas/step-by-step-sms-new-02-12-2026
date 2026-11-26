<x-app-layout :title="__('Edit Classroom')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">
                {{ __('Edit Classroom') }}: {{ $classroom->displayLabel() }}
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Update the allocation or seat capacity of this classroom.') }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('admin.classrooms.update', $classroom) }}">
                @csrf
                @method('PUT')
                @include('admin.classrooms._form', [
                    'submitLabel' => __('Update Classroom'),
                ])
            </form>
        </div>
    </div>
</x-app-layout>
