<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Balance Sheet Export</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Arial, sans-serif;
            font-size: 20px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-transform: uppercase;
        }
        .title {
            font-size: 26px;
            font-weight: bold;
            text-align: center;
            background: #f2f2f2;
        }
        .subtitle {
            text-align: center;
            font-weight: bold;
            background: #fafafa;
            font-size: 20px;
        }
        .section {
            font-weight: bold;
            text-transform: uppercase;
            background: #e6e6e6;
            font-size: 20px;
        }
        .label {
            text-align: left;
        }
        .indent-1 { padding-left: 24px; }
        .indent-2 { padding-left: 40px; }
        .amount {
            text-align: right;
            font-weight: 600;
        }
        .total {
            font-weight: bold;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            background: #f9f9f9;
            font-size: 20px;
        }
    </style>
</head>
<body>
    @php
        $cash = $balanceSheet['assets']['current_assets']['cash'] ?? [];
        $cashAccounts = $cash['cash_accounts'] ?? collect();
        $bankAccounts = $cash['bank_accounts'] ?? collect();
        $mobileAccounts = $cash['mobile_accounts'] ?? collect();
        $otherAccounts = $cash['other_accounts'] ?? collect();
    @endphp

    <table>
        <tr>
            <th colspan="2" class="title">BALANCE SHEET</th>
        </tr>
        <tr>
            <th colspan="2" class="subtitle">As of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('m/d/Y') }}</th>
        </tr>
        <tr>
            <th class="label">Account Name</th>
            <th class="amount">Balance</th>
        </tr>

        <tr><td class="section">Assets</td><td class="amount section">{{ number_format((float)($balanceSheet['assets']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-1">Current Assets</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['current_assets']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Bank and Cash Accounts</td><td class="amount">{{ number_format((float)($cash['total'] ?? 0), 2) }}</td></tr>
        @foreach($cashAccounts as $acc)
            <tr><td class="label indent-2">- {{ $acc->account_name }}</td><td class="amount">{{ number_format((float)($acc->current_balance ?? 0), 2) }}</td></tr>
        @endforeach
        @foreach($bankAccounts as $acc)
            <tr><td class="label indent-2">- {{ $acc->account_name }}</td><td class="amount">{{ number_format((float)($acc->current_balance ?? 0), 2) }}</td></tr>
        @endforeach
        @foreach($mobileAccounts as $acc)
            <tr><td class="label indent-2">- {{ $acc->account_name }}</td><td class="amount">{{ number_format((float)($acc->current_balance ?? 0), 2) }}</td></tr>
        @endforeach
        @foreach($otherAccounts as $acc)
            <tr><td class="label indent-2">- {{ $acc->account_name }}</td><td class="amount">{{ number_format((float)($acc->current_balance ?? 0), 2) }}</td></tr>
        @endforeach
        <tr><td class="label indent-2">Receivables</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['current_assets']['accounts_receivable'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Inventory Valuation</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['current_assets']['inventory_display'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Prepayments</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['current_assets']['prepayments'] ?? 0), 2) }}</td></tr>
        <tr class="total"><td class="label">Total Current Assets</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['current_assets']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label">Plus Fixed Assets</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['fixed_assets']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label">Plus Non-current Assets</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['non_current_assets'] ?? 0), 2) }}</td></tr>
        <tr class="total"><td class="label">Total ASSETS</td><td class="amount">{{ number_format((float)($balanceSheet['assets']['total'] ?? 0), 2) }}</td></tr>

        <tr><td colspan="2"></td></tr>

        <tr><td class="section">Liabilities</td><td class="amount section">{{ number_format((float)($balanceSheet['liabilities']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-1">Current Liabilities</td><td class="amount">{{ number_format((float)($balanceSheet['liabilities']['current_liabilities']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Payables</td><td class="amount">{{ number_format((float)($balanceSheet['liabilities']['current_liabilities']['accounts_payable'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Supplier Payables</td><td class="amount">{{ number_format((float)($balanceSheet['liabilities']['current_liabilities']['supplier_payables'] ?? 0), 2) }}</td></tr>
        <tr class="total"><td class="label">Total LIABILITIES</td><td class="amount">{{ number_format((float)($balanceSheet['liabilities']['total'] ?? 0), 2) }}</td></tr>

        <tr><td colspan="2"></td></tr>

        <tr><td class="section">Equity</td><td class="amount section">{{ number_format((float)($balanceSheet['equity']['total'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-1">Unallocated Earnings</td><td class="amount">{{ number_format((float)(($balanceSheet['equity']['current_year_unallocated'] ?? 0) + ($balanceSheet['equity']['previous_years_unallocated'] ?? 0)), 2) }}</td></tr>
        <tr><td class="label indent-2">Current Year Unallocated Earnings</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['current_year_unallocated'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Previous Years Unallocated Earnings</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['previous_years_unallocated'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-1">Retained Earnings</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['retained_earnings'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Current Year Retained Earnings</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['current_year_retained'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-2">Previous Years Retained Earnings</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['previous_years_retained'] ?? 0), 2) }}</td></tr>
        <tr><td class="label indent-1">Total Equity Accounts</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['equity_accounts']['total'] ?? 0), 2) }}</td></tr>
        <tr class="total"><td class="label">Total EQUITY</td><td class="amount">{{ number_format((float)($balanceSheet['equity']['total'] ?? 0), 2) }}</td></tr>

        <tr class="total">
            <td class="label">LIABILITIES + EQUITY</td>
            <td class="amount">{{ number_format((float)(($balanceSheet['liabilities']['total'] ?? 0) + ($balanceSheet['equity']['total'] ?? 0)), 2) }}</td>
        </tr>
    </table>
</body>
</html>
