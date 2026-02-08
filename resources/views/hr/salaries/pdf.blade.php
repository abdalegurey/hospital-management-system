<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Salary Report - {{ $employee ? $employee->full_name : 'All Employees' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }
        .pdf-header-image {
            width: 100%;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 0 15px 0;
            padding: 0;
            object-fit: contain;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            width: 150px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }
        .status-unpaid {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .summary {
            margin-top: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <!-- Header Image -->
    @php
        // Get absolute path to the header image
        $headerImagePath = public_path('assets/images/Screenshot 2025-12-24 101443.png');
        // Use base64 encoding for reliable image display in dompdf
        if (file_exists($headerImagePath)) {
            $imageData = file_get_contents($headerImagePath);
            $base64Image = 'data:image/png;base64,' . base64_encode($imageData);
        } else {
            $base64Image = '';
        }
    @endphp
    @if($base64Image)
    <img src="{{ $base64Image }}" alt="Hospital Header" class="pdf-header-image">
    @endif

    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Salary Report</p>
        <p>Generated on: {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="info-section">
        @if($employee)
            <div class="info-row">
                <span class="info-label">Employee:</span>
                <span>{{ $employee->full_name ?? 'N/A' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Role:</span>
                <span>{{ $employee->user->role ?? ($employee->role ?? 'N/A') }}</span>
            </div>
            @if($employee->department)
                <div class="info-row">
                    <span class="info-label">Department:</span>
                    <span>{{ $employee->department->name ?? 'N/A' }}</span>
                </div>
            @endif
        @else
            <div class="info-row">
                <span class="info-label">Report Type:</span>
                <span>All Employees</span>
            </div>
        @endif
        <div class="info-row">
            <span class="info-label">Year:</span>
            <span>{{ $year }}</span>
        </div>
        @if($start_month && $end_month)
            <div class="info-row">
                <span class="info-label">Period:</span>
                <span>{{ date('F', mktime(0, 0, 0, $start_month, 1)) }} - {{ date('F', mktime(0, 0, 0, $end_month, 1)) }}</span>
            </div>
        @elseif($start_month)
            <div class="info-row">
                <span class="info-label">From Month:</span>
                <span>{{ date('F', mktime(0, 0, 0, $start_month, 1)) }}</span>
            </div>
        @elseif($end_month)
            <div class="info-row">
                <span class="info-label">To Month:</span>
                <span>{{ date('F', mktime(0, 0, 0, $end_month, 1)) }}</span>
            </div>
        @else
            <div class="info-row">
                <span class="info-label">Period:</span>
                <span>All Months</span>
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                @if(!$employee)
                    <th>Employee</th>
                    <th>Role</th>
                @endif
                <th>Period</th>
                <th>Type</th>
                <th class="text-right">Amount</th>
                <th class="text-center">Payment Status</th>
                <th class="text-center">Approval Status</th>
                <th>Payment Date</th>
                <th>Created By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($salaries as $salary)
                <tr>
                    @if(!$employee)
                        <td>{{ $salary->employee->full_name ?? ($salary->employee->user->first_name . ' ' . $salary->employee->user->last_name) ?? 'N/A' }}</td>
                        <td>{{ $salary->employee->user->role ?? ($salary->employee->role ?? 'N/A') }}</td>
                    @endif
                    <td>{{ $salary->month_name }} {{ $salary->year }}</td>
                    <td>{{ $salary->employee->employment_type ?? 'Salary' }}</td>
                    <td class="text-right">
                        @if(isset($salary->type) && $salary->type === 'missing')
                            <span style="color: #999;">$0.00</span>
                        @else
                            ${{ number_format($salary->amount ?? 0, 2) }}
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="status-badge {{ $salary->payment_status === 'paid' ? 'status-paid' : 'status-unpaid' }}">
                            {{ ucfirst($salary->payment_status) }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if(isset($salary->type) && $salary->type === 'expense')
                            <span class="status-badge" style="background-color: #d1ecf1; color: #0c5460;">N/A</span>
                        @elseif(isset($salary->type) && $salary->type === 'missing')
                            <span class="status-badge" style="background-color: #f8d7da; color: #721c24;">N/A</span>
                        @elseif($salary->approval_status === 'approved')
                            <span class="status-badge status-approved">Approved</span>
                        @elseif($salary->approval_status === 'rejected')
                            <span class="status-badge status-rejected">Rejected</span>
                        @else
                            <span class="status-badge status-pending">Pending</span>
                        @endif
                    </td>
                    <td>{{ $salary->payment_date ? (is_object($salary->payment_date) && method_exists($salary->payment_date, 'format') ? $salary->payment_date->format('M d, Y') : \Carbon\Carbon::parse($salary->payment_date)->format('M d, Y')) : 'N/A' }}</td>
                    <td>{{ $salary->createdBy->name ?? ($salary->created_by->name ?? 'N/A') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $employee ? '8' : '10' }}" class="text-center">No salary records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <h3 style="margin-top: 0;">Summary</h3>
        <div class="summary-row">
            <span><strong>Total Records:</strong></span>
            <span>{{ $salaries->count() }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Total Amount:</strong></span>
            <span>${{ number_format($salaries->sum('amount'), 2) }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Paid Amount:</strong></span>
            <span>${{ number_format($salaries->where('payment_status', 'paid')->sum('amount'), 2) }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Unpaid Amount:</strong></span>
            <span>${{ number_format($salaries->where('payment_status', 'unpaid')->sum('amount'), 2) }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Approved Records:</strong></span>
            <span>{{ $salaries->where('approval_status', 'approved')->count() }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Pending Approval:</strong></span>
            <span>{{ $salaries->where('approval_status', 'pending')->count() }}</span>
        </div>
    </div>

    <div class="footer">
        <p>This is a computer-generated report. No signature required.</p>
        <p>Generated by: {{ auth()->user()->name ?? 'System' }} on {{ date('F d, Y h:i A') }}</p>
    </div>
</body>
</html>






