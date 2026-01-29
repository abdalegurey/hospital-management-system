<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            margin: 0;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }

        /* HEADER IMAGE */
        .pdf-header-image {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            text-align: center;
        }

        .pdf-header-image img {
            width: 100%;
            height: 55px !important;
            object-fit: contain;
            display: block;
        }

        /* CONTENT */
        .content-wrapper {
            padding: 8px 15px 20px 15px;
        }

        /* REPORT HEADER */
        .report-header {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #2563eb;
        }

        .report-header h1 {
            font-size: 20px;
            font-weight: bold;
            color: #1e40af;
            margin: 4px 0;
            text-transform: uppercase;
        }

        .report-header h2 {
            font-size: 14px;
            color: #64748b;
            margin: 2px 0;
        }

        /* REPORT INFO */
        .report-info {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .report-info-item {
            min-width: 140px;
            margin: 3px 0;
        }

        .report-info-label {
            font-size: 10px;
            text-transform: uppercase;
            opacity: 0.9;
        }

        .report-info-value {
            font-size: 14px;
            font-weight: bold;
        }

        /* SUMMARY CARDS */
        .summary-cards {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .summary-card {
            flex: 1;
            min-width: 120px;
            padding: 8px;
            border-radius: 6px;
            text-align: center;
            color: #fff;
            font-weight: bold;
        }

        .summary-card-label {
            font-size: 9px;
            text-transform: uppercase;
            opacity: 0.9;
        }

        .summary-card-value {
            font-size: 16px;
        }

        /* TABLE */
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        thead {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #fff;
        }

        th {
            padding: 6px 8px;
            font-size: 10px;
            text-transform: uppercase;
            text-align: left;
        }

        td {
            padding: 6px 8px;
            font-size: 11px;
            border-bottom: 1px solid #e5e7eb;
        }

        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* STATUS BADGES */
        .status-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            color: #fff;
            text-transform: uppercase;
        }

        .status-present { background: #10b981; }
        .status-absent  { background: #ef4444; }
        .status-late    { background: #f59e0b; }
        .status-leave   { background: #3b82f6; }

        /* FOOTER */
        .footer {
            margin-top: 15px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #6b7280;
        }
    </style>
</head>

<body>

    <!-- HEADER IMAGE -->
    <div class="pdf-header-image">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}">
    </div>

    <div class="content-wrapper">

        <!-- TITLE -->
        <div class="report-header">
            <h1>Hospital Management System</h1>
            <h2>Attendance Report</h2>
        </div>

        <!-- INFO -->
        <div class="report-info">
            @if($employee)
                <div class="report-info-item">
                    <div class="report-info-label">Employee</div>
                    <div class="report-info-value">{{ $employee->full_name }}</div>
                </div>
                <div class="report-info-item">
                    <div class="report-info-label">Role</div>
                    <div class="report-info-value">{{ $employee->role ?? 'N/A' }}</div>
                </div>
                @if($employee->department)
                    <div class="report-info-item">
                        <div class="report-info-label">Department</div>
                        <div class="report-info-value">{{ $employee->department->name }}</div>
                    </div>
                @endif
            @endif
            <div class="report-info-item">
                <div class="report-info-label">Period</div>
                <div class="report-info-value">
                    {{ \Carbon\Carbon::parse($start_date)->format('M d, Y') }}
                    -
                    {{ \Carbon\Carbon::parse($end_date)->format('M d, Y') }}
                </div>
            </div>
        </div>

        <!-- SUMMARY -->
        <div class="summary-cards">
            <div class="summary-card" style="background:#10b981">
                <div class="summary-card-label">Present</div>
                <div class="summary-card-value">{{ $stats['present'] }}</div>
            </div>
            <div class="summary-card" style="background:#ef4444">
                <div class="summary-card-label">Absent</div>
                <div class="summary-card-value">{{ $stats['absent'] }}</div>
            </div>
            <div class="summary-card" style="background:#f59e0b">
                <div class="summary-card-label">Late</div>
                <div class="summary-card-value">{{ $stats['late'] }}</div>
            </div>
            <div class="summary-card" style="background:#3b82f6">
                <div class="summary-card-label">Leave</div>
                <div class="summary-card-value">{{ $stats['leave'] }}</div>
            </div>
            <div class="summary-card" style="background:#764ba2">
                <div class="summary-card-label">Total</div>
                <div class="summary-card-value">{{ $stats['total_days'] }}</div>
            </div>
        </div>

        <!-- TABLE -->
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>In</th>
                    <th>Out</th>
                    <th>Status</th>
                    <th class="text-right">Hours</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendance as $record)
                    <tr>
                        <td>{{ $record->attendance_date->format('M d, Y') }}</td>
                        <td><strong>{{ $record->hrStaff->full_name ?? 'N/A' }}</strong></td>
                        <td>{{ $record->check_in ? \Carbon\Carbon::parse($record->check_in)->format('H:i') : 'N/A' }}</td>
                        <td>{{ $record->check_out ? \Carbon\Carbon::parse($record->check_out)->format('H:i') : 'N/A' }}</td>
                        <td>
                            <span class="status-badge status-{{ strtolower($record->status) }}">
                                {{ $record->status }}
                            </span>
                        </td>
                        <td class="text-right">
                            {{ number_format($record->hours_worked ?? 0, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No attendance records found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- FOOTER -->
        <div class="footer">
            Generated on {{ $generated_at->format('M d, Y H:i') }} |
            Hospital Management System
        </div>

    </div>
</body>
</html>
