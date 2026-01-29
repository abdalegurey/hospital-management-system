<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee List Report</title>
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
            line-height: 1.5;
            color: #333;
            padding: 0;
            margin: 0;
        }
        /* Beautiful Header Image - Full Width */
        .pdf-header-image {
            width: 100%;
            display: block;
            margin: 0;
            padding: 0;
            border-bottom: 3px solid #2563eb;
            margin-bottom: 0;
            text-align: center;
        }
        .pdf-header-image img {
            width: 100% !important;
            max-width: 100% !important;
            height: 80px !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            object-fit: contain;
        }
        .content-wrapper {
            padding: 10px 20px 40px 20px;
        }
        .report-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid #2563eb;
        }
        .report-header h1 {
            font-size: 24px;
            font-weight: bold;
            color: #1e40af;
            margin: 8px 0 5px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .report-header h2 {
            font-size: 16px;
            color: #64748b;
            margin: 5px 0;
            font-weight: normal;
        }
        .report-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        .report-info-item {
            flex: 1;
            min-width: 150px;
            margin: 5px 0;
        }
        .report-info-label {
            font-size: 11px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .report-info-value {
            font-size: 16px;
            font-weight: bold;
        }
        .summary-cards {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .summary-card {
            flex: 1;
            min-width: 140px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .summary-card-label {
            font-size: 10px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .summary-card-value {
            font-size: 20px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        thead {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
        }
        th {
            padding: 12px 10px;
            text-align: left;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }
        tbody tr {
            border-bottom: 1px solid #e5e7eb;
            transition: background-color 0.2s;
        }
        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        tbody tr:hover {
            background-color: #f3f4f6;
        }
        tbody tr:last-child {
            border-bottom: none;
        }
        td {
            padding: 10px;
            font-size: 11px;
            color: #374151;
            border: none;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-active {
            background-color: #10b981;
            color: white;
        }
        .status-pending {
            background-color: #f59e0b;
            color: white;
        }
        .status-inactive {
            background-color: #ef4444;
            color: white;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 10px;
        }
        .footer-total {
            font-size: 14px;
            font-weight: bold;
            color: #1e40af;
            margin-top: 10px;
        }
        .employment-type-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 8px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .employment-salary {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .employment-volunteer {
            background-color: #fef3c7;
            color: #92400e;
        }
    </style>
</head>
<body>
    <!-- Header Image -->
    <div class="pdf-header-image">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header">
    </div>

    <div class="content-wrapper">
        <!-- Report Header -->
        <div class="report-header">
            <h1>🏥 Hospital Management System</h1>
            <h2>Employee List Report</h2>
        </div>

        <!-- Report Info -->
        <div class="report-info">
            <div class="report-info-item">
                <div class="report-info-label">Generated On</div>
                <div class="report-info-value">{{ $generated_at->format('M d, Y H:i:s') }}</div>
            </div>
            <div class="report-info-item">
                <div class="report-info-label">Total Employees</div>
                <div class="report-info-value">{{ $employees->count() }}</div>
            </div>
            <div class="report-info-item">
                <div class="report-info-label">Active Employees</div>
                <div class="report-info-value">{{ $employees->where('status', 'active')->count() }}</div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <div class="summary-card-label">Active</div>
                <div class="summary-card-value">{{ $employees->where('status', 'active')->count() }}</div>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="summary-card-label">Pending</div>
                <div class="summary-card-value">{{ $employees->where('status', 'pending')->count() }}</div>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                <div class="summary-card-label">Salary Employees</div>
                <div class="summary-card-value">{{ $employees->where('employment_type', 'Salary')->count() }}</div>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                <div class="summary-card-label">Volunteers</div>
                <div class="summary-card-value">{{ $employees->where('employment_type', 'Volunteer')->count() }}</div>
            </div>
        </div>

        <!-- Employee Table -->
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Employment Type</th>
                    <th class="text-right">Salary</th>
                    <th>Status</th>
                    <th>Hire Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $employee)
                    <tr>
                        <td>{{ $employee->employee_id ?? 'N/A' }}</td>
                        <td><strong>{{ $employee->full_name }}</strong></td>
                        <td>{{ $employee->role }}</td>
                        <td>{{ $employee->department->name ?? 'N/A' }}</td>
                        <td>
                            <span class="employment-type-badge employment-{{ strtolower($employee->employment_type) }}">
                                {{ $employee->employment_type }}
                            </span>
                        </td>
                        <td class="text-right">
                            @if($employee->employment_type === 'Volunteer' && $employee->volunteer_amount)
                                ${{ number_format($employee->volunteer_amount, 2) }}
                            @elseif($employee->employment_type === 'Salary' && $employee->salary)
                                ${{ number_format($employee->salary, 2) }}
                            @else
                                $0.00
                            @endif
                        </td>
                        <td>
                            <span class="status-badge status-{{ strtolower($employee->status) }}">
                                {{ ucfirst($employee->status) }}
                            </span>
                        </td>
                        <td>
                            @if($employee->hire_date)
                                @if(is_object($employee->hire_date) && method_exists($employee->hire_date, 'format'))
                                    {{ $employee->hire_date->format('M d, Y') }}
                                @else
                                    {{ \Carbon\Carbon::parse($employee->hire_date)->format('M d, Y') }}
                                @endif
                            @else
                                N/A
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 20px; color: #6b7280;">
                            No employees found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Footer -->
        <div class="footer">
            <p>This report was generated automatically by the Hospital Management System</p>
            <div class="footer-total">Total Employees: {{ $employees->count() }}</div>
        </div>
    </div>
</body>
</html>
