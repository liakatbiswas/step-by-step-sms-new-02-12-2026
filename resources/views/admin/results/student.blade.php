<x-app-layout :title="$studentResult->student->name_en . ' — ' . __('Result')">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Student Result Detail') }}</h1>
            <a href="{{ route('admin.results.show', $resultPublication) }}"
               class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Merit List') }}
            </a>
        </div>

        @include('results._result-detail-card', ['studentResult' => $studentResult])
    </div>
</x-app-layout>
