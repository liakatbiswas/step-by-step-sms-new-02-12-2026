<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $application->application_number }} — {{ __('Admission Application Receipt') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased print:bg-white">
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 print:max-w-none print:p-0">
        {{-- Action Bar (hidden when printing) --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a
                href="{{ route('register') }}"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
            >
                ← {{ __('New Application') }}
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
                {{ __('Print / Save as PDF') }}
            </button>
        </div>

        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 print:hidden">
                {{ session('status') }}
            </div>
        @endif

        {{-- Printable Application Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 print:rounded-none print:border-0 print:p-4 print:shadow-none">
            <div class="flex flex-col items-start justify-between gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-center">
                <div class="flex items-center gap-4">
                    @if (file_exists(public_path('logo.jpg')))
                        <img src="{{ asset('logo.jpg') }}" alt="NGHS Logo" class="h-16 w-16 rounded-xl border border-slate-200 object-cover">
                    @endif
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">{{ __('Nasirabad Girls\' High School') }}</h1>
                        <p class="text-sm font-medium text-slate-600">{{ __('Admission Application Form') }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ __('Submitted At') }}: {{ $application->submitted_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }} (BST)
                        </p>
                    </div>
                </div>

                @if ($application->photo_path)
                    <img
                        src="{{ asset('storage/'.$application->photo_path) }}"
                        alt="{{ $application->student_name_en }}"
                        class="h-24 w-24 rounded-lg border border-slate-300 object-cover"
                    >
                @endif
            </div>

            {{-- Application Number Banner --}}
            <div class="my-6 flex flex-col items-start justify-between gap-2 rounded-xl border border-indigo-200 bg-indigo-50/70 px-5 py-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-700">
                        {{ __('Application Number') }}
                    </p>
                    <p class="mt-0.5 font-mono text-xl font-bold text-slate-900">
                        {{ $application->application_number }}
                    </p>
                </div>
                <span class="rounded-md bg-white px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200">
                    {{ __('Academic Year') }}: {{ $application->academicYear?->academic_year_name }}
                </span>
            </div>

            {{-- Details Tables --}}
            <div class="space-y-6 text-sm">
                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('Academic Preferences') }}
                    </h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Desired Class') }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $application->schoolClass?->school_class_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Preferred Shift') }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $application->preferredShift?->shift_name }}</dd>
                        </div>
                        @if ($application->preferred_group)
                            <div>
                                <dt class="text-xs text-slate-500">{{ __('Preferred Group') }}</dt>
                                <dd class="font-semibold text-slate-900">{{ $application->preferred_group->label() }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('Student Information') }}
                    </h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Student Name (Bangla)') }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $application->student_name_bn }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Student Name (English)') }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $application->student_name_en }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Gender') }}</dt>
                            <dd class="font-medium text-slate-800">{{ __(ucfirst($application->gender)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Date of Birth') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->date_of_birth->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Religion') }}</dt>
                            <dd class="font-medium text-slate-800">{{ __(ucfirst($application->religion)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Birth Registration Number') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->birth_registration_no ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">{{ __('Present Address') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->present_address }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">{{ __('Permanent Address') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->permanent_address ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Previous School Name') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->previous_school_name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Last Studied Class') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->previous_class ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('Primary Guardian Information') }}
                    </h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Primary Guardian Name') }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $application->guardian_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Relationship with Student') }}</dt>
                            <dd class="font-medium text-slate-800">{{ __(ucfirst($application->guardian_relation)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Guardian Mobile Number') }}</dt>
                            <dd class="font-mono font-medium text-slate-800">{{ $application->guardian_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Guardian Email') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->guardian_email ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Guardian Occupation') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->guardian_occupation ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">{{ __('Guardian Address') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $application->guardian_address ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="mt-8 border-t border-slate-200 pt-4 text-xs text-slate-500">
                {{ __('Note: Please print and preserve this application form. Bring this Application Number along with required documents to the school office if selected.') }}
            </div>
        </div>
    </div>
</body>
</html>
