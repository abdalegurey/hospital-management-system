<!DOCTYPE html>
<html>
<head>
    <title>Salary Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .stats { margin-top: 20px; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <h2>Salary Report</h2>
        <p><strong>Period:</strong> 
            @if(isset($filters['month']))
                {{ date('F', mktime(0, 0, 0, $filters['month'], 1)) }}
            @else
                All Months
            @endif
            {{ $filters['year'] ?? date('Y') }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Period</th>
                <th>Type</th>
                <th class="text-right">Amount</th>
                <th>Status</th>
                <th>Payment Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($salaries as $salary)
                <tr>
                    <td>{{ $salary->employee->full_name }}</td>
                    <td>{{ $salary->month_name }} {{ $salary->year }}</td>
                    <td>{{ $salary->employee->employment_type }}</td>
                    <td class="text-right">${{ number_format($salary->amount, 2) }}</td>
                    <td>{{ ucfirst($salary->payment_status) }}</td>
                    <td>{{ $salary->payment_date ? $salary->payment_date->format('M d, Y') : 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="stats">
        <h3>Summary Statistics</h3>
        <p><strong>Total Records:</strong> {{ $stats['total_records'] }}</p>
        <p><strong>Paid:</strong> {{ $stats['paid'] }}</p>
        <p><strong>Unpaid:</strong> {{ $stats['unpaid'] }}</p>
        <p><strong>Total Paid Amount:</strong> ${{ number_format($stats['total_paid_amount'], 2) }}</p>
        <p><strong>Total Unpaid Amount:</strong> ${{ number_format($stats['total_unpaid_amount'], 2) }}</p>
    </div>

    <div class="footer">
        <p>Generated on: {{ $generated_at->format('M d, Y H:i:s') }}</p>
    </div>
</body>
</html>






