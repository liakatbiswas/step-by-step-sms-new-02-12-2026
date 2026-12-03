<x-app-layout :title="$studentResult->student->student_name_en . ' — ' . __('Result')">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Student Result Detail') }}</h1>
            <a href="{{ route('admin.results.show', $resultPublication) }}"
               class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Merit List') }}
            </a>
            @can('results.correct-published')
                @if ($resultPublication->status === \App\Enums\ResultPublicationStatus::Published || $resultPublication->correctionLogs()->exists())
                    <a
                        href="{{ route('admin.results.correct.edit', [$resultPublication, $studentResult]) }}"
                        class="inline-flex items-center rounded-lg bg-amber-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-amber-700"
                    >
                        {{ __('Correct Published Marks') }}
                    </a>
                @endif
            @endcan
        </div>

        @include('results._result-detail-card', ['studentResult' => $studentResult])
    </div>
</x-app-layout>
