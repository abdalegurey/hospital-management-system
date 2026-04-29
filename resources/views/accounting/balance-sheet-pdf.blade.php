<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Balance Sheet - {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</title>
    <style>
        @page {
            size: Letter portrait;
            margin: 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #222;
        }
        .header {
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .subtitle {
            margin: 0;
            color: #4b5563;
            font-size: 11px;
        }
        .meta {
            margin-top: 4px;
            font-size: 10px;
            color: #6b7280;
        }
        .grid {
            width: 100%;
            border-collapse: collapse;
        }
        .grid td {
            vertical-align: top;
            width: 50%;
            padding-right: 10px;
        }
        .block-title {
            background: #eef2f7;
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .line {
            display: table;
            width: 100%;
            padding: 2px 0;
        }
        .label, .amount {
            display: table-cell;
        }
        .label { color: #374151; }
        .amount {
            text-align: right;
            font-family: DejaVu Sans Mono, monospace;
        }
        .indent-1 { padding-left: 12px; }
        .indent-2 { padding-left: 24px; }
        .strong { font-weight: bold; }
        .total {
            border-top: 1px solid #9ca3af;
            margin-top: 4px;
            padding-top: 4px;
            font-weight: bold;
        }
        .grand {
            margin-top: 8px;
            border-top: 2px solid #4b5563;
            padding-top: 5px;
            font-weight: bold;
            font-size: 12px;
        }
        .equation {
            margin-top: 14px;
            border-top: 1px solid #d1d5db;
            padding-top: 8px;
            font-weight: bold;
            display: table;
            width: 100%;
        }
        .equation .label, .equation .amount {
            display: table-cell;
        }
        .footer {
            margin-top: 12px;
            font-size: 9px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $assets = $balanceSheet['assets'] ?? [];
        $currentAssets = $assets['current_assets'] ?? [];
        $liabilities = $balanceSheet['liabilities'] ?? [];
        $currentLiabilities = $liabilities['current_liabilities'] ?? [];
        $equity = $balanceSheet['equity'] ?? [];
    @endphp

    <div class="header">
        <p class="title">Balance Sheet</p>
        <p class="subtitle">As of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</p>
        <p class="meta">Generated on {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <table class="grid">
        <tr>
            <td>
                <div class="block-title">Assets</div>

                <div class="line strong"><span class="label">Current Assets</span><span class="amount"></span></div>
                <div class="line indent-1"><span class="label">Bank and Cash Accounts</span><span class="amount">${{ number_format((float)($currentAssets['cash']['total'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Receivables</span><span class="amount">${{ number_format((float)($currentAssets['accounts_receivable'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Inventory Valuation</span><span class="amount">${{ number_format((float)($currentAssets['inventory_display'] ?? $currentAssets['inventory'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Prepayments</span><span class="amount">${{ number_format((float)($currentAssets['prepayments'] ?? 0), 2) }}</span></div>
                <div class="line total"><span class="label">Total Current Assets</span><span class="amount">${{ number_format((float)($currentAssets['total'] ?? 0), 2) }}</span></div>

                <div class="line"><span class="label">Plus Fixed Assets</span><span class="amount">${{ number_format((float)($assets['fixed_assets']['total'] ?? 0), 2) }}</span></div>
                <div class="line"><span class="label">Plus Non-current Assets</span><span class="amount">${{ number_format((float)($assets['non_current_assets'] ?? 0), 2) }}</span></div>
                <div class="line grand"><span class="label">Total ASSETS</span><span class="amount">${{ number_format((float)($assets['total'] ?? 0), 2) }}</span></div>
            </td>
            <td>
                <div class="block-title">Liabilities</div>

                <div class="line strong"><span class="label">Current Liabilities</span><span class="amount"></span></div>
                <div class="line indent-1"><span class="label">Payables</span><span class="amount">${{ number_format((float)($currentLiabilities['accounts_payable'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Supplier Payables</span><span class="amount">${{ number_format((float)($currentLiabilities['supplier_payables'] ?? 0), 2) }}</span></div>
                <div class="line total"><span class="label">Total Current Liabilities</span><span class="amount">${{ number_format((float)($currentLiabilities['total'] ?? 0), 2) }}</span></div>
                <div class="line"><span class="label">Plus Non-current Liabilities</span><span class="amount">${{ number_format((float)($liabilities['non_current_liabilities'] ?? 0), 2) }}</span></div>
                <div class="line grand"><span class="label">Total LIABILITIES</span><span class="amount">${{ number_format((float)($liabilities['total'] ?? 0), 2) }}</span></div>

                <div style="height:8px;"></div>
                <div class="block-title">Equity</div>
                <div class="line strong"><span class="label">Unallocated Earnings</span><span class="amount">${{ number_format((float)(($equity['current_year_unallocated'] ?? 0) + ($equity['previous_years_unallocated'] ?? 0)), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Current Year Unallocated Earnings</span><span class="amount">${{ number_format((float)($equity['current_year_unallocated'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Previous Years Unallocated Earnings</span><span class="amount">${{ number_format((float)($equity['previous_years_unallocated'] ?? 0), 2) }}</span></div>

                <div class="line strong" style="margin-top:4px;"><span class="label">Retained Earnings</span><span class="amount">${{ number_format((float)($equity['retained_earnings'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Current Year Retained Earnings</span><span class="amount">${{ number_format((float)($equity['current_year_retained'] ?? 0), 2) }}</span></div>
                <div class="line indent-1"><span class="label">Previous Years Retained Earnings</span><span class="amount">${{ number_format((float)($equity['previous_years_retained'] ?? 0), 2) }}</span></div>

                <div class="line"><span class="label">Total Equity Accounts</span><span class="amount">${{ number_format((float)($equity['equity_accounts']['total'] ?? 0), 2) }}</span></div>
                <div class="line grand"><span class="label">Total EQUITY</span><span class="amount">${{ number_format((float)($equity['total'] ?? 0), 2) }}</span></div>
            </td>
        </tr>
    </table>

    <div class="equation">
        <span class="label">LIABILITIES + EQUITY</span>
        <span class="amount">${{ number_format((float)(($liabilities['total'] ?? 0) + ($equity['total'] ?? 0)), 2) }}</span>
    </div>

    <div class="footer">
        Hospital Management System - Accounting Department
    </div>
</body>
</html>
