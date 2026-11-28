<x-app-layout :title="__('Academic & Status Actions')">
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('admin.students.show', $student) }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                ← {{ __('Back to Student Profile') }}
            </a>
            <h1 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ __('Academic & Status Actions') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                <span class="font-mono font-semibold text-indigo-700 dark:text-indigo-300">{{ $student->student_id }}</span> —
                {{ $student->student_name_en }} ({{ $student->student_name_bn }})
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

        {{-- Current Snapshot --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-xs text-slate-500">{{ __('Student Status') }}</dt>
                    <dd class="font-bold text-slate-900 dark:text-white">{{ $student->status->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('Current Classroom') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white">
                        @if ($activeEnrollment?->classroom)
                            {{ $activeEnrollment->classroom->schoolClass?->school_class_name }} ·
                            {{ $activeEnrollment->classroom->shift?->shift_name }} ·
                            {{ __('Sec') }} {{ $activeEnrollment->classroom->section?->section_name }}
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('Class Roll') }}</dt>
                    <dd class="font-mono font-bold text-indigo-700 dark:text-indigo-300">{{ $activeEnrollment?->class_roll ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('Academic Group') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white">{{ $activeEnrollment?->academic_group?->label() ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        {{-- 1. Change Class Roll --}}
        @can('enrollments.manage-roll')
            @if ($activeEnrollment)
                <form method="POST" action="{{ route('admin.students.roll.update', $student) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    @csrf
                    @method('PATCH')
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Change Class Roll') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('New Class Roll') }} *</label>
                            <input type="number" name="class_roll" value="{{ old('class_roll', $activeEnrollment->class_roll) }}" min="1" max="5000" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Effective Date') }} *</label>
                            <input type="date" name="effective_date" value="{{ old('effective_date', $today) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Reason') }} *</label>
                            <input type="text" name="reason" value="{{ old('reason') }}" required maxlength="500" placeholder="{{ __('Reason for changing class roll...') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Update Class Roll') }}
                        </button>
                    </div>
                </form>
            @endif
        @endcan

        {{-- 2. Shift / Section Transfer --}}
        @can('enrollments.transfer')
            @if ($activeEnrollment)
                @php
                    $destMeta = $transferDestinations->mapWithKeys(fn ($c) => [
                        $c->id => [
                            'used' => $c->active_enrollments_count,
                            'capacity' => $c->capacity,
                            'full' => $c->active_enrollments_count >= $c->capacity,
                        ],
                    ]);
                @endphp
                <form
                    method="POST"
                    action="{{ route('admin.students.transfer.store', $student) }}"
                    x-data="{
                        destId: '{{ old('to_classroom_id', $transferDestinations->first()?->id) }}',
                        meta: @js($destMeta),
                        overrideCapacity: @js((bool) old('override_capacity', false)),
                        get selectedMeta() {
                            return this.meta[this.destId] || { used: 0, capacity: 0, full: false };
                        }
                    }"
                    class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    @csrf
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Shift / Section Transfer') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Previous attendance, exam records, and old roll history remain intact.') }}
                        </p>
                    </div>

                    @if ($transferDestinations->isEmpty())
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            {{ __('No other active classrooms are available in this academic year and class.') }}
                        </p>
                    @else
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Destination Classroom') }} *</label>
                                <select name="to_classroom_id" x-model="destId" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    @foreach ($transferDestinations as $dest)
                                        @php $isFull = $dest->active_enrollments_count >= $dest->capacity; @endphp
                                        <option value="{{ $dest->id }}">
                                            {{ $dest->shift?->shift_name }} — {{ __('Section') }} {{ $dest->section?->section_name }}
                                            ({{ $dest->active_enrollments_count }}/{{ $dest->capacity }}{{ $isFull ? ' — '.__('FULL') : '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="selectedMeta.full" x-cloak class="sm:col-span-2 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-950/30">
                                <p class="text-sm font-semibold text-amber-900 dark:text-amber-300">
                                    {{ __('Destination Seat Capacity Full') }} (<span x-text="selectedMeta.used"></span>/<span x-text="selectedMeta.capacity"></span>)
                                </p>
                                @if ($canOverrideCapacity)
                                    <label class="mt-2 flex cursor-pointer items-center gap-2 text-sm font-medium text-amber-900 dark:text-amber-200">
                                        <input type="checkbox" name="override_capacity" value="1" x-model="overrideCapacity" class="h-4 w-4 rounded border-amber-400 text-amber-600" />
                                        <span>{{ __('Approve transfer beyond seat capacity (Super Admin Override)') }}</span>
                                    </label>
                                    <div x-show="overrideCapacity" class="mt-3">
                                        <label class="mb-1 block text-xs font-medium text-amber-900 dark:text-amber-200">{{ __('Capacity Override Reason') }} *</label>
                                        <textarea name="capacity_override_reason" rows="2" :required="selectedMeta.full && overrideCapacity" class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-amber-700 dark:bg-slate-900 dark:text-slate-100">{{ old('capacity_override_reason') }}</textarea>
                                    </div>
                                @else
                                    <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                                        {{ __('Only Super Admin can approve transfers into a full classroom.') }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('New Class Roll') }} *</label>
                                <input type="number" name="new_class_roll" value="{{ old('new_class_roll') }}" min="1" max="5000" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Effective Date') }} *</label>
                                <input type="date" name="effective_date" value="{{ old('effective_date', $today) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Transfer Reason') }} *</label>
                                <input type="text" name="reason" value="{{ old('reason') }}" required maxlength="500" placeholder="{{ __('Reason for shift/section transfer...') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="selectedMeta.full && !@js($canOverrideCapacity)"
                                class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ __('Confirm Transfer') }}
                            </button>
                        </div>
                    @endif
                </form>
            @endif
        @endcan

        {{-- 3. Academic Group Change (Classes 9-10 only) --}}
        @can('enrollments.change-group')
            @if ($activeEnrollment?->classroom?->schoolClass?->has_group)
                <form method="POST" action="{{ route('admin.students.group.update', $student) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    @csrf
                    @method('PATCH')
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Change Academic Group') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('New Academic Group') }} *</label>
                            <select name="academic_group" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                @foreach ($groups as $value => $label)
                                    <option value="{{ $value }}" @selected(old('academic_group', $activeEnrollment->academic_group?->value) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Effective Date') }} *</label>
                            <input type="date" name="effective_date" value="{{ old('effective_date', $today) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Reason') }} *</label>
                            <input type="text" name="reason" value="{{ old('reason') }}" required maxlength="500" placeholder="{{ __('Reason for changing academic group...') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Update Academic Group') }}
                        </button>
                    </div>
                </form>
            @endif
        @endcan

        {{-- 4. Student Lifecycle Status --}}
        @can('students.change-status')
            <form method="POST" action="{{ route('admin.students.status.update', $student) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                @csrf
                @method('PATCH')
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Change Student Status') }}</h2>
                    <p class="mt-0.5 text-xs text-amber-700 dark:text-amber-400">
                        {{ __('Changing student status preserves all records and Student ID, and does NOT automatically disable login. Only Super Admin can deactivate a user account.') }}
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Student Status') }} *</label>
                        <select name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $student->status->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Effective Date') }} *</label>
                        <input type="date" name="effective_date" value="{{ old('effective_date', $today) }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Reason') }} *</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" required maxlength="500" placeholder="{{ __('Reason for status change (e.g. TC issued, SSC completed)...') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-slate-700">
                        {{ __('Update Student Status') }}
                    </button>
                </div>
            </form>
        @endcan
    </div>
</x-app-layout>
