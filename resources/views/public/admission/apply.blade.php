<x-guest-layout title="Admission Application">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Top Header --}}

        @if (session('error'))
            <div
                class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        @if (!$isOpen)
            @include('public.admission._closed')
        @else
            @include('public.admission._form')
        @endif
    </div>
</x-guest-layout>
