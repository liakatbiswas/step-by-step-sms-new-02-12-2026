<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Academic Transcript') }} — {{ $student->student_id }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .transcript-sheet {
                box-shadow: none !important;
                border-color: #334155 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased py-6 px-4">
    {{-- Top Print Toolbar --}}
    <div class="no-print max-w-4xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="text-sm text-slate-600">
            <span class="font-semibold text-slate-800">{{ __('Academic Transcript') }}</span>
            <span class="mx-1.5 text-slate-300">|</span>
            <span>{{ $student->student_id }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer"
            >
                {{ __('Print Marksheet') }}
            </button>
            <a
                href="{{ route('marksheets.pdf', $studentResult) }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700"
            >
                {{ __('Download PDF') }}
            </a>
            <button
                type="button"
                onclick="window.close()"
                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                {{ __('Close') }}
            </button>
        </div>
    </div>

    {{-- A4 Academic Transcript Sheet --}}
    <div class="transcript-sheet max-w-4xl mx-auto bg-white border-2 border-slate-800 p-6 sm:p-8 shadow-lg">
        @if (! $isPublished)
            <div class="mb-4 rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-center text-xs font-semibold uppercase tracking-wider text-amber-800">
                {{ __('Draft Preview — Not Officially Published Yet') }}
            </div>
        @endif

        {{-- School Header --}}
        <div class="text-center border-b-2 border-slate-800 pb-4 mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Nasirabad Girls’ High School
            </h1>
            <p class="text-sm font-medium text-slate-700 mt-0.5">
                নাসিরাবাদ বালিকা উচ্চ বিদ্যালয়
            </p>
            <div class="mt-2 inline-block border border-slate-800 px-4 py-1 text-xs font-bold uppercase tracking-widest">
                {{ __('Academic Transcript / Marksheet') }}
            </div>
            <p class="mt-2 text-base font-semibold text-slate-900">
                {{ app()->getLocale() === 'bn' && $scheme->scheme_name_bn ? $scheme->scheme_name_bn : $scheme->scheme_name }}
            </p>
            <p class="text-xs text-slate-600">
                {{ __('Academic Year') }}: {{ $scheme->academicYear->academic_year_name }}
                @if ($scheme->schemeExams->count() > 1)
                    &middot;
                    {{ $scheme->schemeExams->map(fn ($se) => ($se->exam->exam_name ?? '') . ' (' . rtrim(rtrim((string) $se->weight_percent, '0'), '.') . '%)')->implode(' + ') }}
                @endif
            </p>
        </div>

        {{-- Student Details + Grading Scale Legend --}}
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-5">
            <div class="md:col-span-8">
                <table class="w-full text-xs border-collapse border border-slate-400">
                    <tbody>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold w-36">{{ __('Student ID') }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5 font-bold font-mono">{{ $student->student_id }}</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold">{{ __('Student Name') }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5 font-semibold">
                                {{ $student->student_name_en }}
                                @if ($student->student_name_bn)
                                    <span class="text-slate-600 font-normal">({{ $student->student_name_bn }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold">{{ __("Father's Name") }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5">
                                {{ $parents?->father_name_en ?: ($parents?->father_name_bn ?: '—') }}
                                @if ($parents?->father_name_en && $parents?->father_name_bn)
                                    <span class="text-slate-600">({{ $parents->father_name_bn }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold">{{ __("Mother's Name") }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5">
                                {{ $parents?->mother_name_en ?: ($parents?->mother_name_bn ?: '—') }}
                                @if ($parents?->mother_name_en && $parents?->mother_name_bn)
                                    <span class="text-slate-600">({{ $parents->mother_name_bn }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold">{{ __('Class / Shift / Section') }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5">
                                {{ $classroom->schoolClass->school_class_name }} &middot;
                                {{ $classroom->shift->shift_name }} &middot;
                                {{ $classroom->section->section_name }}
                            </td>
                        </tr>
                        <tr>
                            <td class="border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-semibold">{{ __('Class Roll') }}</td>
                            <td class="border border-slate-300 px-2.5 py-1.5">
                                <span class="font-semibold">{{ $studentResult->enrollment?->class_roll ?? '—' }}</span>
                                @if ($studentResult->academic_group)
                                    <span class="mx-2 text-slate-300">|</span>
                                    <span class="font-semibold">{{ __('Group') }}:</span>
                                    {{ $studentResult->academic_group->label() }}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="md:col-span-4">
                <table class="w-full text-[11px] border-collapse border border-slate-400">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-300 px-2 py-1 text-left">{{ __('Marks (%)') }}</th>
                            <th class="border border-slate-300 px-2 py-1 text-center">{{ __('Grade') }}</th>
                            <th class="border border-slate-300 px-2 py-1 text-center">{{ __('GP') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($gradingScale as $row)
                            <tr>
                                <td class="border border-slate-300 px-2 py-0.5">{{ $row['range'] }}</td>
                                <td class="border border-slate-300 px-2 py-0.5 text-center font-semibold">{{ $row['letter'] }}</td>
                                <td class="border border-slate-300 px-2 py-0.5 text-center">{{ $row['gp'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Subject-wise Marks Table --}}
        <table class="w-full text-xs border-collapse border border-slate-400 mb-5">
            <thead>
                <tr class="bg-slate-100 text-slate-800">
                    <th class="border border-slate-300 px-2 py-2 text-center w-10">#</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">{{ __('Subject') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('Full') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('Written') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('MCQ') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('Practical') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('Obtained') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('Grade') }}</th>
                    <th class="border border-slate-300 px-2 py-2 text-center">{{ __('GP') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($studentResult->subjects as $index => $subjectRow)
                    <tr class="{{ $subjectRow->is_fourth_subject ? 'bg-slate-50/70' : '' }}">
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $index + 1 }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">
                            <div class="font-medium text-slate-900">
                                {{ app()->getLocale() === 'bn' && $subjectRow->subject_name_bn ? $subjectRow->subject_name_bn : $subjectRow->subject_name }}
                                @if ($subjectRow->is_fourth_subject)
                                    <span class="ml-1 text-[10px] font-semibold uppercase text-indigo-700">({{ __('4th Subject') }})</span>
                                @endif
                            </div>
                            @if ($subjectRow->is_combined_paper && is_array($subjectRow->paper_breakdown) && count($subjectRow->paper_breakdown) > 0)
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    {{ __('Combined') }}:
                                    @foreach ($subjectRow->paper_breakdown as $paper)
                                        {{ $paper['subject_name'] ?? '' }}: {{ isset($paper['obtained_marks']) ? \App\Models\ExamSubject::formatMark($paper['obtained_marks']) : '—' }}@if (! $loop->last), @endif
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">
                            {{ \App\Models\ExamSubject::formatMark($subjectRow->full_marks) }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->written_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->written_marks) : '—') }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->mcq_marks) : '—') }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->practical_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->practical_marks) : '—') }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center font-semibold">
                            @if ($subjectRow->is_absent)
                                <span class="text-rose-700">{{ __('Absent') }}</span>
                            @else
                                {{ \App\Models\ExamSubject::formatMark($subjectRow->obtained_marks) }}
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center font-bold {{ $subjectRow->letter_grade === 'F' ? 'text-rose-700' : '' }}">
                            {{ $subjectRow->letter_grade }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center font-medium">
                            {{ number_format((float) $subjectRow->grade_point, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Overall Result Summary --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-8 text-center">
            <div class="border border-slate-400 p-2.5">
                <div class="text-[11px] text-slate-600">{{ __('Total Marks') }}</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">
                    {{ \App\Models\ExamSubject::formatMark($studentResult->total_marks) }} / {{ \App\Models\ExamSubject::formatMark($studentResult->total_full_marks) }}
                </div>
            </div>
            <div class="border border-slate-400 p-2.5">
                <div class="text-[11px] text-slate-600">{{ __('GPA (w/o 4th)') }}</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">
                    {{ number_format((float) $studentResult->gpa_without_fourth, 2) }}
                </div>
                @if ((float) $studentResult->fourth_subject_bonus_gp > 0)
                    <div class="text-[10px] text-indigo-700">+{{ number_format((float) $studentResult->fourth_subject_bonus_gp, 2) }} {{ __('Bonus') }}</div>
                @endif
            </div>
            <div class="border border-slate-400 p-2.5 bg-slate-50">
                <div class="text-[11px] text-slate-600">{{ __('Final GPA') }}</div>
                <div class="text-base font-extrabold text-slate-900 mt-0.5">
                    {{ number_format((float) $studentResult->gpa, 2) }}
                </div>
            </div>
            <div class="border border-slate-400 p-2.5">
                <div class="text-[11px] text-slate-600">{{ __('Grade / Result') }}</div>
                <div class="text-sm font-bold mt-0.5 {{ $studentResult->is_passed ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $studentResult->letter_grade }} ({{ $studentResult->is_passed ? __('Passed') : __('Failed') }})
                </div>
            </div>
            <div class="border border-slate-400 p-2.5">
                <div class="text-[11px] text-slate-600">{{ __('Merit Position') }}</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">
                    {{ $studentResult->merit_position ? '#' . $studentResult->merit_position : '—' }}
                </div>
                <div class="text-[10px] text-slate-500">
                    {{ $studentResult->shift?->shift_name }}{{ $studentResult->academic_group ? ' · ' . $studentResult->academic_group->label() : '' }}
                </div>
            </div>
        </div>

        {{-- Signature Footer --}}
        <div class="grid grid-cols-3 gap-6 pt-10 text-center text-xs">
            <div>
                <div class="border-t border-slate-700 pt-1.5 font-semibold">{{ __('Class Teacher') }}</div>
                @if ($classroom->classTeacher)
                    <div class="text-[11px] text-slate-600">{{ $classroom->classTeacher->name }}</div>
                @endif
            </div>
            <div class="text-[11px] text-slate-500 self-end">
                @if ($publication->published_at)
                    {{ __('Published') }}: {{ $publication->published_at->timezone('Asia/Dhaka')->format('d M Y') }}
                @else
                    {{ __('Generated') }}: {{ $generatedAt->format('d M Y') }}
                @endif
            </div>
            <div>
                <div class="border-t border-slate-700 pt-1.5 font-semibold">{{ __('Head Teacher') }}</div>
                <div class="text-[11px] text-slate-600">Nasirabad Girls’ High School</div>
            </div>
        </div>
    </div>
</body>
</html>
