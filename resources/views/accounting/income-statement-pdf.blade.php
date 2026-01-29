<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Statement</title>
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
            margin-bottom: 15px;
            text-align: center;
        }
        .pdf-header-image img {
            width: 100% !important;
            max-width: 100% !important;
            height: 80px !important;
            display: block;
            margin: 0 auto !important;
            padding: 0 !important;
            object-fit: contain;
        }
        .content-wrapper {
            padding: 0 20px 40px 20px;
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
        .period-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .period-info-label {
            font-size: 10px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .period-info-value {
            font-size: 14px;
            font-weight: bold;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 15px;
            font-size: 14px;
            font-weight: bold;
            border-radius: 4px 4px 0 0;
        }
        .section-content {
            border: 1px solid #e5e7eb;
            border-top: none;
            padding: 10px;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 10px;
            border-bottom: 1px solid #f3f4f6;
        }
        .item-row:last-child {
            border-bottom: none;
        }
        .item-label {
            font-weight: 500;
            color: #374151;
        }
        .item-value {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: #1e293b;
        }
        .total-row {
            background: #f3f4f6;
            padding: 10px;
            margin-top: 5px;
            border-top: 2px solid #2563eb;
            border-radius: 0 0 4px 4px;
        }
        .total-row .item-label {
            font-weight: bold;
            font-size: 13px;
        }
        .total-row .item-value {
            font-weight: bold;
            font-size: 13px;
        }
        .net-income {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 15px;
            margin-top: 20px;
            border-radius: 8px;
        }
        .net-income .item-label {
            color: white;
            font-size: 16px;
        }
        .net-income .item-value {
            color: white;
            font-size: 18px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <!-- Beautiful Header Image -->
    <div class="pdf-header-image">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header">
    </div>

    <div class="content-wrapper">
        <div class="report-header">
            <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
            <h2>Income Statement (Profit and Loss)</h2>
        </div>

        <div class="period-info">
            <div class="period-info-label">Period</div>
            <div class="period-info-value">
                {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('F d, Y') }} 
                to {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('F d, Y') }}
            </div>
        </div>

        <!-- Income Section -->
        <div class="section">
            <div class="section-title">INCOME</div>
            <div class="section-content">
                <div class="item-row">
                    <span class="item-label">Surgeries</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['surgeries'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Lab Services</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['lab'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Radiology Services</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['radiology'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Appointments</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['appointments'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Admissions</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['admissions'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Pharmacy Sales</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['pharmacy'], 2) }}</span>
                </div>
                <div class="item-row">
                    <span class="item-label">Emergency Services</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['breakdown']['emergency'], 2) }}</span>
                </div>
                <div class="total-row">
                    <span class="item-label">Total Income</span>
                    <span class="item-value">${{ number_format($incomeStatement['revenue']['total'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Cost of Sales -->
        <div class="section">
            <div class="section-content">
                <div class="item-row">
                    <span class="item-label">Cost of Sales</span>
                    <span class="item-value">${{ number_format($incomeStatement['cost_of_sales'], 2) }}</span>
                </div>
                <div class="total-row">
                    <span class="item-label">Gross Profit</span>
                    <span class="item-value">${{ number_format($incomeStatement['gross_profit'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Expenses Section -->
        <div class="section">
            <div class="section-title">EXPENSES</div>
            <div class="section-content">
                @if(isset($incomeStatement['operating_expenses']['expense_accounts']) && $incomeStatement['operating_expenses']['expense_accounts']->count() > 0)
                    @foreach($incomeStatement['operating_expenses']['expense_accounts'] as $expenseAccount)
                    <div class="item-row">
                        <span class="item-label">
                            {{ $expenseAccount['account_name'] }}
                            @if($expenseAccount['account_code'] && $expenseAccount['account_code'] !== 'N/A')
                            <span style="font-size: 9px; color: #666;">({{ $expenseAccount['account_code'] }})</span>
                            @endif
                        </span>
                        <span class="item-value">${{ number_format(abs($expenseAccount['balance']), 2) }}</span>
                    </div>
                    @endforeach
                @else
                    <div class="item-row">
                        <span class="item-label">No expenses recorded</span>
                        <span class="item-value">$0.00</span>
                    </div>
                @endif
                <div class="total-row">
                    <span class="item-label">Total Expenses</span>
                    <span class="item-value">${{ number_format(abs($incomeStatement['operating_expenses']['expense_accounts']->sum('balance') ?? 0), 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Net Income -->
        <div class="net-income">
            <div class="item-row">
                <span class="item-label">Net Income</span>
                <span class="item-value">${{ number_format($incomeStatement['net_income'], 2) }}</span>
            </div>
        </div>

        <div class="footer">
            <p>Hospital Management System | Income Statement | Generated on {{ now()->format('F d, Y \a\t h:i A') }}</p>
        </div>
    </div>
</body>
</html>

