<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.35;
        }
        .outer-frame {
            border: 1.5px solid #0f172a;
            padding: 14px;
        }
        .header {
            text-align: center;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .school-name-en {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .school-name-bn {
            font-size: 11pt;
            color: #334155;
            margin: 2px 0 4px 0;
        }
        .doc-badge {
            display: inline-block;
            border: 1px solid #0f172a;
            padding: 2px 10px;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .scheme-title {
            font-size: 11.5pt;
            font-weight: bold;
            margin: 3px 0 2px 0;
        }
        .scheme-sub {
            font-size: 8.5pt;
            color: #475569;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .layout-table td {
            vertical-align: top;
        }
        .info-table th,
        .info-table td,
        .marks-table th,
        .marks-table td,
        .scale-table th,
        .scale-table td,
        .summary-table td {
            border: 0.8px solid #64748b;
            padding: 4px 6px;
        }
        .info-label {
            background-color: #f8fafc;
            font-weight: bold;
            width: 34%;
            font-size: 9pt;
        }
        .info-val {
            font-size: 9pt;
        }
        .scale-table th,
        .scale-table td {
            font-size: 8pt;
            padding: 2.5px 4px;
            text-align: center;
        }
        .scale-table th {
            background-color: #f1f5f9;
        }
        .marks-table {
            margin-top: 10px;
            margin-bottom: 10px;
        }
        .marks-table th {
            background-color: #f1f5f9;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: center;
        }
        .marks-table td {
            font-size: 9pt;
        }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .text-fail { color: #be123c; font-weight: bold; }
        .text-pass { color: #047857; font-weight: bold; }
        .sub-note {
            font-size: 7.5pt;
            color: #64748b;
        }
        .fourth-tag {
            font-size: 7.5pt;
            color: #4338ca;
            font-weight: bold;
        }
        .summary-table td {
            text-align: center;
            width: 20%;
            padding: 6px 4px;
        }
        .summary-label {
            font-size: 8pt;
            color: #475569;
        }
        .summary-value {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .signatures {
            margin-top: 38px;
        }
        .signatures td {
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            font-size: 8.5pt;
            padding: 0 12px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: bold;
        }
        .draft-banner {
            background-color: #fef3c7;
            border: 1px solid #d97706;
            color: #92400e;
            text-align: center;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 4px;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="outer-frame">
        @if (! $isPublished)
            <div class="draft-banner">
                {{ __('Draft Preview — Not Officially Published Yet') }}
            </div>
        @endif

        <div class="header">
            <div class="school-name-en">Nasirabad Girls’ High School</div>
            <div class="school-name-bn">নাসিরাবাদ বালিকা উচ্চ বিদ্যালয়</div>
            <div class="doc-badge">{{ __('Academic Transcript / Marksheet') }}</div>
            <div class="scheme-title">
                {{ app()->getLocale() === 'bn' && $scheme->scheme_name_bn ? $scheme->scheme_name_bn : $scheme->scheme_name }}
            </div>
            <div class="scheme-sub">
                {{ __('Academic Year') }}: {{ $scheme->academicYear->academic_year_name }}
                @if ($scheme->schemeExams->count() > 1)
                    | {{ $scheme->schemeExams->map(fn ($se) => ($se->exam->exam_name ?? '') . ' (' . rtrim(rtrim((string) $se->weight_percent, '0'), '.') . '%)')->implode(' + ') }}
                @endif
            </div>
        </div>

        {{-- Student Details & Grading Scale --}}
        <table class="layout-table">
            <tr>
                <td style="width: 67%; padding-right: 8px;">
                    <table class="info-table">
                        <tr>
                            <td class="info-label">{{ __('Student ID') }}</td>
                            <td class="info-val font-bold">{{ $student->student_id }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">{{ __('Student Name') }}</td>
                            <td class="info-val font-bold">
                                {{ $student->student_name_en }}
                                @if ($student->student_name_bn)
                                    ({{ $student->student_name_bn }})
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label">{{ __("Father's Name") }}</td>
                            <td class="info-val">
                                {{ $parents?->father_name_en ?: ($parents?->father_name_bn ?: '—') }}
                                @if ($parents?->father_name_en && $parents?->father_name_bn)
                                    ({{ $parents->father_name_bn }})
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label">{{ __("Mother's Name") }}</td>
                            <td class="info-val">
                                {{ $parents?->mother_name_en ?: ($parents?->mother_name_bn ?: '—') }}
                                @if ($parents?->mother_name_en && $parents?->mother_name_bn)
                                    ({{ $parents->mother_name_bn }})
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label">{{ __('Class / Shift / Section') }}</td>
                            <td class="info-val">
                                {{ $classroom->schoolClass->school_class_name }} ·
                                {{ $classroom->shift->shift_name }} ·
                                {{ $classroom->section->section_name }}
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label">{{ __('Class Roll') }}</td>
                            <td class="info-val">
                                <strong>{{ $studentResult->enrollment?->class_roll ?? '—' }}</strong>
                                @if ($studentResult->academic_group)
                                    &nbsp;|&nbsp; <strong>{{ __('Group') }}:</strong> {{ $studentResult->academic_group->label() }}
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 33%;">
                    <table class="scale-table">
                        <thead>
                            <tr>
                                <th>{{ __('Marks (%)') }}</th>
                                <th>{{ __('Grade') }}</th>
                                <th>{{ __('GP') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gradingScale as $row)
                                <tr>
                                    <td>{{ $row['range'] }}</td>
                                    <td class="font-bold">{{ $row['letter'] }}</td>
                                    <td>{{ $row['gp'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Subject-wise Marks Table --}}
        <table class="marks-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th class="text-left" style="width: 35%;">{{ __('Subject') }}</th>
                    <th style="width: 8%;">{{ __('Full') }}</th>
                    <th style="width: 9%;">{{ __('Written') }}</th>
                    <th style="width: 9%;">{{ __('MCQ') }}</th>
                    <th style="width: 9%;">{{ __('Practical') }}</th>
                    <th style="width: 10%;">{{ __('Obtained') }}</th>
                    <th style="width: 7%;">{{ __('Grade') }}</th>
                    <th style="width: 8%;">{{ __('GP') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($studentResult->subjects as $index => $subjectRow)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-left">
                            <span class="font-bold">
                                {{ app()->getLocale() === 'bn' && $subjectRow->subject_name_bn ? $subjectRow->subject_name_bn : $subjectRow->subject_name }}
                            </span>
                            @if ($subjectRow->is_fourth_subject)
                                <span class="fourth-tag">({{ __('4th Subject') }})</span>
                            @endif
                            @if ($subjectRow->is_combined_paper && is_array($subjectRow->paper_breakdown) && count($subjectRow->paper_breakdown) > 0)
                                <br>
                                <span class="sub-note">
                                    {{ __('Combined') }}:
                                    @foreach ($subjectRow->paper_breakdown as $paper)
                                        {{ $paper['subject_name'] ?? '' }}: {{ isset($paper['obtained_marks']) ? \App\Models\ExamSubject::formatMark($paper['obtained_marks']) : '—' }}@if (! $loop->last), @endif
                                    @endforeach
                                </span>
                            @endif
                        </td>
                        <td class="text-center">{{ \App\Models\ExamSubject::formatMark($subjectRow->full_marks) }}</td>
                        <td class="text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->written_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->written_marks) : '—') }}
                        </td>
                        <td class="text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->mcq_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->mcq_marks) : '—') }}
                        </td>
                        <td class="text-center">
                            {{ $subjectRow->is_absent ? '—' : ($subjectRow->practical_marks !== null ? \App\Models\ExamSubject::formatMark($subjectRow->practical_marks) : '—') }}
                        </td>
                        <td class="text-center font-bold">
                            @if ($subjectRow->is_absent)
                                <span class="text-fail">{{ __('Absent') }}</span>
                            @else
                                {{ \App\Models\ExamSubject::formatMark($subjectRow->obtained_marks) }}
                            @endif
                        </td>
                        <td class="text-center {{ $subjectRow->letter_grade === 'F' ? 'text-fail' : 'font-bold' }}">
                            {{ $subjectRow->letter_grade }}
                        </td>
                        <td class="text-center">{{ number_format((float) $subjectRow->grade_point, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Summary Table --}}
        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">{{ __('Total Marks') }}</div>
                    <div class="summary-value">
                        {{ \App\Models\ExamSubject::formatMark($studentResult->total_marks) }} / {{ \App\Models\ExamSubject::formatMark($studentResult->total_full_marks) }}
                    </div>
                </td>
                <td>
                    <div class="summary-label">{{ __('GPA (w/o 4th)') }}</div>
                    <div class="summary-value">{{ number_format((float) $studentResult->gpa_without_fourth, 2) }}</div>
                    @if ((float) $studentResult->fourth_subject_bonus_gp > 0)
                        <div class="sub-note">+{{ number_format((float) $studentResult->fourth_subject_bonus_gp, 2) }} {{ __('Bonus') }}</div>
                    @endif
                </td>
                <td style="background-color: #f8fafc;">
                    <div class="summary-label">{{ __('Final GPA') }}</div>
                    <div class="summary-value">{{ number_format((float) $studentResult->gpa, 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">{{ __('Grade / Result') }}</div>
                    <div class="summary-value {{ $studentResult->is_passed ? 'text-pass' : 'text-fail' }}">
                        {{ $studentResult->letter_grade }} ({{ $studentResult->is_passed ? __('Passed') : __('Failed') }})
                    </div>
                </td>
                <td>
                    <div class="summary-label">{{ __('Merit Position') }}</div>
                    <div class="summary-value">{{ $studentResult->merit_position ? '#' . $studentResult->merit_position : '—' }}</div>
                    <div class="sub-note">
                        {{ $studentResult->shift?->shift_name }}{{ $studentResult->academic_group ? ' · ' . $studentResult->academic_group->label() : '' }}
                    </div>
                </td>
            </tr>
        </table>

        {{-- Signatures --}}
        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-line">{{ __('Class Teacher') }}</div>
                    @if ($classroom->classTeacher)
                        <div class="sub-note">{{ $classroom->classTeacher->name }}</div>
                    @endif
                </td>
                <td>
                    <div class="sub-note">
                        @if ($publication->published_at)
                            {{ __('Published') }}: {{ $publication->published_at->timezone('Asia/Dhaka')->format('d M Y') }}
                        @else
                            {{ __('Generated') }}: {{ $generatedAt->format('d M Y') }}
                        @endif
                    </div>
                </td>
                <td>
                    <div class="sig-line">{{ __('Head Teacher') }}</div>
                    <div class="sub-note">Nasirabad Girls’ High School</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
