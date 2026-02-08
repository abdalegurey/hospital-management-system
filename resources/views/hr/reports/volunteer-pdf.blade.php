<!DOCTYPE html>
<html>
<head>
    <title>Volunteer Payments Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            font-family: 'DejaVu Sans', Arial, sans-serif; 
            font-size: 11px; 
            line-height: 1.6;
            color: #333;
            padding: 0;
            margin: 0;
        }
        .pdf-header-image {
            width: 100%;
            height: auto;
            margin-bottom: 15px;
            display: block;
        }
        .header { 
            text-align: center; 
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #4F46E5;
        }
        .header h1 { 
            margin: 0 0 8px 0; 
            font-size: 22px;
            color: #1e293b;
            font-weight: bold;
        }
        .header h2 {
            margin: 5px 0;
            font-size: 18px;
            color: #4F46E5;
            font-weight: 600;
        }
        .header p {
            margin: 8px 0 0 0;
            font-size: 12px;
            color: #64748b;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td { 
            border: 1px solid #e2e8f0; 
            padding: 10px 8px; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(to bottom, #4F46E5, #6366f1);
            color: white;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td {
            background-color: #ffffff;
            font-size: 10px;
        }
        tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        tr:hover td {
            background-color: #f1f5f9;
        }
        .stats { 
            margin-top: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            color: white;
        }
        .stats h3 {
            margin: 0 0 15px 0;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        .stat-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 12px;
            border-radius: 6px;
            backdrop-filter: blur(10px);
        }
        .stat-item strong {
            display: block;
            font-size: 11px;
            margin-bottom: 5px;
            opacity: 0.9;
        }
        .stat-item .stat-value {
            font-size: 18px;
            font-weight: bold;
        }
        .footer { 
            margin-top: 30px; 
            text-align: center; 
            font-size: 9px; 
            color: #64748b;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        .text-right { 
            text-align: right; 
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-paid {
            background-color: #10b981;
            color: white;
        }
        .status-unpaid {
            background-color: #f59e0b;
            color: white;
        }
    </style>
</head>
<body>
    @php
        $headerImagePath = public_path('assets/images/Screenshot 2025-12-24 101443.png');
        $base64Image = '';
        if (file_exists($headerImagePath)) {
            $imageData = file_get_contents($headerImagePath);
            $base64Image = 'data:image/png;base64,' . base64_encode($imageData);
        }
    @endphp
    @if($base64Image)
    <img src="{{ $base64Image }}" alt="Hospital Header" class="pdf-header-image">
    @endif

    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <h2>❤️ Volunteer Payments Report</h2>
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
                <th class="text-right">Volunteer Amount</th>
                <th>Status</th>
                <th>Payment Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($volunteerPayments as $payment)
                <tr>
                    <td><strong>{{ $payment->employee->full_name }}</strong><br><small style="color: #64748b;">{{ $payment->employee->role ?? 'N/A' }}</small></td>
                    <td>{{ $payment->month_name }} {{ $payment->year }}</td>
                    <td class="text-right"><strong>${{ number_format($payment->volunteer_amount, 2) }}</strong></td>
                    <td>
                        <span class="status-badge {{ $payment->payment_status === 'paid' ? 'status-paid' : 'status-unpaid' }}">
                            {{ ucfirst($payment->payment_status) }}
                        </span>
                    </td>
                    <td>{{ $payment->payment_date ? $payment->payment_date->format('M d, Y') : 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="stats">
        <h3>📊 Summary Statistics</h3>
        <div class="stats-grid">
            <div class="stat-item">
                <strong>Total Records</strong>
                <span class="stat-value">{{ $stats['total_records'] }}</span>
            </div>
            <div class="stat-item">
                <strong>Paid</strong>
                <span class="stat-value">{{ $stats['paid'] }}</span>
            </div>
            <div class="stat-item">
                <strong>Unpaid</strong>
                <span class="stat-value">{{ $stats['unpaid'] }}</span>
            </div>
            <div class="stat-item">
                <strong>Total Paid Amount</strong>
                <span class="stat-value">${{ number_format($stats['total_paid_amount'], 2) }}</span>
            </div>
            <div class="stat-item" style="grid-column: span 2;">
                <strong>Total Unpaid Amount</strong>
                <span class="stat-value">${{ number_format($stats['total_unpaid_amount'], 2) }}</span>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>Generated on: {{ $generated_at->format('M d, Y H:i:s') }}</p>
    </div>
</body>
</html>






