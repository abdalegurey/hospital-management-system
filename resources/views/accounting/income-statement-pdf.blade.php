<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Statement</title>
    <style>
        @page { size: Letter portrait; margin: 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; }
        .pdf-header { width: 100%; margin-bottom: 8px; }
        .pdf-header img { width: 100%; height: 70px; object-fit: contain; display: block; }
        .header { border-bottom: 1px solid #d1d5db; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 20px; font-weight: bold; margin: 0; }
        .subtitle { margin: 2px 0; color: #4b5563; }
        .line { display: table; width: 100%; padding: 3px 0; border-bottom: 1px solid #f0f0f0; }
        .label, .amount { display: table-cell; }
        .amount { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .section { background: #eef2f7; font-weight: bold; text-transform: uppercase; padding: 5px 7px; margin-top: 10px; border: 1px solid #d1d5db; }
        .indent-1 { padding-left: 12px; }
        .total { font-weight: bold; border-top: 1px solid #9ca3af; margin-top: 4px; }
        .grand { font-weight: bold; border-top: 2px solid #4b5563; margin-top: 5px; padding-top: 5px; font-size: 12px; }
        .footer { margin-top: 12px; text-align: center; color: #6b7280; font-size: 9px; }
    </style>
</head>
<body>
    <div class="pdf-header">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Header">
    </div>

    @php
        $revenue = $incomeStatement['revenue'] ?? [];
        $rev = $revenue['breakdown'] ?? [];
        $exp = $incomeStatement['operating_expenses']['breakdown'] ?? [];
        $generalExpenses = (float) ($exp['expenses'] ?? 0);
        $salaryExpenses = (float) ($exp['salaries'] ?? 0);
        $inventoryAdjustmentLoss = (float) ($exp['inventory_adjustment_loss'] ?? 0);
        $depreciation = (float) ($incomeStatement['operating_expenses']['depreciation'] ?? 0);
        $otherExpenses = (float) ($exp['other'] ?? 0);
        $generalExpenseDetails = $exp['expense_details'] ?? [];
    @endphp

    <div class="header">
        <p class="title">Profit and Loss (Income Statement)</p>
        <p class="subtitle">Period: {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('M d, Y') }} to {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('M d, Y') }}</p>
        <p class="subtitle">Generated on {{ now()->format('M d, Y h:i A') }}</p>
    </div>

    <div class="section">Income</div>
    <div class="line"><span class="label indent-1">Surgeries</span><span class="amount">${{ number_format((float)($rev['surgeries'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label indent-1">Lab Services</span><span class="amount">${{ number_format((float)($rev['lab'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label indent-1">Radiology Services</span><span class="amount">${{ number_format((float)($rev['radiology'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label indent-1">Appointments</span><span class="amount">${{ number_format((float)($rev['appointments'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label indent-1">Admissions</span><span class="amount">${{ number_format((float)($rev['admissions'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label indent-1">Pharmacy Sales</span><span class="amount">${{ number_format((float)($rev['pharmacy'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label">Gross Revenue</span><span class="amount">${{ number_format((float)($revenue['gross'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label">Sales Discounts</span><span class="amount">-${{ number_format((float)($revenue['sales_discounts'] ?? 0), 2) }}</span></div>
    <div class="line total"><span class="label">Net Revenue</span><span class="amount">${{ number_format((float)($revenue['net'] ?? 0), 2) }}</span></div>

    <div class="line"><span class="label">Cost of Sales</span><span class="amount">${{ number_format((float)($incomeStatement['cost_of_sales'] ?? 0), 2) }}</span></div>
    <div class="line grand"><span class="label">Gross Profit</span><span class="amount">${{ number_format((float)($incomeStatement['gross_profit'] ?? 0), 2) }}</span></div>

    <div class="section">Expenses</div>
    <div class="line"><span class="label indent-1">General Expenses</span><span class="amount">-${{ number_format($generalExpenses, 2) }}</span></div>
    @if(!empty($generalExpenseDetails))
        @foreach($generalExpenseDetails as $detail)
            <div class="line">
                <span class="label indent-1">
                    @if(!empty($detail['expense_type']))
                        <strong>{{ $detail['expense_type'] }}</strong>:
                    @endif
                    {{ $detail['description'] ?? 'Expense item' }}
                </span>
                <span class="amount">-${{ number_format((float) ($detail['amount'] ?? 0), 2) }}</span>
            </div>
        @endforeach
    @endif
    @if($salaryExpenses > 0)
    <div class="line"><span class="label indent-1">Salaries & Wages</span><span class="amount">-${{ number_format($salaryExpenses, 2) }}</span></div>
    @endif
    @if($inventoryAdjustmentLoss > 0)
    <div class="line"><span class="label indent-1">Inventory Adjustment Loss</span><span class="amount">-${{ number_format($inventoryAdjustmentLoss, 2) }}</span></div>
    @endif
    @if($depreciation > 0)
    <div class="line"><span class="label indent-1">Depreciation</span><span class="amount">-${{ number_format($depreciation, 2) }}</span></div>
    @endif
    @if($otherExpenses > 0)
    <div class="line"><span class="label indent-1">Other Expenses</span><span class="amount">-${{ number_format($otherExpenses, 2) }}</span></div>
    @endif
    <div class="line total"><span class="label">Total Expense</span><span class="amount">-${{ number_format((float)($incomeStatement['operating_expenses']['total'] ?? 0), 2) }}</span></div>

    <div class="line total"><span class="label">Net Operating Income</span><span class="amount">${{ number_format((float)($incomeStatement['net_income'] ?? 0), 2) }}</span></div>
    <div class="line"><span class="label">Other Income</span><span class="amount">$0.00</span></div>
    <div class="line"><span class="label">Other Expense</span><span class="amount">$0.00</span></div>
    <div class="line total"><span class="label">Net Other Income</span><span class="amount">$0.00</span></div>
    <div class="line grand"><span class="label">Net Income</span><span class="amount">${{ number_format((float)($incomeStatement['net_income'] ?? 0), 2) }}</span></div>

    <div class="footer">Hospital Management System - Accounting Department</div>
</body>
</html>
