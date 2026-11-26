<x-app-layout title="Admission Settings">
    <div class="mx-auto max-w-2xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-slate-800 dark:text-white">{{ __('Public Admission Settings') }}</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Control whether new students can submit public admission applications. All deadlines use Bangladesh time (Asia/Dhaka).') }}
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        {{-- Live status card --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ __('Current Public Status') }}</p>
                    <div class="mt-1.5 flex items-center gap-2">
                        @if ($isOpenNow)
                            <span class="rounded-md bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                {{ __('Open for Applications') }}
                            </span>
                        @else
                            <span class="rounded-md bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                {{ __('Closed') }}
                            </span>
                        @endif

                        @if ($settings->is_on && $settings->hasExpired())
                            <span class="text-xs text-amber-600 dark:text-amber-400">
                                ({{ __('Switch is ON, but the deadline has passed') }})
                            </span>
                        @endif
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ __('Current Bangladesh time') }}: {{ $dhakaNow->format('d M Y, h:i A') }} (Asia/Dhaka)
                    </p>
                </div>

                {{-- Explicit boolean ON/OFF toggle --}}
                <form method="POST" action="{{ route('admin.settings.admission.toggle') }}">
                    @csrf
                    <input type="hidden" name="is_on" value="{{ $settings->is_on ? 0 : 1 }}">
                    <button type="submit"
                        class="cursor-pointer rounded-lg px-4 py-2 text-sm font-medium text-white transition {{ $settings->is_on ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                        {{ $settings->is_on ? __('Turn OFF Admissions') : __('Turn ON Admissions') }}
                    </button>
                </form>
            </div>
        </div>

        {{-- Deadline form --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-white">{{ __('Application Deadline (Bangladesh Time)') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('One shared deadline applies to all classes. Leave blank to keep open until manually turned off.') }}
            </p>

            <form method="POST" action="{{ route('admin.settings.admission.deadline') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="deadline" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Deadline Date & Time (Asia/Dhaka)') }}
                    </label>
                    <input id="deadline" type="datetime-local" name="deadline"
                        value="{{ old('deadline', $settings->deadline?->timezone('Asia/Dhaka')->format('Y-m-d\TH:i')) }}"
                        class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('deadline')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        {{ __('Save Deadline') }}
                    </button>

                    @if ($settings->deadline)
                        <button type="submit" name="deadline" value=""
                            class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                            {{ __('Clear Deadline') }}
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
