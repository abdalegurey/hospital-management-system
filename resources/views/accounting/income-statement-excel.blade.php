<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Income Statement Export</title>
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 13px; }
        th, td { border: 1px solid #000; padding: 6px 8px; }
        .title { font-size: 18px; font-weight: bold; text-align: center; background: #f2f2f2; }
        .subtitle { font-weight: bold; text-align: center; background: #fafafa; }
        .section { font-weight: bold; text-transform: uppercase; background: #e6e6e6; }
        .label { text-align: left; }
        .amount { text-align: right; }
        .indent-1 { padding-left: 20px; }
        .indent-2 { padding-left: 36px; }
        .total { font-weight: bold; border-top: 2px solid #000; border-bottom: 2px solid #000; background: #f9f9f9; }
        .strong { font-weight: bold; }
    </style>
</head>
<body>
    @php
        $rev = $incomeStatement['revenue']['breakdown'] ?? [];
        $payment = $incomeStatement['revenue']['payment_status'] ?? [];
        $exp = $incomeStatement['operating_expenses']['breakdown'] ?? [];
        $expenseDetails = $exp['expense_details'] ?? [];
        $otherExpenseDetails = $exp['other_expense_details'] ?? [];
        $fmt = fn($v) => number_format((float)$v, 2);
    @endphp

    <table>
        <tr><th colspan="3" class="title">PROFIT AND LOSS (INCOME STATEMENT)</th></tr>
        <tr><th colspan="3" class="subtitle">PERIOD: {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('m/d/Y') }} TO {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('m/d/Y') }}</th></tr>
        <tr>
            <th class="label">Line Item</th>
            <th class="label">Details</th>
            <th class="amount">Amount</th>
        </tr>

        <tr><td class="section" colspan="3">Income</td></tr>
        @foreach([
            'surgeries' => 'Surgeries',
            'lab' => 'Lab Services',
            'radiology' => 'Radiology Services',
            'appointments' => 'Appointments',
            'transplant_appointments' => 'Appointment Transplant Hair Income',
            'transplant_services' => 'Services Transplant Hair Income',
            'admissions' => 'Admissions',
            'pharmacy' => 'Pharmacy Sales',
            'emergency' => 'Emergency Services',
            'other' => 'Other Services',
        ] as $key => $label)
            <tr>
                <td class="label indent-1">{{ $label }}</td>
                <td class="label">
                    @if(isset($payment[$key]))
                        Paid: ${{ $fmt($payment[$key]['paid'] ?? 0) }} | Unpaid: ${{ $fmt($payment[$key]['unpaid'] ?? 0) }} | Partial: ${{ $fmt($payment[$key]['partial'] ?? 0) }}
                    @endif
                </td>
                <td class="amount">${{ $fmt($rev[$key] ?? 0) }}</td>
            </tr>
        @endforeach
        <tr><td class="label">Gross Revenue</td><td></td><td class="amount">${{ $fmt($incomeStatement['revenue']['gross'] ?? 0) }}</td></tr>
        <tr><td class="label">Sales Discounts</td><td></td><td class="amount">-${{ $fmt($incomeStatement['revenue']['sales_discounts'] ?? 0) }}</td></tr>
        <tr class="total"><td class="label">Net Revenue</td><td></td><td class="amount">${{ $fmt($incomeStatement['revenue']['net'] ?? 0) }}</td></tr>

        <tr><td class="label strong">Cost of Sales</td><td></td><td class="amount">${{ $fmt($incomeStatement['cost_of_sales'] ?? 0) }}</td></tr>
        <tr class="total"><td class="label strong">Gross Profit</td><td></td><td class="amount">${{ $fmt($incomeStatement['gross_profit'] ?? 0) }}</td></tr>

        <tr><td class="section" colspan="3">Expense</td></tr>
        <tr><td class="label indent-1 strong">General Expenses</td><td></td><td class="amount">-${{ $fmt($exp['expenses'] ?? 0) }}</td></tr>
        @foreach($expenseDetails as $detail)
            <tr>
                <td class="label indent-2">{{ $detail['expense_type'] ?? 'Expense' }}</td>
                <td class="label">{{ $detail['description'] ?? '' }}</td>
                <td class="amount">-${{ $fmt($detail['amount'] ?? 0) }}</td>
            </tr>
        @endforeach
        @if(($exp['salaries'] ?? 0) > 0)
            <tr><td class="label indent-1">Salaries & Wages</td><td></td><td class="amount">-${{ $fmt($exp['salaries']) }}</td></tr>
        @endif
        @if(($exp['inventory_adjustment_loss'] ?? 0) > 0)
            <tr><td class="label indent-1">Inventory Adjustment Loss</td><td></td><td class="amount">-${{ $fmt($exp['inventory_adjustment_loss']) }}</td></tr>
        @endif
        @if(($incomeStatement['operating_expenses']['depreciation'] ?? 0) > 0)
            <tr><td class="label indent-1">Depreciation</td><td></td><td class="amount">-${{ $fmt($incomeStatement['operating_expenses']['depreciation']) }}</td></tr>
        @endif
        @if(($exp['other'] ?? 0) > 0)
            <tr><td class="label indent-1 strong">Other Expenses</td><td></td><td class="amount">-${{ $fmt($exp['other']) }}</td></tr>
            @foreach($otherExpenseDetails as $detail)
                <tr>
                    <td class="label indent-2">Other</td>
                    <td class="label">{{ $detail['description'] ?? '' }}</td>
                    <td class="amount">-${{ $fmt($detail['amount'] ?? 0) }}</td>
                </tr>
            @endforeach
        @endif
        <tr class="total"><td class="label">Total Expense</td><td></td><td class="amount">-${{ $fmt($incomeStatement['operating_expenses']['total'] ?? 0) }}</td></tr>

        <tr class="total"><td class="label">Net Operating Income</td><td></td><td class="amount">${{ $fmt($incomeStatement['net_income'] ?? 0) }}</td></tr>
        <tr><td class="label">Other Income</td><td></td><td class="amount">$0.00</td></tr>
        <tr><td class="label">Other Expense</td><td></td><td class="amount">$0.00</td></tr>
        <tr class="total"><td class="label">Net Other Income</td><td></td><td class="amount">$0.00</td></tr>
        <tr class="total"><td class="label strong">Net Income</td><td></td><td class="amount">${{ $fmt($incomeStatement['net_income'] ?? 0) }}</td></tr>
    </table>
</body>
</html>
