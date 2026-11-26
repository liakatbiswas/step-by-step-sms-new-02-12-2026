<x-guest-layout title="Admission Status">

    <section class="flex w-full flex-1 items-center justify-center px-4 py-12 sm:py-16">
        <div class="w-full max-w-md">

            <div
                class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl shadow-emerald-900/5 dark:border-white/10 dark:bg-emerald-950">
                <div class="h-1 bg-linear-to-r from-amber-500 via-amber-600 to-emerald-800"></div>

                <div class="p-6 sm:p-8">
                    <div class="text-center">
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">
                            {{ __('The registration period has ended.') }}
                        </h1>
                        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Existing users can still sign in. Contact the school office about an earlier application.') }}
                        </p>

                        <div class="mt-6">
                            <a href="{{ route('login') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                {{ __('Log in') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-guest-layout>
