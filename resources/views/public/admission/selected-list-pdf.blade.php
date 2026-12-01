<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: notobengali, sans-serif;
            font-size: 11px;
            color: #1e293b;
        }

        .header {
            text-align: center;
            border-bottom: 1.5px solid #334155;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .header h1 {
            margin: 0;
            font-size: 17px;
            color: #0f172a;
        }

        .header p {
            margin: 3px 0 0;
            font-size: 11px;
            color: #475569;
        }

        .meta {
            margin-bottom: 10px;
            font-size: 10px;
            color: #475569;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .mono {
            font-family: notobengali, sans-serif;
            font-weight: bold;
        }

        .footer {
            margin-top: 14px;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Nasirabad Girls' High School</h1>
        <p>Admission Selected Applicants List — Academic Year: {{ $selectedYear?->academic_year_name ?? 'All' }}</p>
        @if ($selectedClass || $selectedShift)
            <p>
                @if ($selectedClass)
                    Class: {{ $selectedClass->school_class_name }}
                @endif
                @if ($selectedClass && $selectedShift)
                    |
                @endif
                @if ($selectedShift)
                    Shift: {{ $selectedShift->shift_name }}
                @endif
            </p>
        @endif
    </div>

    <div class="meta">
        Total Selected: <strong>{{ $applications->count() }}</strong> |
        Generated: {{ $generatedAt->format('d M Y, h:i A') }} (BST)
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 6%;">SL</th>
                <th style="width: 24%;">Application Number</th>
                <th style="width: 34%;">Student Name</th>
                <th style="width: 13%;">Class</th>
                <th style="width: 11%;">Selected Shift</th>
                <th style="width: 12%;">Group</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($applications as $index => $application)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono">{{ $application->application_number }}</td>
                    <td>
                        <strong>{{ $application->student_name_en }}</strong><br>
                        <span>{{ $application->student_name_bn }}</span>
                    </td>
                    <td>{{ $application->schoolClass?->school_class_name }}</td>
                    <td>{{ $application->selectedShift?->shift_name }}</td>
                    <td>{{ $application->selected_group?->label() ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">No selected applicants found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Note: Selection does not complete admission. Selected applicants must bring their printed Application Form and
        original documents to the school office for verification.
    </div>
</body>

</html>
