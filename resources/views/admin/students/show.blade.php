<x-app-layout :title="$student->student_id">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    ← {{ __('Back to Students') }}
                </a>
                <h1 class="mt-1 font-mono text-xl font-bold text-slate-900 dark:text-white">{{ $student->student_id }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ $student->student_name_en }} ({{ $student->student_name_bn }})
                </p>
            </div>

            <span class="inline-flex self-start rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                {{ $student->status->label() }}
            </span>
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
                        <p class="mt-0.5 font-mono text-base font-bold text-rose-600 dark:text-rose-400">{{ $creds['password'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Expires At (BST)') }}</p>
                        <p class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ $creds['expires_at'] }}</p>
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
                        <img src="{{ asset('storage/'.$student->photo_path) }}" alt="{{ $student->student_name_en }}" class="h-20 w-20 rounded-xl border border-slate-200 object-cover dark:border-slate-700" />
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
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
