<x-app-layout :title="__('Parents Information')" :crumbs="['Students' => route('admin.students.index'), 'Parents Information' => null]">
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('admin.students.show', $student) }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                ← {{ __('Back to Student Profile') }}
            </a>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $student->student_id }} — {{ $student->student_name_en }} ({{ $student->student_name_bn }})
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('admin.students.parents.update', $student) }}"
            enctype="multipart/form-data"
            class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            @csrf
            @method('PUT')

            @include('partials.parent-fields', ['record' => $parents])

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <a href="{{ route('admin.students.show', $student) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">
                    {{ __('Save Parents Information') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
