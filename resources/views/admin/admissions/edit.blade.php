<x-app-layout :title="__('Edit Application')" :crumbs="['Admission Applications' => route('admin.admissions.index'), 'Edit Application' => null]">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Academic Year') }}: {{ $application->academicYear?->academic_year_name }} ({{ __('Application Number and Academic Year cannot be changed.') }})
                </p>
            </div>
            <a
                href="{{ route('admin.admissions.show', $application) }}"
                class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            >
                {{ __('Cancel') }}
            </a>
        </div>

        <form
            method="POST"
            action="{{ route('admin.admissions.update', $application) }}"
            enctype="multipart/form-data"
            x-data="{
                selectedClassId: '{{ old('school_class_id', $application->school_class_id) }}',
                groupEnabledClassIds: @js($groupEnabledClassIds),
                sameAddress: @js((bool) old('same_as_present_address', $application->present_address === $application->permanent_address && $application->permanent_address !== null)),
                presentAddress: @js(old('present_address', $application->present_address)),
                permanentAddress: @js(old('permanent_address', $application->permanent_address ?? '')),
                get requiresGroup() {
                    return this.groupEnabledClassIds.includes(Number(this.selectedClassId));
                },
                syncAddress() {
                    if (this.sameAddress) {
                        this.permanentAddress = this.presentAddress;
                    }
                }
            }"
            class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="school_class_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Desired Class') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="school_class_id" name="school_class_id" x-model="selectedClassId" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($schoolClasses as $schoolClass)
                            <option value="{{ $schoolClass->id }}" @selected((int) old('school_class_id', $application->school_class_id) === $schoolClass->id)>
                                {{ $schoolClass->school_class_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('school_class_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="preferred_shift_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Preferred Shift') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="preferred_shift_id" name="preferred_shift_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected((int) old('preferred_shift_id', $application->preferred_shift_id) === $shift->id)>
                                {{ $shift->shift_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('preferred_shift_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div x-show="requiresGroup" x-cloak class="sm:col-span-2">
                    <label for="preferred_group" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Preferred Group') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="preferred_group" name="preferred_group" :required="requiresGroup" :disabled="!requiresGroup" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">{{ __('Select Group') }}</option>
                        @foreach ($groups as $value => $label)
                            <option value="{{ $value }}" @selected(old('preferred_group', $application->preferred_group?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('preferred_group')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="student_name_bn" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Name (Bangla)') }} *</label>
                    <input type="text" id="student_name_bn" name="student_name_bn" value="{{ old('student_name_bn', $application->student_name_bn) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    @error('student_name_bn')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="student_name_en" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Name (English)') }} *</label>
                    <input type="text" id="student_name_en" name="student_name_en" value="{{ old('student_name_en', $application->student_name_en) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    @error('student_name_en')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="gender" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Gender') }} *</label>
                    <select id="gender" name="gender" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="female" @selected(old('gender', $application->gender) === 'female')>{{ __('Female') }}</option>
                        <option value="male" @selected(old('gender', $application->gender) === 'male')>{{ __('Male') }}</option>
                        <option value="other" @selected(old('gender', $application->gender) === 'other')>{{ __('Other') }}</option>
                    </select>
                </div>

                <div>
                    <label for="date_of_birth" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Date of Birth') }} *</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $application->date_of_birth->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    @error('date_of_birth')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="religion" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Religion') }} *</label>
                    <select id="religion" name="religion" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach (['islam', 'hinduism', 'buddhism', 'christianity', 'other'] as $religion)
                            <option value="{{ $religion }}" @selected(old('religion', $application->religion) === $religion)>{{ __(ucfirst($religion)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="birth_registration_no" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Birth Registration Number') }}</label>
                    <input type="text" id="birth_registration_no" name="birth_registration_no" value="{{ old('birth_registration_no', $application->birth_registration_no) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div class="sm:col-span-2">
                    <label for="present_address" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Present Address') }} *</label>
                    <textarea id="present_address" name="present_address" rows="2" required x-model="presentAddress" @input="syncAddress()" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="permanent_address" class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Permanent Address') }}</label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-indigo-600 dark:text-indigo-400">
                            <input type="checkbox" name="same_as_present_address" value="1" x-model="sameAddress" @change="syncAddress()" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            <span>{{ __('Same as present address') }}</span>
                        </label>
                    </div>
                    <textarea id="permanent_address" name="permanent_address" rows="2" x-model="permanentAddress" :readonly="sameAddress" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                </div>

                <div>
                    <label for="previous_school_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Previous School Name') }}</label>
                    <input type="text" id="previous_school_name" name="previous_school_name" value="{{ old('previous_school_name', $application->previous_school_name) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div>
                    <label for="previous_class" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Last Studied Class') }}</label>
                    <input type="text" id="previous_class" name="previous_class" value="{{ old('previous_class', $application->previous_class) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div class="sm:col-span-2">
                    <label for="photo" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Replace Student Photo') }} ({{ __('Optional') }})</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                </div>

                <div class="border-t border-slate-200 pt-6 dark:border-slate-800">
                    @include('partials.parent-fields', ['record' => $application])
                </div>

                <div>
                    <label for="guardian_name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Primary Guardian Name') }} *</label>
                    <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name', $application->guardian_name) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div>
                    <label for="guardian_relation" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Relationship with Student') }} *</label>
                    <select id="guardian_relation" name="guardian_relation" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach (['father', 'mother', 'brother', 'sister', 'uncle', 'aunt', 'other'] as $relation)
                            <option value="{{ $relation }}" @selected(old('guardian_relation', $application->guardian_relation) === $relation)>{{ __(ucfirst($relation)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="guardian_phone" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Guardian Mobile Number') }} *</label>
                    <input type="tel" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone', $application->guardian_phone) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    @error('guardian_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="guardian_email" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Guardian Email') }}</label>
                    <input type="email" id="guardian_email" name="guardian_email" value="{{ old('guardian_email', $application->guardian_email) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div>
                    <label for="guardian_occupation" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Guardian Occupation') }}</label>
                    <input type="text" id="guardian_occupation" name="guardian_occupation" value="{{ old('guardian_occupation', $application->guardian_occupation) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                </div>

                <div class="sm:col-span-2">
                    <label for="guardian_address" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Guardian Address') }}</label>
                    <textarea id="guardian_address" name="guardian_address" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">{{ old('guardian_address', $application->guardian_address) }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <a href="{{ route('admin.admissions.show', $application) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">
                    {{ __('Update Application') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
