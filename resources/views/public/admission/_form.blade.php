            @if ($errors->any())
                <div
                    class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                    <p class="font-semibold">{{ __('Please correct the errors below and try again.') }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('admission.store') }}" enctype="multipart/form-data"
                x-data="{
                    selectedClassId: '{{ old('school_class_id', '') }}',
                    groupEnabledClassIds: @js($groupEnabledClassIds),
                    sameAddress: @js((bool) old('same_as_present_address', false)),
                    presentAddress: @js(old('present_address', '')),
                    permanentAddress: @js(old('permanent_address', '')),
                    get requiresGroup() {
                        return this.groupEnabledClassIds.includes(Number(this.selectedClassId));
                    },
                    syncAddress() {
                        if (this.sameAddress) {
                            this.permanentAddress = this.presentAddress;
                        }
                    }
                }" class="space-y-6">
                @csrf

                {{-- Section 1: Academic Preference --}}
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-1 text-base font-bold text-slate-900 dark:text-white">
                        {{ __('1. Academic Information') }}
                    </h2>
                    <p class="mb-5 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Final shift, section, group, and class roll will be determined by the school authority.') }}
                    </p>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="academic_year_id"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Academic Year') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="academic_year_id" name="academic_year_id" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select Academic Year') }}</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" @selected((int) old('academic_year_id') === $year->id)>
                                        {{ $year->academic_year_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('academic_year_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school_class_id"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Desired Class') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="school_class_id" name="school_class_id" x-model="selectedClassId" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select School Class') }}</option>
                                @foreach ($schoolClasses as $schoolClass)
                                    <option value="{{ $schoolClass->id }}" @selected((int) old('school_class_id') === $schoolClass->id)>
                                        {{ $schoolClass->school_class_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('school_class_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="preferred_shift_id"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Preferred Shift') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="preferred_shift_id" name="preferred_shift_id" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select Shift') }}</option>
                                @foreach ($shifts as $shift)
                                    <option value="{{ $shift->id }}" @selected((int) old('preferred_shift_id') === $shift->id)>
                                        {{ $shift->shift_name }}@if ($shift->formattedTimeRange())
                                            ({{ $shift->formattedTimeRange() }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('preferred_shift_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="requiresGroup" x-cloak>
                            <label for="preferred_group"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Preferred Group') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="preferred_group" name="preferred_group" :required="requiresGroup"
                                :disabled="!requiresGroup"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select Group') }}</option>
                                @foreach ($groups as $value => $label)
                                    <option value="{{ $value }}" @selected(old('preferred_group') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('preferred_group')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Section 2: Student Information --}}
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">
                        {{ __('2. Student Information') }}
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="student_name_bn"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Student Name (Bangla)') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="student_name_bn" name="student_name_bn"
                                value="{{ old('student_name_bn') }}" required maxlength="150"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('student_name_bn')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="student_name_en"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Student Name (English)') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="student_name_en" name="student_name_en"
                                value="{{ old('student_name_en') }}" required maxlength="150"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('student_name_en')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="gender"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Gender') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="gender" name="gender" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="female" @selected(old('gender', 'female') === 'female')>{{ __('Female') }}</option>
                                <option value="male" @selected(old('gender') === 'male')>{{ __('Male') }}</option>
                                <option value="other" @selected(old('gender') === 'other')>{{ __('Other') }}</option>
                            </select>
                            @error('gender')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="date_of_birth"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Date of Birth') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="date_of_birth" name="date_of_birth"
                                value="{{ old('date_of_birth') }}" required
                                max="{{ now('Asia/Dhaka')->subDay()->format('Y-m-d') }}"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('date_of_birth')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="religion"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Religion') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="religion" name="religion" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select Religion') }}</option>
                                <option value="islam" @selected(old('religion') === 'islam')>{{ __('Islam') }}</option>
                                <option value="hinduism" @selected(old('religion') === 'hinduism')>{{ __('Hinduism') }}</option>
                                <option value="buddhism" @selected(old('religion') === 'buddhism')>{{ __('Buddhism') }}</option>
                                <option value="christianity" @selected(old('religion') === 'christianity')>{{ __('Christianity') }}
                                </option>
                                <option value="other" @selected(old('religion') === 'other')>{{ __('Other') }}</option>
                            </select>
                            @error('religion')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="birth_registration_no"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Birth Registration Number') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <input type="text" id="birth_registration_no" name="birth_registration_no"
                                value="{{ old('birth_registration_no') }}" maxlength="40"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('birth_registration_no')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="present_address"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Present Address') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="present_address" name="present_address" rows="2" required x-model="presentAddress"
                                @input="syncAddress()"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                            @error('present_address')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                <label for="permanent_address"
                                    class="block text-sm font-medium text-slate-700 dark:text-slate-200">
                                    {{ __('Permanent Address') }} <span
                                        class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                                </label>
                                <label
                                    class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                    <input type="checkbox" name="same_as_present_address" value="1"
                                        x-model="sameAddress" @change="syncAddress()"
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800" />
                                    <span>{{ __('Same as present address') }}</span>
                                </label>
                            </div>
                            <textarea id="permanent_address" name="permanent_address" rows="2" x-model="permanentAddress"
                                :readonly="sameAddress"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 read-only:bg-slate-100 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:read-only:bg-slate-800/50"></textarea>
                            @error('permanent_address')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="previous_school_name"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Previous School Name') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <input type="text" id="previous_school_name" name="previous_school_name"
                                value="{{ old('previous_school_name') }}" maxlength="200"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('previous_school_name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="previous_class"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Last Studied Class') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <input type="text" id="previous_class" name="previous_class"
                                value="{{ old('previous_class') }}" maxlength="100"
                                placeholder="{{ __('e.g. Class 5') }}"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('previous_class')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="photo"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Student Photo') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional, max 2MB') }})</span>
                            </label>
                            <input type="file" id="photo" name="photo"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:file:bg-slate-700 dark:file:text-slate-200" />
                            @error('photo')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">{{ __('Parents Information') }}</h2>
                    @include('partials.parent-fields', ['record' => null])
                </div>

                {{-- Section 3: Primary Guardian Information --}}
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-5 text-base font-bold text-slate-900 dark:text-white">
                        {{ __('3. Primary Guardian Information') }}
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="guardian_name"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Primary Guardian Name') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="guardian_name" name="guardian_name"
                                value="{{ old('guardian_name') }}" required maxlength="150"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('guardian_name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guardian_relation"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Relationship with Student') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="guardian_relation" name="guardian_relation" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">{{ __('Select Relationship') }}</option>
                                <option value="father" @selected(old('guardian_relation') === 'father')>{{ __('Father') }}</option>
                                <option value="mother" @selected(old('guardian_relation') === 'mother')>{{ __('Mother') }}</option>
                                <option value="brother" @selected(old('guardian_relation') === 'brother')>{{ __('Brother') }}</option>
                                <option value="sister" @selected(old('guardian_relation') === 'sister')>{{ __('Sister') }}</option>
                                <option value="uncle" @selected(old('guardian_relation') === 'uncle')>{{ __('Uncle') }}</option>
                                <option value="aunt" @selected(old('guardian_relation') === 'aunt')>{{ __('Aunt') }}</option>
                                <option value="other" @selected(old('guardian_relation') === 'other')>{{ __('Other') }}</option>
                            </select>
                            @error('guardian_relation')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guardian_phone"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Guardian Mobile Number') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="tel" id="guardian_phone" name="guardian_phone"
                                value="{{ old('guardian_phone') }}" placeholder="017XXXXXXXX" required
                                maxlength="15"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('guardian_phone')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guardian_email"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Guardian Email') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <input type="email" id="guardian_email" name="guardian_email"
                                value="{{ old('guardian_email') }}" maxlength="150"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('guardian_email')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guardian_occupation"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Guardian Occupation') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <input type="text" id="guardian_occupation" name="guardian_occupation"
                                value="{{ old('guardian_occupation') }}" maxlength="150"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            @error('guardian_occupation')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="guardian_address"
                                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Guardian Address') }} <span
                                    class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                            </label>
                            <textarea id="guardian_address" name="guardian_address" rows="2"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">{{ old('guardian_address') }}</textarea>
                            @error('guardian_address')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse items-center justify-between gap-3 sm:flex-row">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Submitting this form does not create a student account. Keep your Application Number safely after submission.') }}
                    </p>
                    <button type="submit"
                        class="w-full cursor-pointer rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 sm:w-auto">
                        {{ __('Submit Admission Application') }}
                    </button>
                </div>
            </form>
