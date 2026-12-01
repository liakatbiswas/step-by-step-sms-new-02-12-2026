<x-app-layout :title="__('Create Exam')">
    @php
        $initialClassIds = old('school_class_ids')
            ? array_map('intval', (array) old('school_class_ids'))
            : ($defaultClassId ? [(int) $defaultClassId] : $schoolClasses->pluck('id')->map(fn ($id) => (int) $id)->all());
    @endphp

    <div class="mx-auto max-w-3xl space-y-6"
         x-data="{
             yearMap: @js($yearNumberMap),
             templates: @js($typeTemplates),
             existingSingle: @js($existingSingleExams),
             classes: @js($classMeta),
             yearId: @js((string) old('academic_year_id', $defaultYearId)),
             examType: @js((string) old('exam_type', \App\Enums\ExamType::HalfYearly->value)),
             examNameEn: @js((string) old('exam_name', '')),
             examNameBn: @js((string) old('exam_name_bn', '')),
             selectedClasses: @js($initialClassIds),
             toBnDigits(str) {
                 const map = { '0':'০','1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬','7':'৭','8':'৮','9':'৯' };
                 return String(str).replace(/[0-9]/g, d => map[d]);
             },
             isClassTenOnly() {
                 return Boolean(this.templates[this.examType]?.class_ten_only);
             },
             isAlreadyCreated(classId) {
                 const byYear = this.existingSingle[this.yearId];
                 if (!byYear || !byYear[this.examType]) return false;
                 return byYear[this.examType].includes(Number(classId));
             },
             isClassDisabled(cls) {
                 if (this.isClassTenOnly() && cls.numeric_value !== 10) return true;
                 return this.isAlreadyCreated(cls.id);
             },
             applyAutoFill(forceNames = true) {
                 const year = this.yearMap[this.yearId] || '';
                 const tpl = this.templates[this.examType];
                 if (tpl && forceNames) {
                     this.examNameEn = tpl.en.replace('{year}', year);
                     this.examNameBn = tpl.bn.replace('{year_bn}', this.toBnDigits(year));
                 }

                 if (this.isClassTenOnly()) {
                     const classTen = this.classes.find(c => c.numeric_value === 10);
                     this.selectedClasses = (classTen && !this.isAlreadyCreated(classTen.id)) ? [classTen.id] : [];
                 } else {
                     this.selectedClasses = this.selectedClasses.filter(id => {
                         const cls = this.classes.find(c => c.id === Number(id));
                         return cls && !this.isClassDisabled(cls);
                     });
                 }
             },
             selectAllEligible() {
                 this.selectedClasses = this.classes
                     .filter(c => !this.isClassDisabled(c))
                     .map(c => c.id);
             },
             clearAllClasses() {
                 this.selectedClasses = [];
             },
             init() {
                 if (!this.examNameEn) {
                     this.applyAutoFill(true);
                 } else {
                     this.applyAutoFill(false);
                 }
             }
         }">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Create Exam') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Pick the year, exam type, and classes — exam names fill in automatically.') }}
                </p>
            </div>
            <a href="{{ route('admin.exams.index') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to Exams') }}
            </a>
        </div>

        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.exams.store') }}"
              class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Academic Year') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="academic_year_id" x-model="yearId" @change="applyAutoFill(true)" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}">{{ $year->academic_year_name }}</option>
                        @endforeach
                    </select>
                    @error('academic_year_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Exam Type') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="exam_type" x-model="examType" @change="applyAutoFill(true)" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @foreach ($examTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('exam_type')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Multi-Class Checkboxes --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Select Classes') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-3 text-xs">
                        <button type="button" @click="selectAllEligible()" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                            {{ __('Select All') }}
                        </button>
                        <button type="button" @click="clearAllClasses()" class="text-slate-500 hover:underline dark:text-slate-400">
                            {{ __('Clear') }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    <template x-for="cls in classes" :key="cls.id">
                        <label class="flex items-center justify-between rounded-lg border px-3 py-2.5 text-sm transition"
                               :class="isClassDisabled(cls)
                                   ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-400 dark:border-slate-800 dark:bg-slate-800/40'
                                   : 'cursor-pointer border-slate-300 hover:border-indigo-400 dark:border-slate-700 dark:text-slate-200'">
                            <span class="flex items-center gap-2">
                                <input type="checkbox"
                                       name="school_class_ids[]"
                                       :value="cls.id"
                                       x-model.number="selectedClasses"
                                       :disabled="isClassDisabled(cls)"
                                       class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="font-medium" x-text="cls.name"></span>
                            </span>
                            <span x-show="isAlreadyCreated(cls.id)"
                                  class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                {{ __('Created') }}
                            </span>
                        </label>
                    </template>
                </div>

                @error('school_class_ids')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('school_class_ids.*')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Auto-filled Editable Names --}}
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Exam Name (English)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="exam_name" x-model="examNameEn" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Auto-filled for marksheets. Edit if creating Class Test 2, Model Test 2, etc.') }}
                    </p>
                    @error('exam_name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Exam Name (Bengali)') }}
                    </label>
                    <input type="text" name="exam_name_bn" x-model="examNameBn"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('exam_name_bn')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Optional Dates --}}
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('Start Date (Optional)') }}
                    </label>
                    <input type="date" name="start_date" value="{{ old('start_date') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('start_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ __('End Date (Optional)') }}
                    </label>
                    <input type="date" name="end_date" value="{{ old('end_date') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('end_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                <a href="{{ route('admin.exams.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ __('Create Exam(s)') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
