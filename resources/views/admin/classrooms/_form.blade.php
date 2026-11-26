<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="academic_year_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Academic Year') }} <span class="text-rose-500">*</span>
        </label>
        <select
            id="academic_year_id"
            name="academic_year_id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        >
            <option value="">{{ __('Select Academic Year') }}</option>
            @foreach ($academicYears as $year)
                <option value="{{ $year->id }}" @selected((int) old('academic_year_id', $classroom->academic_year_id) === $year->id)>
                    {{ $year->academic_year_name }}@if ($year->is_current) ({{ __('Current') }})@endif
                </option>
            @endforeach
        </select>
        @error('academic_year_id')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="school_class_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('School Class') }} <span class="text-rose-500">*</span>
        </label>
        <select
            id="school_class_id"
            name="school_class_id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        >
            <option value="">{{ __('Select School Class') }}</option>
            @foreach ($schoolClasses as $schoolClass)
                <option value="{{ $schoolClass->id }}" @selected((int) old('school_class_id', $classroom->school_class_id) === $schoolClass->id)>
                    {{ $schoolClass->school_class_name }}
                </option>
            @endforeach
        </select>
        @error('school_class_id')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="shift_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Shift') }} <span class="text-rose-500">*</span>
        </label>
        <select
            id="shift_id"
            name="shift_id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        >
            <option value="">{{ __('Select Shift') }}</option>
            @foreach ($shifts as $shift)
                <option value="{{ $shift->id }}" @selected((int) old('shift_id', $classroom->shift_id) === $shift->id)>
                    {{ $shift->shift_name }}
                </option>
            @endforeach
        </select>
        @error('shift_id')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="section_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Section') }} <span class="text-rose-500">*</span>
        </label>
        <select
            id="section_id"
            name="section_id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        >
            <option value="">{{ __('Select Section') }}</option>
            @foreach ($sections as $section)
                <option value="{{ $section->id }}" @selected((int) old('section_id', $classroom->section_id) === $section->id)>
                    {{ $section->section_name }}
                </option>
            @endforeach
        </select>
        @error('section_id')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="capacity" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ __('Seat Capacity') }} <span class="text-rose-500">*</span>
        </label>
        <input
            type="number"
            id="capacity"
            name="capacity"
            value="{{ old('capacity', $classroom->capacity ?? 60) }}"
            min="1"
            max="500"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Maximum regular students allowed. Only Super Admin can override with a mandatory reason.') }}
        </p>
        @error('capacity')
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center pt-2 sm:pt-6">
        <label class="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $classroom->is_active ?? true))
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
            />
            <span class="text-sm font-medium text-slate-800 dark:text-slate-100">
                {{ __('Active') }}
            </span>
        </label>
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
    <a
        href="{{ route('admin.classrooms.index') }}"
        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
    >
        {{ __('Cancel') }}
    </a>
    <button
        type="submit"
        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
    >
        {{ $submitLabel }}
    </button>
</div>
