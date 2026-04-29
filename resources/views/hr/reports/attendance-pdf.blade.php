<!DOCTYPE html>
<html>
<head>
    <title>Attendance Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .stats { margin-top: 20px; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <h2>Attendance Report</h2>
        @if($employee)
            <p><strong>Employee:</strong> {{ $employee->full_name }} ({{ $employee->role }})</p>
            @if($employee->department)
                <p><strong>Department:</strong> {{ $employee->department->name }}</p>
            @endif
        @endif
        <p><strong>Period:</strong> {{ \Carbon\Carbon::parse($start_date)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($end_date)->format('M d, Y') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Employee</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Status</th>
                <th>Hours</th>
            </tr>
        </thead>
        <tbody>
            @foreach($attendance as $record)
                <tr>
                    <td>{{ $record->attendance_date->format('M d, Y') }}</td>
                    <td>{{ $record->hrStaff->full_name ?? 'N/A' }}</td>
                    <td>{{ $record->check_in ? \Carbon\Carbon::parse($record->check_in)->format('H:i') : 'N/A' }}</td>
                    <td>{{ $record->check_out ? \Carbon\Carbon::parse($record->check_out)->format('H:i') : 'N/A' }}</td>
                    <td>{{ $record->status }}</td>
                    <td>{{ $record->hours_worked ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="stats">
        <h3>Summary Statistics</h3>
        <p><strong>Total Days:</strong> {{ $stats['total_days'] }}</p>
        <p><strong>Present:</strong> {{ $stats['present'] }}</p>
        <p><strong>Absent:</strong> {{ $stats['absent'] }}</p>
        <p><strong>Late:</strong> {{ $stats['late'] }}</p>
        <p><strong>Half Day:</strong> {{ $stats['half_day'] ?? 0 }}</p>
        <p><strong>Holiday:</strong> {{ $stats['holiday'] ?? 0 }}</p>
        <p><strong>Leave:</strong> {{ $stats['leave'] }}</p>
    </div>

    <div class="footer">
        <p>Generated on: {{ $generated_at->format('M d, Y H:i:s') }}</p>
    </div>
</body>
</html>






