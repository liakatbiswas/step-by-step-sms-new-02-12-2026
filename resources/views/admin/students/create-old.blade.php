<x-app-layout :title="__('Add Old Student')" :crumbs="['Students' => route('admin.students.index'), 'Add Old Student' => null]">
    @php
        $classCodes = $schoolClasses->mapWithKeys(fn ($c) => [$c->id => $c->studentIdClassCode()]);
        $classroomMeta = $classrooms->mapWithKeys(fn ($c) => [
            $c->id => [
                'used' => $c->active_enrollments_count,
                'capacity' => $c->capacity,
                'full' => $c->active_enrollments_count >= $c->capacity,
                'has_group' => (bool) $c->schoolClass?->has_group,
            ],
        ]);
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('admin.students.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                ← {{ __('Back to Students') }}
            </a>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Verify official school admission records before assigning an admission serial and creating a student account. Do not guess admission year or class.') }}
            </p>
        </div>

        {{-- Step 1: Check Existing Student Record --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('1. Check Existing Student Record First') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Search by Student ID, name, or birth registration number to make sure this student is not already registered.') }}
            </p>

            <form method="GET" action="{{ route('admin.students.old.create') }}" class="mt-3 flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="check_query"
                    value="{{ $checkQuery }}"
                    placeholder="{{ __('Student ID, Name, or Birth Reg No...') }}"
                    class="w-full max-w-md rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <button
                    type="submit"
                    class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700"
                >
                    {{ __('Check Records') }}
                </button>
            </form>

            @if ($checkQuery !== '')
                @if ($existingMatches->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-200">
                        <p class="font-bold">{{ __('Matching Student Record(s) Found') }}:</p>
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($existingMatches as $match)
                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white/80 px-3 py-2 dark:bg-slate-900/70">
                                    <span>
                                        <strong class="font-mono text-indigo-700 dark:text-indigo-300">{{ $match->student_id }}</strong> —
                                        {{ $match->student_name_en }} ({{ $match->student_name_bn }})
                                    </span>
                                    @can('students.view')
                                        <a href="{{ route('admin.students.show', $match) }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                            {{ __('Open Profile') }} →
                                        </a>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-300">
                        {{ __('No matching student record found. You may proceed to add this old student below.') }}
                    </div>
                @endif
            @endif
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('admin.students.old.store') }}"
            enctype="multipart/form-data"
            x-data="{
                admissionYear: '{{ old('admission_year', '') }}',
                admissionClassId: '{{ old('admission_school_class_id', '') }}',
                admissionSerial: '{{ old('admission_serial', '') }}',
                classCodes: @js($classCodes),
                classroomId: '{{ old('classroom_id', '') }}',
                classroomMeta: @js($classroomMeta),
                overrideCapacity: @js((bool) old('override_capacity', false)),
                sameAddress: @js((bool) old('same_as_present_address', false)),
                presentAddress: @js(old('present_address', '')),
                permanentAddress: @js(old('permanent_address', '')),
                get previewStudentId() {
                    const y = String(this.admissionYear || '').trim();
                    const code = this.classCodes[this.admissionClassId] || '';
                    const s = Number(this.admissionSerial);
                    if (!/^\d{4}$/.test(y) || !code || !Number.isInteger(s) || s < 1 || s > 99999) {
                        return 'NGHSYYYYGGSSSSS';
                    }
                    return 'NGHS' + y + code + String(s).padStart(5, '0');
                },
                get selectedClassroom() {
                    return this.classroomMeta[this.classroomId] || { used: 0, capacity: 0, full: false, has_group: false };
                },
                syncAddress() {
                    if (this.sameAddress) {
                        this.permanentAddress = this.presentAddress;
                    }
                }
            }"
            class="space-y-6"
        >
            @csrf

            {{-- Section 2: Permanent Student ID (Manual Serial from School Register) --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-5 flex flex-col justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-800 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('2. Original Admission Record & Permanent Student ID') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Enter the student\'s actual admission year, class at admission, and manual serial from the school register.') }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-right dark:border-indigo-800/60 dark:bg-indigo-950/30">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">{{ __('Student ID Preview') }}</p>
                        <p class="font-mono text-base font-bold text-slate-900 dark:text-white" x-text="previewStudentId"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="admission_year" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Actual Admission Year') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="admission_year"
                            name="admission_year"
                            x-model="admissionYear"
                            placeholder="2024"
                            min="1990"
                            max="{{ now('Asia/Dhaka')->year }}"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    </div>

                    <div>
                        <label for="admission_school_class_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Class at Admission') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="admission_school_class_id"
                            name="admission_school_class_id"
                            x-model="admissionClassId"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">{{ __('Select School Class') }}</option>
                            @foreach ($schoolClasses as $schoolClass)
                                <option value="{{ $schoolClass->id }}">
                                    {{ $schoolClass->school_class_name }} ({{ $schoolClass->studentIdClassCode() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="admission_serial" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Admission Serial') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="admission_serial"
                            name="admission_serial"
                            x-model="admissionSerial"
                            placeholder="1"
                            min="1"
                            max="99999"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('Not the Class Roll. Must be unique for this admission year & class.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Section 3: Current Academic Allocation --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">{{ __('3. Current Academic Allocation') }}</h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="classroom_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Current Classroom') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="classroom_id"
                            name="classroom_id"
                            x-model="classroomId"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">{{ __('Select Classroom') }}</option>
                            @foreach ($classrooms as $classroom)
                                @php $isFull = $classroom->active_enrollments_count >= $classroom->capacity; @endphp
                                <option value="{{ $classroom->id }}">
                                    {{ $classroom->academicYear?->academic_year_name }} —
                                    {{ $classroom->schoolClass?->school_class_name }} —
                                    {{ $classroom->shift?->shift_name }} —
                                    {{ __('Section') }} {{ $classroom->section?->section_name }}
                                    ({{ $classroom->active_enrollments_count }}/{{ $classroom->capacity }}{{ $isFull ? ' — '.__('FULL') : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="selectedClassroom.full" x-cloak class="sm:col-span-2 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-950/30">
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-300">
                            {{ __('Seat Capacity Full') }} (<span x-text="selectedClassroom.used"></span>/<span x-text="selectedClassroom.capacity"></span>)
                        </p>
                        @if ($canOverrideCapacity)
                            <label class="mt-2.5 flex cursor-pointer items-center gap-2 text-sm font-medium text-amber-900 dark:text-amber-200">
                                <input type="checkbox" name="override_capacity" value="1" x-model="overrideCapacity" class="h-4 w-4 rounded border-amber-400 text-amber-600" />
                                <span>{{ __('Approve extra admission beyond seat capacity (Super Admin Override)') }}</span>
                            </label>
                            <div x-show="overrideCapacity" class="mt-3">
                                <label for="capacity_override_reason" class="mb-1 block text-xs font-medium text-amber-900 dark:text-amber-200">
                                    {{ __('Capacity Override Reason') }} <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="capacity_override_reason" name="capacity_override_reason" rows="2" :required="selectedClassroom.full && overrideCapacity" class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-amber-700 dark:bg-slate-900 dark:text-slate-100">{{ old('capacity_override_reason') }}</textarea>
                            </div>
                        @else
                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                                {{ __('Regular admission is blocked when seats are full. Only Super Admin can override seat capacity with a mandatory reason.') }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="class_roll" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Class Roll') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="class_roll"
                            name="class_roll"
                            value="{{ old('class_roll') }}"
                            min="1"
                            max="5000"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    </div>

                    <div x-show="selectedClassroom.has_group" x-cloak>
                        <label for="academic_group" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Academic Group') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="academic_group"
                            name="academic_group"
                            :required="selectedClassroom.has_group"
                            :disabled="!selectedClassroom.has_group"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">{{ __('Select Group') }}</option>
                            @foreach ($groups as $value => $label)
                                <option value="{{ $value }}" @selected(old('academic_group') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Section 4: Student Personal Information --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">{{ __('4. Student Personal Information') }}</h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="student_name_bn" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Name (Bangla)') }} *</label>
                        <input type="text" id="student_name_bn" name="student_name_bn" value="{{ old('student_name_bn') }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div>
                        <label for="student_name_en" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Name (English)') }} *</label>
                        <input type="text" id="student_name_en" name="student_name_en" value="{{ old('student_name_en') }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div>
                        <label for="gender" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Gender') }} *</label>
                        <select id="gender" name="gender" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="female" @selected(old('gender', 'female') === 'female')>{{ __('Female') }}</option>
                            <option value="male" @selected(old('gender') === 'male')>{{ __('Male') }}</option>
                            <option value="other" @selected(old('gender') === 'other')>{{ __('Other') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="date_of_birth" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Date of Birth') }} *</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" required max="{{ now('Asia/Dhaka')->subDay()->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div>
                        <label for="religion" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Religion') }} *</label>
                        <select id="religion" name="religion" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">{{ __('Select Religion') }}</option>
                            @foreach (['islam', 'hinduism', 'buddhism', 'christianity', 'other'] as $religion)
                                <option value="{{ $religion }}" @selected(old('religion') === $religion)>{{ __(ucfirst($religion)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="birth_registration_no" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Birth Registration Number') }} ({{ __('Optional') }})</label>
                        <input type="text" id="birth_registration_no" name="birth_registration_no" value="{{ old('birth_registration_no') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="present_address" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Present Address') }} *</label>
                        <textarea id="present_address" name="present_address" rows="2" required x-model="presentAddress" @input="syncAddress()" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="permanent_address" class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Permanent Address') }} ({{ __('Optional') }})</label>
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-indigo-600 dark:text-indigo-400">
                                <input type="checkbox" name="same_as_present_address" value="1" x-model="sameAddress" @change="syncAddress()" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                                <span>{{ __('Same as present address') }}</span>
                            </label>
                        </div>
                        <textarea id="permanent_address" name="permanent_address" rows="2" x-model="permanentAddress" :readonly="sameAddress" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 read-only:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label for="previous_school_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Previous School Name') }} ({{ __('Optional') }})</label>
                        <input type="text" id="previous_school_name" name="previous_school_name" value="{{ old('previous_school_name') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div>
                        <label for="previous_class" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Last Studied Class') }} ({{ __('Optional') }})</label>
                        <input type="text" id="previous_class" name="previous_class" value="{{ old('previous_class') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="photo" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Photo') }} ({{ __('Optional, max 2MB') }})</label>
                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">{{ __('5. Parents Information') }}</h2>
                    @include('partials.parent-fields', ['record' => null])
                </div>

                <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/20">
                    <input
                        type="checkbox"
                        name="records_verified"
                        value="1"
                        @checked(old('records_verified'))
                        required
                        class="mt-0.5 h-4 w-4 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">
                        {{ __('I confirm that the actual admission year, class at admission, and admission serial have been verified from official school records (not guessed).') }}
                    </span>
                </label>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                    <a href="{{ route('admin.students.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                        {{ __('Cancel') }}
                    </a>
                    <button
                        type="submit"
                        :disabled="selectedClassroom.full && !@js($canOverrideCapacity)"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Create Old Student & Account') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
