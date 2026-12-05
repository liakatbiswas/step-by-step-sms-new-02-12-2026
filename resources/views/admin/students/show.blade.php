<x-app-layout :title="$student->student_id" :crumbs="['Students' => route('admin.students.index'), $student->student_id => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    ← {{ __('Back to Students') }}
                </a>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ $student->student_name_en }} ({{ $student->student_name_bn }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex self-start rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                    {{ $student->status->label() }}
                </span>

                @can('students.reset-password')
                    <div x-data="{ confirmReset: false }">
                        <template x-if="!confirmReset">
                            <button
                                type="button"
                                @click="confirmReset = true"
                                class="cursor-pointer rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-300"
                            >
                                {{ __('Reset Temporary Password') }}
                            </button>
                        </template>
                        <template x-if="confirmReset">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.students.reset-password', $student) }}">
                                    @csrf
                                    <button type="submit" class="cursor-pointer rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                                        {{ __('Confirm Reset') }}
                                    </button>
                                </form>
                                <button type="button" @click="confirmReset = false" class="cursor-pointer rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                    {{ __('Cancel') }}
                                </button>
                            </div>
                        </template>
                    </div>
                @endcan

                @canany(['enrollments.manage-roll', 'enrollments.transfer', 'enrollments.change-group', 'students.change-status'])
                    <a
                        href="{{ route('admin.students.academic-actions.edit', $student) }}"
                        class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700"
                    >
                        {{ __('Roll / Transfer / Group / Status') }}
                    </a>
                @endcanany
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        {{-- One-Time Temporary Credentials Box (Master Prompt §11) --}}
        @if (session('temporary_credentials'))
            @php $creds = session('temporary_credentials'); @endphp
            <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-xs dark:border-amber-700 dark:bg-amber-950/30">
                <h2 class="text-base font-bold text-amber-900 dark:text-amber-300">
                    {{ __('One-Time Student Login Credentials') }}
                </h2>
                <p class="mt-1 text-xs text-amber-800 dark:text-amber-200">
                    {{ __('Copy and hand over these credentials privately to the student/guardian now. This temporary password will not be shown again and expires in 24 hours.') }}
                </p>

                <div class="mt-4 grid grid-cols-1 gap-4 rounded-xl bg-white p-4 text-sm dark:bg-slate-900 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Student ID (Login)') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-indigo-700 dark:text-indigo-300">{{ $creds['student_id'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Temporary Password') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-rose-600 dark:text-rose-400">{{ \\Illuminate\\Support\\Facades\\Crypt::decryptString($creds['password']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Expires At (BST)') }}</p>
                        <p class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ $creds['expires_at'] }}</p>
                    </div>
                </div>
            </div>
        @endif

        @if (session('guardian_temporary_credentials'))
            @php $gCreds = session('guardian_temporary_credentials'); @endphp
            <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-xs dark:border-amber-700 dark:bg-amber-950/30">
                <h2 class="text-base font-bold text-amber-900 dark:text-amber-300">
                    {{ __('One-Time Guardian Login Credentials') }} ({{ $gCreds['name'] }})
                </h2>
                <p class="mt-1 text-xs text-amber-800 dark:text-amber-200">
                    {{ __('Hand over this temporary password privately to the guardian now. It will not be shown again and expires in 24 hours.') }}
                </p>
                <div class="mt-4 grid grid-cols-1 gap-4 rounded-xl bg-white p-4 text-sm dark:bg-slate-900 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Verified Mobile (Login)') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-indigo-700 dark:text-indigo-300">{{ $gCreds['phone'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Temporary Password') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-rose-600 dark:text-rose-400">{{ \\Illuminate\\Support\\Facades\\Crypt::decryptString($gCreds['password']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Expires At (BST)') }}</p>
                        <p class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ $gCreds['expires_at'] }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                <div class="mb-5 flex items-start justify-between gap-4 border-b border-slate-200 pb-4 dark:border-slate-800">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Student Profile') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Admitted') }}: {{ $student->admission_year }} · {{ $student->admissionSchoolClass?->school_class_name }}
                        </p>
                    </div>
                    @if ($student->photo_path)
                        <img src="{{ private_photo_url($student->photo_path) }}" alt="{{ $student->student_name_en }}" class="h-20 w-20 rounded-xl border border-slate-200 object-cover dark:border-slate-700" />
                    @endif
                </div>

                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Student Name (English)') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $student->student_name_en }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Student Name (Bangla)') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $student->student_name_bn }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Gender') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ __(ucfirst($student->gender)) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Date of Birth') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $student->date_of_birth->format('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Religion') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ __(ucfirst($student->religion)) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Birth Registration Number') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $student->birth_registration_no ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Present Address') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $student->present_address }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Permanent Address') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $student->permanent_address ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Academic Enrollment History --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Academic Enrollments') }}</h2>

                <div class="space-y-4">
                    @foreach ($student->enrollments as $enrollment)
                        <div class="rounded-xl border border-slate-200 p-4 text-xs dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900 dark:text-white">
                                    {{ $enrollment->academicYear?->academic_year_name }}
                                </span>
                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    {{ __(ucfirst($enrollment->status)) }}
                                </span>
                            </div>
                            <p class="mt-2 font-medium text-slate-800 dark:text-slate-200">
                                {{ $enrollment->classroom?->schoolClass?->school_class_name }} —
                                {{ $enrollment->classroom?->shift?->shift_name }} —
                                {{ __('Section') }} {{ $enrollment->classroom?->section?->section_name }}
                            </p>
                            <p class="mt-1 text-slate-600 dark:text-slate-400">
                                {{ __('Class Roll') }}: <strong class="font-mono text-slate-900 dark:text-white">{{ $enrollment->class_roll ?? '—' }}</strong>
                                @if ($enrollment->academic_group)
                                    · {{ $enrollment->academic_group->label() }}
                                @endif
                            </p>

                            @if ($enrollment->is_capacity_override)
                                <div class="mt-2.5 rounded-lg bg-amber-50 p-2.5 text-[11px] text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                    <p class="font-semibold">{{ __('Capacity Override Approved') }}</p>
                                    <p class="mt-0.5">{{ $enrollment->capacity_override_reason }}</p>
                                    <p class="mt-0.5 opacity-80">
                                        {{ $enrollment->capacityOverrideBy?->name }} · {{ $enrollment->capacity_override_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if ($currentEnrollment?->classroom?->schoolClass?->has_group)
                        <div class="rounded-xl border border-slate-200 p-4 text-xs dark:border-slate-800">
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Fourth Subject') }}</span>
                            <div class="mt-0.5 text-sm font-medium text-slate-900 dark:text-white">
                                @if ($currentEnrollment->fourthSubject?->academicSubject?->subject)
                                    [{{ $currentEnrollment->fourthSubject->academicSubject->subject->subject_code }}]
                                    {{ $currentEnrollment->fourthSubject->academicSubject->subject->displayName() }}
                                    @if (! $currentEnrollment->fourthSubject->academicSubject->matchesGroup($currentEnrollment->academic_group))
                                        <span class="ml-1 inline-flex rounded bg-rose-100 px-1.5 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                            {{ __('Group Mismatch') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400">{{ __('Not Assigned') }}</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Parents Information') }}</h2>
                @can('students.edit')
                    <a
                        href="{{ route('admin.students.parents.edit', $student) }}"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        {{ $student->parents ? __('Edit Parents Info') : __('Add Parents Info') }}
                    </a>
                @endcan
            </div>

            @if ($student->parents)
                @php $p = $student->parents; @endphp
                <div class="grid grid-cols-1 gap-6 text-sm md:grid-cols-2">
                    {{-- Father --}}
                    <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-bold text-slate-900 dark:text-white">{{ __('Father\'s Information') }}</h3>
                            @if ($p->father_photo)
                                <img src="{{ private_photo_url($p->father_photo) }}" alt="Father" class="h-12 w-12 rounded-lg border border-slate-200 object-cover dark:border-slate-700" />
                            @endif
                        </div>
                        <dl class="space-y-1.5 text-xs">
                            <div><span class="text-slate-500">{{ __('Name (EN)') }}:</span> <strong class="text-slate-900 dark:text-white">{{ $p->father_name_en ?? '—' }}</strong></div>
                            <div><span class="text-slate-500">{{ __('Name (BN)') }}:</span> <strong class="text-slate-900 dark:text-white">{{ $p->father_name_bn ?? '—' }}</strong></div>
                            <div><span class="text-slate-500">{{ __('Mobile') }}:</span> <span class="font-mono">{{ $p->father_phone ?? '—' }}</span></div>
                            <div><span class="text-slate-500">{{ __('NID') }}:</span> <span class="font-mono">{{ $p->father_nid ?? '—' }}</span></div>
                            <div><span class="text-slate-500">{{ __('Email') }}:</span> {{ $p->father_email ?? '—' }}</div>
                            <div><span class="text-slate-500">{{ __('Occupation') }}:</span> {{ $p->father_occupation ?? '—' }}</div>
                            <div><span class="text-slate-500">{{ __('Education') }}:</span> {{ $p->father_education ?? '—' }}</div>
                        </dl>
                    </div>

                    {{-- Mother --}}
                    <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-bold text-slate-900 dark:text-white">{{ __('Mother\'s Information') }}</h3>
                            @if ($p->mother_photo)
                                <img src="{{ private_photo_url($p->mother_photo) }}" alt="Mother" class="h-12 w-12 rounded-lg border border-slate-200 object-cover dark:border-slate-700" />
                            @endif
                        </div>
                        <dl class="space-y-1.5 text-xs">
                            <div><span class="text-slate-500">{{ __('Name (EN)') }}:</span> <strong class="text-slate-900 dark:text-white">{{ $p->mother_name_en ?? '—' }}</strong></div>
                            <div><span class="text-slate-500">{{ __('Name (BN)') }}:</span> <strong class="text-slate-900 dark:text-white">{{ $p->mother_name_bn ?? '—' }}</strong></div>
                            <div><span class="text-slate-500">{{ __('Mobile') }}:</span> <span class="font-mono">{{ $p->mother_phone ?? '—' }}</span></div>
                            <div><span class="text-slate-500">{{ __('NID') }}:</span> <span class="font-mono">{{ $p->mother_nid ?? '—' }}</span></div>
                            <div><span class="text-slate-500">{{ __('Email') }}:</span> {{ $p->mother_email ?? '—' }}</div>
                            <div><span class="text-slate-500">{{ __('Occupation') }}:</span> {{ $p->mother_occupation ?? '—' }}</div>
                            <div><span class="text-slate-500">{{ __('Education') }}:</span> {{ $p->mother_education ?? '—' }}</div>
                        </dl>
                    </div>
                </div>
            @else
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Parents information has not been recorded yet.') }}
                </p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Linked Guardians') }}</h2>
                @can('guardians.link')
                    <a
                        href="{{ route('admin.students.guardians.create', $student) }}"
                        class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                    >
                        + {{ __('Verify & Link Guardian') }}
                    </a>
                @endcan
            </div>

            <div class="space-y-3">
                @forelse ($student->guardians as $guardian)
                    <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800 sm:flex-row sm:items-center" x-data="{ confirmUnlink: false }">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $guardian->user->name }}</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ __(ucfirst($guardian->pivot->relationship)) }}
                                </span>
                                @if ($guardian->pivot->is_primary)
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        {{ __('Primary') }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ $guardian->user->verified_phone }}
                                @if ($guardian->user->email)
                                    · {{ $guardian->user->email }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            @can('guardians.view')
                                <a
                                    href="{{ route('admin.guardians.show', $guardian) }}"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    {{ __('View Guardian') }}
                                </a>
                            @endcan

                            @can('guardians.unlink')
                                <template x-if="!confirmUnlink">
                                    <button
                                        type="button"
                                        @click="confirmUnlink = true"
                                        class="cursor-pointer rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-800/60 dark:text-rose-400"
                                    >
                                        {{ __('Unlink') }}
                                    </button>
                                </template>
                                <template x-if="confirmUnlink">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.students.guardians.destroy', [$student, $guardian]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-semibold text-white">
                                                {{ __('Confirm') }}
                                            </button>
                                        </form>
                                        <button type="button" @click="confirmUnlink = false" class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                            {{ __('Cancel') }}
                                        </button>
                                    </div>
                                </template>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ __('No guardian linked yet. Verify the guardian\'s details and link an account.') }}
                    </p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Academic & Status Change History') }}</h2>

            <div class="space-y-3">
                @forelse ($student->enrollmentHistories as $history)
                    <div class="rounded-xl border border-slate-200 p-4 text-xs dark:border-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-md bg-indigo-50 px-2.5 py-0.5 font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ $history->actionLabel() }}
                            </span>
                            <span class="text-slate-500 dark:text-slate-400">
                                {{ __('Effective') }}: <strong>{{ $history->effective_date->format('d M Y') }}</strong>
                                @if ($history->performer)
                                    · {{ __('By') }}: {{ $history->performer->name }}
                                @endif
                            </span>
                        </div>

                        <div class="mt-2 text-slate-800 dark:text-slate-200">
                            @if ($history->action_type === \App\Models\EnrollmentHistory::ACTION_ROLL_CHANGE)
                                {{ __('Roll') }}: <strong>{{ $history->from_roll ?? '—' }}</strong> → <strong>{{ $history->to_roll ?? '—' }}</strong>
                            @elseif ($history->action_type === \App\Models\EnrollmentHistory::ACTION_TRANSFER)
                                {{ $history->fromClassroom?->shift?->shift_name }} ({{ __('Sec') }} {{ $history->fromClassroom?->section?->section_name }}, {{ __('Roll') }} {{ $history->from_roll }})
                                →
                                <strong>{{ $history->toClassroom?->shift?->shift_name }} ({{ __('Sec') }} {{ $history->toClassroom?->section?->section_name }}, {{ __('Roll') }} {{ $history->to_roll }})</strong>
                            @elseif ($history->action_type === \App\Models\EnrollmentHistory::ACTION_GROUP_CHANGE)
                                {{ __('Group') }}: <strong>{{ $history->from_group?->label() ?? '—' }}</strong> → <strong>{{ $history->to_group?->label() ?? '—' }}</strong>
                            @elseif ($history->action_type === \App\Models\EnrollmentHistory::ACTION_STATUS_CHANGE)
                                {{ __('Status') }}: <strong>{{ $history->from_status?->label() ?? '—' }}</strong> → <strong>{{ $history->to_status?->label() ?? '—' }}</strong>
                            @endif
                        </div>

                        <p class="mt-1.5 text-slate-600 dark:text-slate-400">
                            {{ __('Reason') }}: {{ $history->reason }}
                        </p>

                        @if ($history->is_capacity_override)
                            <p class="mt-1 text-amber-700 dark:text-amber-400">
                                {{ __('Capacity Override') }}: {{ $history->capacity_override_reason }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No academic or status changes recorded yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
