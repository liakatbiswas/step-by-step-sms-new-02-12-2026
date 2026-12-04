<x-app-layout :title="__('Result Schemes & Publications')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Result Schemes & Publications') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Define single-exam or weighted annual calculation schemes, generate results, and publish.') }}
                </p>
            </div>
            @can('results.scheme.manage')
                <a href="{{ route('admin.result-schemes.create', array_filter(['academic_year_id' => $selectedYearId, 'school_class_id' => $selectedClassId])) }}"
                   class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + {{ __('Create Result Scheme') }}
                </a>
            @endcan
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                {{ session('error') ?: $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.result-schemes.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Year') }}</label>
                <select name="academic_year_id" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>{{ $year->academic_year_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Class') }}</label>
                <select name="school_class_id" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">{{ __('All Classes') }}</option>
                    @foreach ($schoolClasses as $class)
                        <option value="{{ $class->id }}" @selected($selectedClassId == $class->id)>{{ $class->school_class_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <a href="{{ route('admin.result-schemes.index') }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Scheme & Class') }}</th>
                            <th class="px-4 py-3">{{ __('Exams & Weights') }}</th>
                            <th class="px-4 py-3">{{ __('Paper Mode') }}</th>
                            <th class="px-4 py-3">{{ __('Publication') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($schemes as $scheme)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">
                                        {{ $scheme->displayName() }}
                                        @if ($scheme->is_annual_result)
                                            <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                                {{ __('Annual') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $scheme->schoolClass->school_class_name }} · {{ $scheme->academicYear->academic_year_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    @foreach ($scheme->schemeExams as $se)
                                        <div>
                                            {{ $se->exam->displayName() }} — <span class="font-semibold">{{ \App\Models\ExamSubject::formatMark($se->weight_percent) }}%</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $scheme->paper_evaluation_mode === \App\Enums\PaperEvaluationMode::Combined ? __('Combined') : __('Separate') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($scheme->publication)
                                        <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $scheme->publication->status->badgeClasses() }}">
                                            {{ $scheme->publication->status->label() }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('Not Calculated') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        @if ($scheme->publication)
                                            <a href="{{ route('admin.results.show', $scheme->publication) }}"
                                               class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                                {{ __('Merit & Results') }}
                                            </a>
                                        @endif
                                        @if (! $scheme->publication?->isPublished())
                                            <form method="POST" action="{{ route('admin.result-schemes.calculate', $scheme) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                                    {{ $scheme->publication ? __('Recalculate') : __('Calculate') }}
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.result-schemes.edit', $scheme) }}"
                                               class="text-xs text-indigo-600 hover:underline dark:text-indigo-400">
                                                {{ __('Edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('admin.result-schemes.destroy', $scheme) }}"
                                                  onsubmit="return confirm('{{ __('Delete this result scheme?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-rose-600 hover:underline dark:text-rose-400">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                    {{ __('No result schemes created yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
