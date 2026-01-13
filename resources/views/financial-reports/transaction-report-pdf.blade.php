<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Transaction Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 24px;
            color: #667eea;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            color: #666;
        }
        .report-info {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .report-info-left, .report-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .report-info-right {
            text-align: right;
        }
        .summary-section {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .summary-grid {
            display: table;
            width: 100%;
            margin-top: 10px;
        }
        .summary-item {
            display: table-cell;
            width: 25%;
            padding: 10px;
            text-align: center;
            background: white;
            margin: 0 5px;
            border-radius: 3px;
        }
        .summary-item-label {
            font-size: 9px;
            color: #666;
            margin-bottom: 5px;
        }
        .summary-item-value {
            font-size: 16px;
            font-weight: bold;
        }
        .income { color: #10b981; }
        .expense { color: #ef4444; }
        .profit { color: #3b82f6; }
        .transactions { color: #6366f1; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 9px;
        }
        table thead {
            background: #667eea;
            color: white;
        }
        table th {
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
        }
        table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        table tbody tr:nth-child(even) {
            background: #f9fafb;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-income {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-expense {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-transfer-in {
            background: #dbeafe;
            color: #1e40af;
        }
        .badge-transfer-out {
            background: #fef3c7;
            color: #92400e;
        }
        .amount-positive {
            color: #10b981;
            font-weight: bold;
        }
        .amount-negative {
            color: #ef4444;
            font-weight: bold;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 8px;
        }
        .module-group {
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .module-header {
            background: #667eea;
            color: white;
            padding: 8px 10px;
            font-weight: bold;
            font-size: 10px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Financial Transaction Report</p>
    </div>

    <div class="report-info">
        <div class="report-info-left">
            <p><strong>Report Period:</strong></p>
            <p>From: {{ $startDate->format('M d, Y') }}</p>
            <p>To: {{ $endDate->format('M d, Y') }}</p>
        </div>
        <div class="report-info-right">
            @if($selectedAccount)
            <p><strong>Account:</strong> {{ $selectedAccount->account_name }}</p>
            @else
            <p><strong>Account:</strong> All Accounts</p>
            @endif
            <p><strong>Generated:</strong> {{ now()->format('M d, Y H:i') }}</p>
        </div>
    </div>

    <!-- Summary Section -->
    <div class="summary-section">
        <h2 style="font-size: 14px; margin-bottom: 10px; color: #1f2937;">Financial Summary</h2>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-item-label">Total Income</div>
                <div class="summary-item-value income">${{ number_format($totalIncome, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Total Expenses</div>
                <div class="summary-item-value expense">${{ number_format($totalExpenses, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Net Profit</div>
                <div class="summary-item-value profit">${{ number_format($netProfit, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Transactions</div>
                <div class="summary-item-value transactions">{{ $transactions->count() }}</div>
            </div>
        </div>
    </div>

    <!-- Income by Module Summary Table -->
    @if(isset($incomeByModule) && $incomeByModule->count() > 0)
    <div style="margin-top: 20px; margin-bottom: 20px;">
        <h2 style="font-size: 14px; margin-bottom: 10px; color: #1f2937; font-weight: bold;">Income by Module</h2>
        <table style="margin-top: 10px;">
            <thead>
                <tr>
                    <th style="background: #667eea; color: white; padding: 10px 8px; text-align: left;">Module</th>
                    <th style="background: #667eea; color: white; padding: 10px 8px; text-align: right;">Total Income</th>
                    <th style="background: #667eea; color: white; padding: 10px 8px; text-align: center;">Transactions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($incomeByModule as $item)
                <tr>
                    <td style="padding: 8px; font-weight: bold;">{{ $item['module'] }}</td>
                    <td style="padding: 8px; text-align: right; color: #10b981; font-weight: bold;">${{ number_format($item['total'], 2) }}</td>
                    <td style="padding: 8px; text-align: center;">{{ $item['count'] }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #f3f4f6; font-weight: bold;">
                    <td style="padding: 10px 8px; border-top: 2px solid #667eea;">Total</td>
                    <td style="padding: 10px 8px; text-align: right; border-top: 2px solid #667eea; color: #10b981; font-size: 11px;">${{ number_format($totalIncome, 2) }}</td>
                    <td style="padding: 10px 8px; text-align: center; border-top: 2px solid #667eea;">{{ $transactions->whereIn('transaction_type', ['income', 'transfer_in'])->count() }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    <!-- Transactions by Module -->
    @php
        $groupedByModule = $transactions->groupBy('source_type');
        $moduleNames = [
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\Admission' => 'Admission',
            'App\\Models\\EmergencyBilling' => 'Emergency Billing',
            'App\\Models\\PharmacySale' => 'Pharmacy Sale',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Invoice',
            'App\\Models\\Prescription' => 'Prescription',
            'App\\Models\\Invoice' => 'Invoice',
        ];
    @endphp

    @foreach($groupedByModule as $sourceType => $moduleTransactions)
    <div class="module-group">
        <div class="module-header">
            {{ $moduleNames[$sourceType] ?? 'Other' }} ({{ $moduleTransactions->count() }} transactions)
        </div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Account</th>
                    <th>Type</th>
                    <th>Source</th>
                    <th>Patient</th>
                    <th style="text-align: right;">Amount</th>
                    <th>Created By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($moduleTransactions as $transaction)
                <tr>
                    <td>{{ $transaction->transaction_date->format('M d, Y H:i') }}</td>
                    <td>{{ $transaction->account->account_name ?? 'N/A' }}</td>
                    <td>
                        @php
                            $badgeClass = 'badge-income';
                            if ($transaction->transaction_type === 'expense') $badgeClass = 'badge-expense';
                            elseif ($transaction->transaction_type === 'transfer_in') $badgeClass = 'badge-transfer-in';
                            elseif ($transaction->transaction_type === 'transfer_out') $badgeClass = 'badge-transfer-out';
                        @endphp
                        <span class="badge {{ $badgeClass }}">
                            {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                        </span>
                    </td>
                    <td>{{ $transaction->source_name ?? 'N/A' }}</td>
                    <td>
                        @if($transaction->patient)
                            {{ $transaction->patient->first_name }} {{ $transaction->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </td>
                    <td style="text-align: right;" class="{{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'amount-positive' : 'amount-negative' }}">
                        {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                    </td>
                    <td>{{ $transaction->creator->name ?? 'System' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #f3f4f6; font-weight: bold;">
                    <td colspan="5" style="text-align: right;">Module Total:</td>
                    <td style="text-align: right;">
                        @php
                            $moduleIncome = $moduleTransactions->whereIn('transaction_type', ['income', 'transfer_in'])->sum('amount');
                            $moduleExpense = $moduleTransactions->whereIn('transaction_type', ['expense', 'transfer_out'])->sum('amount');
                            $moduleNet = $moduleIncome - $moduleExpense;
                        @endphp
                        <span class="{{ $moduleNet >= 0 ? 'amount-positive' : 'amount-negative' }}">
                            ${{ number_format($moduleNet, 2) }}
                        </span>
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endforeach

    <!-- All Transactions Table (if not grouped) -->
    @if($groupedByModule->count() === 0)
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Account</th>
                <th>Type</th>
                <th>Source</th>
                <th>Patient</th>
                <th style="text-align: right;">Amount</th>
                <th>Created By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $transaction)
            <tr>
                <td>{{ $transaction->transaction_date->format('M d, Y H:i') }}</td>
                <td>{{ $transaction->account->account_name ?? 'N/A' }}</td>
                <td>
                    @php
                        $badgeClass = 'badge-income';
                        if ($transaction->transaction_type === 'expense') $badgeClass = 'badge-expense';
                        elseif ($transaction->transaction_type === 'transfer_in') $badgeClass = 'badge-transfer-in';
                        elseif ($transaction->transaction_type === 'transfer_out') $badgeClass = 'badge-transfer-out';
                    @endphp
                    <span class="badge {{ $badgeClass }}">
                        {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                    </span>
                </td>
                <td>{{ $transaction->source_name ?? 'N/A' }}</td>
                <td>
                    @if($transaction->patient)
                        {{ $transaction->patient->first_name }} {{ $transaction->patient->last_name }}
                    @else
                        N/A
                    @endif
                </td>
                <td style="text-align: right;" class="{{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'amount-positive' : 'amount-negative' }}">
                    {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                </td>
                <td>{{ $transaction->creator->name ?? 'System' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">
        <p>Generated on {{ now()->format('M d, Y H:i A') }} | Hospital Management System</p>
        <p>This is a computer-generated report. No signature required.</p>
    </div>
</body>
</html>

