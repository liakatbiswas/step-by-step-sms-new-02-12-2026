<x-guest-layout title="Admission Application">
    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div
                class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <div class="text-center">
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">
                            {{ __('Online Admission Application') }}
                        </h1>
                        <p class="mt-2 text-sm text-emerald-600 dark:text-emerald-400">
                            {{ __('Admissions are currently open.') }}
                        </p>
                        <p class="mt-3 text-xs text-slate-500">
                            {{ __('The complete student admission application form will be added in the next step.') }}
                        </p>
                        <div class="mt-5">
                            <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:underline">
                                {{ __('Back to Login') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-guest-layout>
