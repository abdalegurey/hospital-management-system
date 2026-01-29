<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Salary Report</title>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page { margin: 0; }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10.5px;
            line-height: 1.35;
            color: #1f2937;
        }

        /* HEADER IMAGE */
        .pdf-header {
            border-bottom: 2px solid #2563eb;
        }

        .pdf-header img {
            width: 100%;
            height: 55px;
            object-fit: contain;
            display: block;
        }

        /* CONTENT */
        .container {
            padding: 8px 14px 18px;
        }

        /* TITLE */
        .title {
            text-align: center;
            margin-bottom: 8px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 4px;
        }

        .title h1 {
            font-size: 18px;
            color: #1e40af;
            letter-spacing: 0.8px;
        }

        .title h2 {
            font-size: 13px;
            color: #64748b;
            font-weight: normal;
        }

        /* INFO BAR */
        .info {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 6px 10px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .info div {
            min-width: 120px;
            font-size: 10px;
        }

        .info span {
            display: block;
            font-size: 12px;
            font-weight: bold;
        }

        /* SUMMARY */
        .summary {
            display: flex;
            gap: 6px;
            margin-bottom: 10px;
        }

        .box {
            flex: 1;
            padding: 6px;
            border-radius: 6px;
            text-align: center;
            font-size: 9px;
            font-weight: 600;
        }

        .box span {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-top: 2px;
        }

        .total { background: #eff6ff; color: #1e40af; border: 1px solid #3b82f6; }
        .paid { background: #ecfdf5; color: #065f46; border: 1px solid #10b981; }
        .unpaid { background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; }

        /* TABLE */
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        }

        thead {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #fff;
        }

        th {
            padding: 6px;
            font-size: 9px;
            text-transform: uppercase;
            text-align: left;
        }

        td {
            padding: 6px;
            font-size: 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        .right { text-align: right; font-weight: bold; }
        .center { text-align: center; }

        /* BADGES */
        .badge {
            padding: 3px 7px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            display: inline-block;
        }

        .b-paid { background: #d1fae5; color: #065f46; }
        .b-unpaid { background: #fef3c7; color: #92400e; }
        .b-approved { background: #dbeafe; color: #1e40af; }
        .b-pending { background: #fde68a; color: #92400e; }
        .b-rejected { background: #fee2e2; color: #991b1b; }

        /* FOOTER */
        .footer {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #64748b;
        }

        .pdf-footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            padding: 4px;
            border-top: 1px solid #e5e7eb;
            background: #fff;
            color: #6b7280;
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <div class="pdf-header">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}">
    </div>

    <div class="container">

        <!-- TITLE -->
        <div class="title">
            <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
            <h2>Salary Report</h2>
        </div>

        <!-- INFO -->
        <div class="info">
            <div>Year <span>{{ $filters['year'] ?? date('Y') }}</span></div>
            <div>Month <span>{{ isset($filters['month']) ? date('F', mktime(0,0,0,$filters['month'],1)) : 'All' }}</span></div>
            <div>Status <span>{{ ucfirst($filters['payment_status'] ?? 'All') }}</span></div>
            <div>Generated <span>{{ $generated_at->format('M d, Y') }}</span></div>
        </div>

        <!-- SUMMARY -->
        <div class="summary">
            <div class="box total">Total<span>{{ $stats['total_records'] ?? 0 }}</span></div>
            <div class="box paid">Paid<span>{{ $stats['paid'] ?? 0 }}</span></div>
            <div class="box unpaid">Unpaid<span>{{ $stats['unpaid'] ?? 0 }}</span></div>
            <div class="box paid">Paid $<span>{{ number_format($stats['total_paid_amount'] ?? 0,2) }}</span></div>
            <div class="box unpaid">Unpaid $<span>{{ number_format($stats['total_unpaid_amount'] ?? 0,2) }}</span></div>
        </div>

        <!-- TABLE -->
        <table>
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Role</th>
                    <th>Period</th>
                    <th class="right">Amount</th>
                    <th class="center">Payment</th>
                    <th class="center">Approval</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salaries as $salary)
                <tr>
                    <td>{{ $salary->employee->full_name ?? 'N/A' }}</td>
                    <td>{{ $salary->employee->role ?? 'N/A' }}</td>
                    <td>{{ $salary->month_name }} {{ $salary->year }}</td>
                    <td class="right">${{ number_format($salary->amount ?? 0,2) }}</td>
                    <td class="center">
                        <span class="badge {{ $salary->payment_status === 'paid' ? 'b-paid' : 'b-unpaid' }}">
                            {{ ucfirst($salary->payment_status ?? 'Unpaid') }}
                        </span>
                    </td>
                    <td class="center">
                        <span class="badge b-{{ $salary->approval_status ?? 'pending' }}">
                            {{ ucfirst($salary->approval_status ?? 'Pending') }}
                        </span>
                    </td>
                    <td>{{ $salary->payment_date ? \Carbon\Carbon::parse($salary->payment_date)->format('M d') : 'N/A' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="center">No salary records found</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- FOOTER INFO -->
        <div class="footer">
            <div>Total Amount: ${{ number_format($salaries->sum('amount'),2) }}</div>
            <div>Generated by {{ auth()->user()->name ?? 'System' }}</div>
        </div>

    </div>

    <!-- PDF FOOTER -->
    <div class="pdf-footer">
        Hospital Management System | Salary Report | Page {PAGENO}
    </div>

</body>
</html>
