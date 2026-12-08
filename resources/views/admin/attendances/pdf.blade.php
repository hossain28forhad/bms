
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h2 {
            text-align: center;
            margin-bottom: 5px;
            color: #dc2626;
        }

        .subtitle {
            text-align: center;
            margin-bottom: 20px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #222;
            color: #fff;
        }

        tbody tr:nth-child(even) {
            background: #f5f5f5;
        }

        .footer {
            margin-top: 15px;
            text-align: right;
            color: #666;
        }
    </style>
</head>
<body>

    <h2>Attendance Report</h2>

    <div class="subtitle">
        Generated: {{ now()->format('d M Y, h:i A') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Employee Code</th>
                <th>Employee Name</th>
                <th>Department</th>
                <th>Date</th>
                <th>Status</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Remarks</th>
                <th>Marked By</th>
            </tr>
        </thead>

        <tbody>
            @forelse($attendances as $attendance)
                <tr>
                    <td>{{ $attendance->employee?->employee_code }}</td>
                    <td>{{ $attendance->employee?->name }}</td>
                    <td>{{ $attendance->employee?->department?->name }}</td>
                    <td>{{ $attendance->attendance_date?->format('d M Y') }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $attendance->status)) }}</td>
                    <td>{{ $attendance->check_in }}</td>
                    <td>{{ $attendance->check_out }}</td>
                    <td>{{ $attendance->remarks }}</td>
                    <td>{{ $attendance->markedBy?->name }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center;">
                        No attendance records found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Total Records: {{ $attendances->count() }}
    </div>

</body>
</html>
