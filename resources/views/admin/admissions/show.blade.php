<x-app-layout :title="$application->application_number">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.admissions.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    ← {{ __('Back to Applications') }}
                </a>
                <h1 class="mt-1 font-mono text-xl font-bold text-slate-900 dark:text-white">
                    {{ $application->application_number }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ $application->student_name_en }} ({{ $application->student_name_bn }})
                </p>
            </div>

            <div class="flex items-center gap-2">
                @can('admissions.edit')
                    @if ($application->isEditable())
                        <a
                            href="{{ route('admin.admissions.edit', $application) }}"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            {{ __('Edit Application') }}
                        </a>
                    @endif
                @endcan

                @can('admissions.confirm')
                    @if ($application->status === \App\Models\AdmissionApplication::STATUS_SELECTED)
                        <a
                            href="{{ route('admin.admissions.confirm.create', $application) }}"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            {{ __('Confirm Admission') }}
                        </a>
                    @endif
                @endcan

                @can('students.view')
                    @if ($application->admitted_student_id)
                        <a
                            href="{{ route('admin.students.show', $application->admitted_student_id) }}"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            {{ __('View Student Profile') }}
                        </a>
                    @endif
                @endcan
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Left: Full Application Details --}}
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-5 flex items-start justify-between gap-4 border-b border-slate-200 pb-4 dark:border-slate-800">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Student & Academic Details') }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Submitted At') }}: {{ $application->submitted_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                            </p>
                        </div>
                        @if ($application->photo_path)
                            <img
                                src="{{ asset('storage/'.$application->photo_path) }}"
                                alt="{{ $application->student_name_en }}"
                                class="h-20 w-20 rounded-xl border border-slate-200 object-cover dark:border-slate-700"
                            />
                        @endif
                    </div>

                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Academic Year') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $application->academicYear?->academic_year_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Desired Class') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $application->schoolClass?->school_class_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Preferred Shift') }}</dt>
                            <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $application->preferredShift?->shift_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Selected Shift') }}</dt>
                            <dd class="font-semibold text-indigo-700 dark:text-indigo-300">{{ $application->selectedShift?->shift_name ?? '—' }}</dd>
                        </div>
                        @if ($application->schoolClass?->has_group)
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Preferred Group') }}</dt>
                                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $application->preferred_group?->label() ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Selected Group') }}</dt>
                                <dd class="font-semibold text-indigo-700 dark:text-indigo-300">{{ $application->selected_group?->label() ?? '—' }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Student Name (Bangla)') }}</dt>
                            <dd class="font-medium text-slate-900 dark:text-white">{{ $application->student_name_bn }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Student Name (English)') }}</dt>
                            <dd class="font-medium text-slate-900 dark:text-white">{{ $application->student_name_en }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Gender') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ __(ucfirst($application->gender)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Date of Birth') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->date_of_birth->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Religion') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ __(ucfirst($application->religion)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Birth Registration Number') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->birth_registration_no ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Present Address') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->present_address }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Permanent Address') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->permanent_address ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Previous School Name') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->previous_school_name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Last Studied Class') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->previous_class ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-4 border-b border-slate-200 pb-3 text-base font-bold text-slate-900 dark:border-slate-800 dark:text-white">
                        {{ __('Primary Guardian Information') }}
                    </h2>
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Primary Guardian Name') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $application->guardian_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Relationship with Student') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ __(ucfirst($application->guardian_relation)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Guardian Mobile Number') }}</dt>
                            <dd class="font-mono text-slate-800 dark:text-slate-200">{{ $application->guardian_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Guardian Email') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->guardian_email ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Guardian Occupation') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->guardian_occupation ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Guardian Address') }}</dt>
                            <dd class="text-slate-800 dark:text-slate-200">{{ $application->guardian_address ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Right: Review & Selection Panel --}}
            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Review & Selection') }}</h2>

                    <div class="mb-4 rounded-lg bg-slate-50 p-3 text-xs dark:bg-slate-800/70">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Current Status') }}</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ $application->statusLabel() }}</span>
                        </div>
                        @if ($application->selected_published_at)
                            <div class="mt-1.5 flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">{{ __('Published At') }}</span>
                                <span class="font-medium text-emerald-700 dark:text-emerald-400">
                                    {{ $application->selected_published_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                </span>
                            </div>
                        @endif
                        @if ($application->reviewer)
                            <div class="mt-1.5 flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">{{ __('Last Reviewed By') }}</span>
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $application->reviewer->name }}</span>
                            </div>
                        @endif
                    </div>

                    @can('admissions.select')
                        @if ($application->isEditable())
                            <form
                                method="POST"
                                action="{{ route('admin.admissions.review', $application) }}"
                                x-data="{ status: '{{ old('status', $application->status) }}' }"
                                class="space-y-4"
                            >
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                        {{ __('Decision Status') }} <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        id="status"
                                        name="status"
                                        x-model="status"
                                        required
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    >
                                        <option value="pending">{{ __('Pending') }}</option>
                                        <option value="selected">{{ __('Selected') }}</option>
                                        <option value="rejected">{{ __('Rejected') }}</option>
                                    </select>
                                    @error('status')
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div x-show="status === 'selected'" x-cloak>
                                    <label for="selected_shift_id" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                        {{ __('Selected Shift') }} <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        id="selected_shift_id"
                                        name="selected_shift_id"
                                        :required="status === 'selected'"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    >
                                        <option value="">{{ __('Select Shift') }}</option>
                                        @foreach ($shifts as $shift)
                                            <option
                                                value="{{ $shift->id }}"
                                                @selected((int) old('selected_shift_id', $application->selected_shift_id ?? $application->preferred_shift_id) === $shift->id)
                                            >
                                                {{ $shift->shift_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('selected_shift_id')
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if ($application->schoolClass?->has_group)
                                    <div x-show="status === 'selected'" x-cloak>
                                        <label for="selected_group" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                            {{ __('Selected Group') }} <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            id="selected_group"
                                            name="selected_group"
                                            :required="status === 'selected'"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        >
                                            <option value="">{{ __('Select Group') }}</option>
                                            @foreach ($groups as $value => $label)
                                                <option
                                                    value="{{ $value }}"
                                                    @selected(old('selected_group', $application->selected_group?->value ?? $application->preferred_group?->value) === $value)
                                                >
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('selected_group')
                                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif

                                <div>
                                    <label for="review_note" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                        {{ __('Review Note') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                                    </label>
                                    <textarea
                                        id="review_note"
                                        name="review_note"
                                        rows="3"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    >{{ old('review_note', $application->review_note) }}</textarea>
                                    @error('review_note')
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button
                                    type="submit"
                                    class="w-full cursor-pointer rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                                >
                                    {{ __('Save Decision') }}
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
