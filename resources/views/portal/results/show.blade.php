<x-app-layout :title="$studentResult->publication->resultScheme->displayName()">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Published Result') }}</h1>
            <a href="{{ $backUrl }}" class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Results') }}
            </a>
        </div>

        @include('results._result-detail-card', ['studentResult' => $studentResult])
    </div>
</x-app-layout>
