<x-app-layout :title="__('Configure Exam Subjects')">
    @php
        $initialRows = $academicSubjects->mapWithKeys(function ($as) use ($configuredSubjects, $exam) {
            $existing = $configuredSubjects->get($as->id);
            $oldRow = old("subjects.{$as->id}");

            return [
                $as->id => [
                    'enabled' => $oldRow !== null
                        ? (bool) ($oldRow['enabled'] ?? false)
                        : (bool) $existing,
                    'written_full_marks' => $oldRow['written_full_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->written_full_marks) : '70'),
                    'written_pass_marks' => $oldRow['written_pass_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->written_pass_marks) : '23'),
                    'mcq_full_marks' => $oldRow['mcq_full_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->mcq_full_marks) : '30'),
                    'mcq_pass_marks' => $oldRow['mcq_pass_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->mcq_pass_marks) : '10'),
                    'practical_full_marks' => $oldRow['practical_full_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->practical_full_marks) : '0'),
                    'practical_pass_marks' => $oldRow['practical_pass_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->practical_pass_marks) : '0'),
                    'total_pass_marks' => $oldRow['total_pass_marks'] ?? ($existing ? \App\Models\ExamSubject::formatMark($existing->total_pass_marks) : '33'),
                    'require_component_pass' => $oldRow !== null
                        ? (bool) ($oldRow['require_component_pass'] ?? false)
                        : ($existing ? (bool) $existing->require_component_pass : (bool) $exam->schoolClass->has_group),
                ],
            ];
        });

        $subjectCodes = $academicSubjects->mapWithKeys(fn ($as) => [$as->id => (string) $as->subject->subject_code]);
    @endphp

    <div class="space-y-6"
         x-data="{
             rows: @js($initialRows),
             subjectCodes: @js($subjectCodes),
             isClassTest: @js($exam->exam_type === \App\Enums\ExamType::ClassTest),
             hasGroup: @js((bool) $exam->schoolClass->has_group),
             rowTotalFull(id) {
                 const r = this.rows[id];
                 if (!r) return 0;
                 const sum = (parseFloat(r.written_full_marks) || 0)
                     + (parseFloat(r.mcq_full_marks) || 0)
                     + (parseFloat(r.practical_full_marks) || 0);
                 return Math.round(sum * 100) / 100;
             },
             applyPreset(id, preset) {
                 const r = this.rows[id];
                 if (!r || !preset) return;
                 r.enabled = true;
                 if (preset === 'w70_m30') {
                     r.written_full_marks = 70; r.written_pass_marks = 23;
                     r.mcq_full_marks = 30; r.mcq_pass_marks = 10;
                     r.practical_full_marks = 0; r.practical_pass_marks = 0;
                     r.total_pass_marks = 33; r.require_component_pass = this.hasGroup;
                 } else if (preset === 'w50_m25_p25') {
                     r.written_full_marks = 50; r.written_pass_marks = 17;
                     r.mcq_full_marks = 25; r.mcq_pass_marks = 8;
                     r.practical_full_marks = 25; r.practical_pass_marks = 8;
                     r.total_pass_marks = 33; r.require_component_pass = this.hasGroup;
                 } else if (preset === 'w100') {
                     r.written_full_marks = 100; r.written_pass_marks = 33;
                     r.mcq_full_marks = 0; r.mcq_pass_marks = 0;
                     r.practical_full_marks = 0; r.practical_pass_marks = 0;
                     r.total_pass_marks = 33; r.require_component_pass = false;
                 } else if (preset === 'm25_p25') {
                     r.written_full_marks = 0; r.written_pass_marks = 0;
                     r.mcq_full_marks = 25; r.mcq_pass_marks = 8;
                     r.practical_full_marks = 25; r.practical_pass_marks = 8;
                     r.total_pass_marks = 17; r.require_component_pass = this.hasGroup;
                 } else if (preset === 'ct20') {
                     r.written_full_marks = 20; r.written_pass_marks = 7;
                     r.mcq_full_marks = 0; r.mcq_pass_marks = 0;
                     r.practical_full_marks = 0; r.practical_pass_marks = 0;
                     r.total_pass_marks = 7; r.require_component_pass = false;
                 }
             },
             applySmartDefaults() {
                 const practicalCodes = ['136', '137', '138', '126', '134', '151'];
                 const writtenOnlyCodes = ['102', '107', '108'];
                 Object.keys(this.rows).forEach(id => {
                     if (this.isClassTest) {
                         this.applyPreset(id, 'ct20');
                         return;
                     }
                     const code = this.subjectCodes[id] || '';
                     if (code === '154') {
                         this.applyPreset(id, 'm25_p25');
                     } else if (practicalCodes.includes(code)) {
                         this.applyPreset(id, 'w50_m25_p25');
                     } else if (writtenOnlyCodes.includes(code)) {
                         this.applyPreset(id, 'w100');
                     } else {
                         this.applyPreset(id, 'w70_m30');
                     }
                 });
             },
             toggleAll(state) {
                 Object.keys(this.rows).forEach(id => {
                     this.rows[id].enabled = state;
                 });
             }
         }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $exam->displayName() }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $exam->schoolClass->school_class_name }} · {{ $exam->academicYear->academic_year_name }} · {{ $exam->exam_type->label() }}
                </p>
            </div>
            <a href="{{ route('admin.exams.index', ['academic_year_id' => $exam->academic_year_id, 'school_class_id' => $exam->school_class_id]) }}"
               class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                ← {{ __('Back to Exams') }}
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1-Click Copy from Previous Exam Bar --}}
        @if ($copyableExams->isNotEmpty())
            <form method="POST" action="{{ route('admin.exams.subjects.copy', $exam) }}"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50/60 p-4 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                @csrf
                <div class="text-sm font-medium text-indigo-900 dark:text-indigo-200">
                    {{ __('Quick Setup: Copy marks & pass rules from an existing exam of this class') }}
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select name="source_exam_id" required
                            class="rounded-lg border border-indigo-300 bg-white px-3 py-1.5 text-sm text-slate-900 dark:border-indigo-800 dark:bg-slate-900 dark:text-white">
                        <option value="">{{ __('Select exam to copy from...') }}</option>
                        @foreach ($copyableExams as $source)
                            <option value="{{ $source->id }}">
                                {{ $source->displayName() }} ({{ $source->academicYear->academic_year_name }} · {{ $source->exam_subjects_count }} {{ __('Subjects') }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Copy Setup') }}
                    </button>
                </div>
            </form>
        @endif

        @if ($academicSubjects->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                {{ __('No active academic subjects are configured for this class and academic year. Please configure Academic Subjects first.') }}
            </div>
        @else
            <form method="POST" action="{{ route('admin.exams.subjects.update', $exam) }}"
                  class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                @csrf
                @method('PUT')

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="applySmartDefaults()"
                                class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                            {{ __('Apply NCTB Defaults') }}
                        </button>
                        <button type="button" @click="toggleAll(true)"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            {{ __('Include All') }}
                        </button>
                        <button type="button" @click="toggleAll(false)"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            {{ __('Uncheck All') }}
                        </button>
                    </div>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Save Exam Subjects') }}
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-3 py-3">{{ __('Include') }}</th>
                                <th class="px-3 py-3">{{ __('Subject') }}</th>
                                <th class="px-3 py-3">{{ __('Preset') }}</th>
                                <th class="px-3 py-3">{{ __('Written (Full / Pass)') }}</th>
                                <th class="px-3 py-3">{{ __('MCQ (Full / Pass)') }}</th>
                                <th class="px-3 py-3">{{ __('Practical (Full / Pass)') }}</th>
                                <th class="px-3 py-3">{{ __('Total (Full / Pass)') }}</th>
                                <th class="px-3 py-3">{{ __('Separate Pass') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($academicSubjects as $as)
                                <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                    :class="{ 'opacity-50': !rows[{{ $as->id }}].enabled }">
                                    <td class="px-3 py-3">
                                        <input type="hidden" name="subjects[{{ $as->id }}][enabled]" value="0">
                                        <input type="checkbox" name="subjects[{{ $as->id }}][enabled]" value="1"
                                               x-model="rows[{{ $as->id }}].enabled"
                                               class="mt-1 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    </td>
                                    <td class="min-w-44 px-3 py-3">
                                        <div class="text-sm font-medium text-slate-900 dark:text-white">
                                            <span class="font-mono text-xs text-slate-500">{{ $as->subject->subject_code }}</span>
                                            {{ $as->subject->displayName() }}
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $as->groupLabel() }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <select @change="applyPreset({{ $as->id }}, $event.target.value); $event.target.value = ''"
                                                class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            <option value="">{{ __('Apply...') }}</option>
                                            <option value="w70_m30">70+30 (100)</option>
                                            <option value="w50_m25_p25">50+25+25 (100)</option>
                                            <option value="w100">Written 100</option>
                                            <option value="m25_p25">ICT 25+25 (50)</option>
                                            <option value="ct20">Class Test 20</option>
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="flex items-center gap-1">
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][written_full_marks]"
                                                   x-model="rows[{{ $as->id }}].written_full_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            <span>/</span>
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][written_pass_marks]"
                                                   x-model="rows[{{ $as->id }}].written_pass_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="flex items-center gap-1">
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][mcq_full_marks]"
                                                   x-model="rows[{{ $as->id }}].mcq_full_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            <span>/</span>
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][mcq_pass_marks]"
                                                   x-model="rows[{{ $as->id }}].mcq_pass_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="flex items-center gap-1">
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][practical_full_marks]"
                                                   x-model="rows[{{ $as->id }}].practical_full_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            <span>/</span>
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][practical_pass_marks]"
                                                   x-model="rows[{{ $as->id }}].practical_pass_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-block w-12 rounded bg-slate-100 px-2 py-1 text-center font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-200"
                                                  x-text="rowTotalFull({{ $as->id }})"></span>
                                            <span>/</span>
                                            <input type="number" step="0.5" min="0" max="500"
                                                   name="subjects[{{ $as->id }}][total_pass_marks]"
                                                   x-model="rows[{{ $as->id }}].total_pass_marks"
                                                   class="w-16 rounded border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <label class="inline-flex cursor-pointer items-center gap-1.5">
                                            <input type="hidden" name="subjects[{{ $as->id }}][require_component_pass]" value="0">
                                            <input type="checkbox" name="subjects[{{ $as->id }}][require_component_pass]" value="1"
                                                   x-model="rows[{{ $as->id }}].require_component_pass"
                                                   class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="text-xs text-slate-600 dark:text-slate-300">{{ __('Required') }}</span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Save Exam Subjects') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
