<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Student Roster Report') }} — Nasirabad Girls’ High School</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-6">
    <div class="no-print max-w-6xl mx-auto mb-4 flex items-center justify-between bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="text-sm font-medium text-slate-700">
            {{ __('Student Roster Report') }} ({{ $enrollments->count() }} {{ __('Students') }})
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                {{ __('Print Now') }}
            </button>
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                {{ __('Close') }}
            </button>
        </div>
    </div>

    <div class="max-w-6xl mx-auto bg-white border border-slate-300 p-6">
        <div class="text-center border-b border-slate-800 pb-3 mb-4">
            <h1 class="text-xl font-bold">Nasirabad Girls’ High School</h1>
            <p class="text-xs text-slate-600">নাসিরাবাদ বালিকা উচ্চ বিদ্যালয়</p>
            <h2 class="text-sm font-bold uppercase tracking-wider mt-1.5">{{ __('Official Student Roster Report') }}</h2>
            <p class="text-xs text-slate-600 mt-1">
                {{ __('Academic Year') }}: <strong>{{ $selectedYear?->academic_year_name ?? __('All') }}</strong>
                @if ($selectedClassroom)
                    &middot; {{ __('Classroom') }}: <strong>{{ $selectedClassroom->displayLabel() }}</strong>
                @elseif ($selectedClass)
                    &middot; {{ __('Class') }}: <strong>{{ $selectedClass->school_class_name }}</strong>
                @endif
                @if ($selectedShift && ! $selectedClassroom)
                    &middot; {{ __('Shift') }}: <strong>{{ $selectedShift->shift_name }}</strong>
                @endif
                &middot; {{ __('Total') }}: <strong>{{ $enrollments->count() }}</strong>
                &middot; {{ __('Printed') }}: {{ $generatedAt->format('d M Y, h:i A') }}
            </p>
        </div>

        <table class="w-full text-xs border-collapse border border-slate-400">
            <thead>
                <tr class="bg-slate-100">
                    <th class="border border-slate-300 px-2 py-1.5 text-center">#</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-left">{{ __('Student ID') }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-center">{{ __('Roll') }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-left">{{ __('Student Name') }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-left">{{ __("Father's & Mother's Name") }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-left">{{ __('Classroom & Group') }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-left">{{ __('Guardian Phone') }}</th>
                    <th class="border border-slate-300 px-2 py-1.5 text-center">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($enrollments as $index => $enrollment)
                    @php
                        $student = $enrollment->student;
                        $parents = $student?->parents;
                        $primaryGuardian = $student?->guardians
                            ?->sortByDesc(fn ($g) => (bool) ($g->pivot->is_primary ?? false))
                            ->first();
                    @endphp
                    <tr>
                        <td class="border border-slate-300 px-2 py-1 text-center">{{ $index + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1 font-mono font-semibold">{{ $student->student_id }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-center font-semibold">{{ $enrollment->class_roll }}</td>
                        <td class="border border-slate-300 px-2 py-1">
                            <div class="font-semibold">{{ $student->student_name_en }}</div>
                            @if ($student->student_name_bn)
                                <div class="text-slate-600">{{ $student->student_name_bn }}</div>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1">
                            <div>F: {{ $parents?->father_name_en ?: ($parents?->father_name_bn ?: '—') }}</div>
                            <div>M: {{ $parents?->mother_name_en ?: ($parents?->mother_name_bn ?: '—') }}</div>
                        </td>
                        <td class="border border-slate-300 px-2 py-1">
                            {{ $enrollment->classroom->displayLabel() }}
                            @if ($enrollment->academic_group)
                                ({{ $enrollment->academic_group->label() }})
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1 font-mono">
                            {{ $primaryGuardian?->user?->verified_phone ?? $primaryGuardian?->user?->phone ?? '—' }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1 text-center">{{ $student->status->label() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="border border-slate-300 px-4 py-6 text-center text-slate-500">
                            {{ __('No students found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>

