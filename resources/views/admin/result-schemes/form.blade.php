<x-app-layout :title="$resultScheme ? __('Edit Result Scheme') : __('Create Result Scheme')">
    @php
        $initialExams = $exams->mapWithKeys(function ($exam) use ($existingWeights) {
            $oldRow = old("exams.{$exam->id}");
            $enabled = $oldRow !== null
                ? (bool) ($oldRow['enabled'] ?? false)
                : array_key_exists($exam->id, $existingWeights);
            $weight = $oldRow['weight_percent'] ?? ($existingWeights[$exam->id] ?? '');

            return [
                $exam->id => [
                    'enabled' => $enabled,
                    'weight_percent' => $weight,
                ],
            ];
        });
    @endphp

    <div class="mx-auto max-w-3xl space-y-6"
         x-data="{
             examRows: @js($initialExams),
             totalWeight() {
                 let sum = 0;
                 Object.values(this.examRows).forEach(r => {
                     if (r.enabled) sum += (parseFloat(r.weight_percent) || 0);
                 });
                 return Math.round(sum * 100) / 100;
             },
             onToggleExam(id) {
                 const enabledIds = Object.keys(this.examRows).filter(k => this.examRows[k].enabled);
                 if (enabledIds.length === 1 && this.examRows[id].enabled && !this.examRows[id].weight_percent) {
                     this.examRows[id].weight_percent = 100;
                 }
                 if (!this.examRows[id].enabled) {
                     this.examRows[id].weight_percent = '';
                 }
             }
         }">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                {{ $resultScheme ? __('Edit Result Scheme') : __('Create Result Scheme') }}
            </h1>
            <a href="{{ route('admin.result-schemes.index', ['academic_year_id' => $selectedYearId]) }}"
               class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back') }}
            </a>
        </div>

        {{-- Scope selector (reload exams for selected year & class when creating) --}}
        @if (! $resultScheme)
            <form method="GET" action="{{ route('admin.result-schemes.create') }}"
                  class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-900">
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
                        @foreach ($schoolClasses as $class)
                            <option value="{{ $class->id }}" @selected($selectedClassId == $class->id)>{{ $class->school_class_name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        @endif

        <form method="POST"
              action="{{ $resultScheme ? route('admin.result-schemes.update', $resultScheme) : route('admin.result-schemes.store') }}"
              class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @if ($resultScheme) @method('PUT') @endif

            <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
            <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="is_active" value="1">

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Result Name (English)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="scheme_name" value="{{ old('scheme_name', $resultScheme?->scheme_name) }}" required
                           placeholder="e.g. Half-yearly Result 2026 / Annual Result 2026"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('scheme_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Result Name (Bengali)') }}
                    </label>
                    <input type="text" name="scheme_name_bn" value="{{ old('scheme_name_bn', $resultScheme?->scheme_name_bn) }}"
                           placeholder="যেমন: বার্ষিক ফলাফল ২০২৬"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('1st & 2nd Paper Evaluation Mode') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="paper_evaluation_mode" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @foreach ($paperModes as $mode)
                            <option value="{{ $mode->value }}" @selected(old('paper_evaluation_mode', $resultScheme?->paper_evaluation_mode?->value ?? 'separate') === $mode->value)>
                                {{ $mode->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                        <input type="hidden" name="is_annual_result" value="0">
                        <input type="checkbox" name="is_annual_result" value="1"
                               @checked(old('is_annual_result', $resultScheme?->is_annual_result ?? false))
                               class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>{{ __('Mark as Final Annual Result (Used for Promotion)') }}</span>
                    </label>
                </div>
            </div>

            {{-- Included Exams & Weights --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Included Exams & Percentage Weights (Must total 100%)') }} <span class="text-rose-500">*</span>
                    </label>
                    <span class="rounded-md px-2.5 py-0.5 text-xs font-bold"
                          :class="totalWeight() === 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'">
                        {{ __('Total') }}: <span x-text="totalWeight()"></span>%
                    </span>
                </div>

                @if ($exams->isEmpty())
                    <p class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                        {{ __('No active exams found for this class and academic year. Create an exam first.') }}
                    </p>
                @else
                    <div class="space-y-2 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        @foreach ($exams as $exam)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 p-3 dark:border-slate-800">
                                <label class="flex items-center gap-2.5 text-sm font-medium text-slate-900 dark:text-white">
                                    <input type="hidden" name="exams[{{ $exam->id }}][enabled]" value="0">
                                    <input type="checkbox" name="exams[{{ $exam->id }}][enabled]" value="1"
                                           x-model="examRows[{{ $exam->id }}].enabled"
                                           @change="onToggleExam({{ $exam->id }})"
                                           class="size-4 rounded border-slate-300 text-indigo-600">
                                    <span>{{ $exam->displayName() }}</span>
                                    <span class="text-xs font-normal text-slate-500">({{ $exam->exam_type->label() }})</span>
                                </label>

                                <div class="flex items-center gap-4">
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" step="0.5" min="0" max="100"
                                               name="exams[{{ $exam->id }}][weight_percent]"
                                               x-model="examRows[{{ $exam->id }}].weight_percent"
                                               :disabled="!examRows[{{ $exam->id }}].enabled"
                                               placeholder="100"
                                               class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm text-slate-900 disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        <span class="text-xs text-slate-500">%</span>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                        <input type="radio" name="primary_exam_id" value="{{ $exam->id }}"
                                               :disabled="!examRows[{{ $exam->id }}].enabled"
                                               @checked(old('primary_exam_id', $existingPrimaryExamId) == $exam->id)
                                               class="size-3.5 text-indigo-600">
                                        <span>{{ __('Primary') }}</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                @error('exams') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                <a href="{{ route('admin.result-schemes.index', ['academic_year_id' => $selectedYearId]) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ $resultScheme ? __('Update Scheme') : __('Save Scheme') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
