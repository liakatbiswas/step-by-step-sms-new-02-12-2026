@php
    $academicSubject = $academicSubject ?? null;
    $classHasGroupMap = $schoolClasses->mapWithKeys(fn ($c) => [(string) $c->id => (bool) $c->has_group]);
    $initialClassId = (string) old('school_class_id', $academicSubject?->school_class_id ?? ($defaultClassId ?? ''));
@endphp

<div x-data="{
    classMap: @js($classHasGroupMap),
    selectedClassId: @js($initialClassId),
    get hasGroup() {
        return Boolean(this.classMap[this.selectedClassId]);
    }
}">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Academic Year') }} <span class="text-rose-500">*</span>
            </label>
            <select name="academic_year_id" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                @foreach ($academicYears as $year)
                    <option value="{{ $year->id }}"
                        @selected(old('academic_year_id', $academicSubject?->academic_year_id ?? ($defaultYearId ?? null)) == $year->id)>
                        {{ $year->academic_year_name }}
                    </option>
                @endforeach
            </select>
            @error('academic_year_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Class') }} <span class="text-rose-500">*</span>
            </label>
            <select name="school_class_id" x-model="selectedClassId" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <option value="">{{ __('Select Class') }}</option>
                @foreach ($schoolClasses as $class)
                    <option value="{{ $class->id }}" @selected($initialClassId === (string) $class->id)>
                        {{ $class->school_class_name }}
                    </option>
                @endforeach
            </select>
            @error('school_class_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Subject') }} <span class="text-rose-500">*</span>
            </label>
            <select name="subject_id" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <option value="">{{ __('Select Subject') }}</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}"
                        @selected(old('subject_id', $academicSubject?->subject_id) == $subject->id)>
                        [{{ $subject->subject_code }}] {{ $subject->subject_name }}
                        @if ($subject->subject_name_bn) ({{ $subject->subject_name_bn }}) @endif
                    </option>
                @endforeach
            </select>
            @error('subject_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Group Scope') }}
            </label>
            <select name="academic_group" :disabled="!hasGroup"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 disabled:cursor-not-allowed disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/50">
                <option value="">{{ __('Common (All Groups)') }}</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->value }}"
                        @selected(old('academic_group', $academicSubject?->academic_group?->value) === $group->value)>
                        {{ $group->label() }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Leave as Common for shared subjects (e.g., Bangla, English, Math). Group applies only to Classes 9–10.') }}
            </p>
            @error('academic_group')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Sort Order') }}
            </label>
            <input type="number" min="0" max="9999" name="sort_order"
                   value="{{ old('sort_order', $academicSubject?->sort_order ?? 0) }}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            @error('sort_order')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-5 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/40">
        <div class="flex items-start gap-2.5">
            <input type="hidden" name="is_compulsory" value="0">
            <input type="checkbox" id="is_compulsory" name="is_compulsory" value="1"
                   @checked(old('is_compulsory', $academicSubject?->is_compulsory ?? true))
                   class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="is_compulsory" class="text-sm text-slate-700 dark:text-slate-300">
                <span class="font-medium">{{ __('Compulsory Subject') }}</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Required for students in this class/group.') }}
                </span>
            </label>
        </div>
        @error('is_compulsory')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror

        <div class="flex items-start gap-2.5" x-show="hasGroup">
            <input type="hidden" name="is_fourth_subject_eligible" value="0">
            <input type="checkbox" id="is_fourth_subject_eligible" name="is_fourth_subject_eligible" value="1"
                   :disabled="!hasGroup"
                   @checked(old('is_fourth_subject_eligible', $academicSubject?->is_fourth_subject_eligible ?? false))
                   class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="is_fourth_subject_eligible" class="text-sm text-slate-700 dark:text-slate-300">
                <span class="font-medium">{{ __('Fourth Subject Eligible (Classes 9–10)') }}</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Students in this class/group can select this subject as their optional 4th subject.') }}
                </span>
            </label>
        </div>
        @error('is_fourth_subject_eligible')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror

        <div class="flex items-center gap-2.5 pt-1">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="as_is_active" name="is_active" value="1"
                   @checked(old('is_active', $academicSubject?->is_active ?? true))
                   class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="as_is_active" class="text-sm font-medium text-slate-700 dark:text-slate-300">
                {{ __('Active') }}
            </label>
        </div>
    </div>
</div>
