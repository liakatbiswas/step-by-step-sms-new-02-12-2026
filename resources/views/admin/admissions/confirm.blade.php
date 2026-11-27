<x-app-layout :title="__('Confirm Admission')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('admin.admissions.show', $application) }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                ← {{ __('Back to Application') }}
            </a>
            <h1 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ __('Confirm Admission') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $application->application_number }} — {{ $application->student_name_en }} ({{ $application->student_name_bn }})
            </p>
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

        <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Academic Year') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white">{{ $application->academicYear?->academic_year_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('School Class') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white">{{ $application->schoolClass?->school_class_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Selected Shift') }}</dt>
                    <dd class="font-semibold text-indigo-700 dark:text-indigo-300">{{ $application->selectedShift?->shift_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Selected Group') }}</dt>
                    <dd class="font-semibold text-indigo-700 dark:text-indigo-300">{{ $application->selected_group?->label() ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        @if ($classrooms->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800 dark:border-amber-800/60 dark:bg-amber-900/20 dark:text-amber-300">
                {{ __('No active classrooms exist for this academic year and class. Please create a classroom first.') }}
                <div class="mt-3">
                    <a href="{{ route('admin.classrooms.create') }}" class="font-semibold underline">
                        {{ __('Create Classroom') }} →
                    </a>
                </div>
            </div>
        @else
            @php
                $classroomMeta = $classrooms->mapWithKeys(fn ($c) => [
                    $c->id => [
                        'used' => $c->active_enrollments_count,
                        'capacity' => $c->capacity,
                        'full' => $c->active_enrollments_count >= $c->capacity,
                    ],
                ]);
            @endphp

            <form
                method="POST"
                action="{{ route('admin.admissions.confirm.store', $application) }}"
                x-data="{
                    classroomId: '{{ old('classroom_id', $classrooms->first()?->id) }}',
                    meta: @js($classroomMeta),
                    overrideCapacity: @js((bool) old('override_capacity', false)),
                    get selectedMeta() {
                        return this.meta[this.classroomId] || { used: 0, capacity: 0, full: false };
                    }
                }"
                class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                @csrf

                <div>
                    <label for="classroom_id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Classroom (Shift & Section)') }} <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="classroom_id"
                        name="classroom_id"
                        x-model="classroomId"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        @foreach ($classrooms as $classroom)
                            @php $isFull = $classroom->active_enrollments_count >= $classroom->capacity; @endphp
                            <option value="{{ $classroom->id }}">
                                {{ $classroom->shift?->shift_name }} — {{ __('Section') }} {{ $classroom->section?->section_name }}
                                ({{ $classroom->active_enrollments_count }}/{{ $classroom->capacity }}{{ $isFull ? ' — '.__('FULL') : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Full capacity warning / Super Admin Override --}}
                <div x-show="selectedMeta.full" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-950/30">
                    <p class="text-sm font-semibold text-amber-900 dark:text-amber-300">
                        {{ __('Seat Capacity Full') }} (<span x-text="selectedMeta.used"></span>/<span x-text="selectedMeta.capacity"></span>)
                    </p>

                    @if ($canOverrideCapacity)
                        <label class="mt-3 flex cursor-pointer items-center gap-2 text-sm font-medium text-amber-900 dark:text-amber-200">
                            <input
                                type="checkbox"
                                name="override_capacity"
                                value="1"
                                x-model="overrideCapacity"
                                class="h-4 w-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500"
                            />
                            <span>{{ __('Approve extra admission beyond seat capacity (Super Admin Override)') }}</span>
                        </label>

                        <div x-show="overrideCapacity" class="mt-3">
                            <label for="capacity_override_reason" class="mb-1 block text-xs font-medium text-amber-900 dark:text-amber-200">
                                {{ __('Capacity Override Reason') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="capacity_override_reason"
                                name="capacity_override_reason"
                                rows="2"
                                :required="selectedMeta.full && overrideCapacity"
                                placeholder="{{ __('Explain why this extra admission is approved...') }}"
                                class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-amber-700 dark:bg-slate-900 dark:text-slate-100"
                            >{{ old('capacity_override_reason') }}</textarea>
                        </div>
                    @else
                        <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                            {{ __('Regular admission is blocked when seats are full. Only Super Admin can override seat capacity with a mandatory reason.') }}
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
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
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Assigned manually; must be unique within this classroom.') }}
                        </p>
                    </div>

                    @if ($application->schoolClass?->has_group)
                        <div>
                            <label for="academic_group" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ __('Academic Group') }} <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="academic_group"
                                name="academic_group"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option value="">{{ __('Select Group') }}</option>
                                @foreach ($groups as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        @selected(old('academic_group', $application->selected_group?->value ?? $application->preferred_group?->value) === $value)
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="rounded-lg bg-slate-50 p-3.5 text-xs text-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
                    {{ __('Upon confirmation, the system will generate a permanent Student ID (NGHSYYYYGGSSSSS), activate the Student login account, and display a 24-hour temporary password once.') }}
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                    <a
                        href="{{ route('admin.admissions.show', $application) }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                    >
                        {{ __('Cancel') }}
                    </a>
                    <button
                        type="submit"
                        :disabled="selectedMeta.full && !@js($canOverrideCapacity)"
                        class="cursor-pointer rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Confirm Admission & Create Student Account') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
