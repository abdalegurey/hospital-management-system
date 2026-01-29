<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Volunteer Payments Report</title>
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
            font-size: 10.5px;
            line-height: 1.4;
            color: #333;
        }

        /* ===== HEADER IMAGE ===== */
        .pdf-header-image {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            text-align: center;
        }

        .pdf-header-image img {
            width: 100%;
            height: 55px;
            object-fit: contain;
            display: block;
        }

        /* ===== WRAPPER ===== */
        .content-wrapper {
            padding: 8px 15px 20px;
        }

        /* ===== REPORT HEADER ===== */
        .report-header {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #2563eb;
        }

        .report-header h1 {
            font-size: 18px;
            color: #1e40af;
            margin: 4px 0;
            letter-spacing: 0.5px;
        }

        .report-header h2 {
            font-size: 13px;
            color: #64748b;
            margin: 2px 0;
            font-weight: normal;
        }

        /* ===== REPORT INFO ===== */
        .report-info {
            background: #4f46e5;
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
        }

        .report-info-item {
            flex: 1;
        }

        .report-info-label {
            font-size: 9px;
            text-transform: uppercase;
            opacity: 0.85;
        }

        .report-info-value {
            font-size: 14px;
            font-weight: bold;
        }

        /* ===== SUMMARY CARDS ===== */
        .summary-cards {
            display: flex;
            gap: 6px;
            margin-bottom: 14px;
        }

        .summary-card {
            flex: 1;
            padding: 8px;
            border-radius: 6px;
            text-align: center;
            color: #fff;
        }

        .summary-card-label {
            font-size: 9px;
            text-transform: uppercase;
            opacity: 0.9;
            margin-bottom: 3px;
        }

        .summary-card-value {
            font-size: 15px;
            font-weight: bold;
        }

        /* ===== TABLE ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 6px;
            overflow: hidden;
        }

        thead {
            background: #2563eb;
            color: #fff;
        }

        th {
            padding: 6px 8px;
            font-size: 9.5px;
            text-transform: uppercase;
            text-align: left;
        }

        td {
            padding: 6px 8px;
            font-size: 10px;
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

        /* ===== STATUS ===== */
        .status-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #fff;
        }

        .status-paid {
            background: #10b981;
        }

        .status-unpaid {
            background: #f59e0b;
        }

        /* ===== FOOTER ===== */
        .footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #6b7280;
        }
    </style>
</head>
<body>

<div class="pdf-header-image">
    <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}">
</div>

<div class="content-wrapper">

    <div class="report-header">
        <h1>Hospital Management System</h1>
        <h2>Volunteer Payments Report</h2>
    </div>

    <div class="report-info">
        <div class="report-info-item">
            <div class="report-info-label">Period</div>
            <div class="report-info-value">
                @if(isset($filters['month']) && $filters['month'])
                    {{ date('F', mktime(0,0,0,$filters['month'],1)) }}
                @else
                    All Months
                @endif
                {{ $filters['year'] ?? date('Y') }}
            </div>
        </div>
        <div class="report-info-item text-right">
            <div class="report-info-label">Total Records</div>
            <div class="report-info-value">{{ $stats['total_records'] }}</div>
        </div>
    </div>

    <div class="summary-cards">
        <div class="summary-card" style="background:#10b981">
            <div class="summary-card-label">Paid</div>
            <div class="summary-card-value">{{ $stats['paid'] }}</div>
        </div>
        <div class="summary-card" style="background:#f59e0b">
            <div class="summary-card-label">Unpaid</div>
            <div class="summary-card-value">{{ $stats['unpaid'] }}</div>
        </div>
        <div class="summary-card" style="background:#059669">
            <div class="summary-card-label">Total Paid</div>
            <div class="summary-card-value">${{ number_format($stats['total_paid_amount'],2) }}</div>
        </div>
        <div class="summary-card" style="background:#d97706">
            <div class="summary-card-label">Total Unpaid</div>
            <div class="summary-card-value">${{ number_format($stats['total_unpaid_amount'],2) }}</div>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Employee</th>  
            <th>Period</th>
            <th class="text-right">Amount</th>
            <th>Status</th>
            <th>Payment Date</th>
        </tr>
        </thead>
        <tbody>
        @forelse($volunteerPayments as $payment)
            <tr>
                <td><strong>{{ $payment->employee->full_name ?? 'N/A' }}</strong></td>
                <td>{{ $payment->month_name }} {{ $payment->year }}</td>
                <td class="text-right">${{ number_format($payment->volunteer_amount,2) }}</td>
                <td>
                    <span class="status-badge status-{{ strtolower($payment->payment_status) }}">
                        {{ ucfirst($payment->payment_status) }}
                    </span>
                </td>
                <td>{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y') : 'N/A' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center">No records found</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ $generated_at->format('M d, Y H:i') }}
    </div>

</div>
</body>
</html>
