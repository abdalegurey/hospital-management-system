@extends('layouts.pdf')

@section('title', 'Balance Sheet - ' . \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y'))

@section('styles')
<style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #4F46E5;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #4F46E5;
        }
        .header .subtitle {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-header {
            background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
            color: white;
            padding: 12px;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .subsection-title {
            font-size: 13px;
            font-weight: bold;
            color: #4F46E5;
            border-bottom: 2px solid #4F46E5;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .item {
            display: table;
            width: 100%;
            padding: 6px 0;
            border-bottom: 1px solid #E5E7EB;
        }
        .item-label {
            display: table-cell;
            font-weight: 600;
            color: #374151;
        }
        .item-value {
            display: table-cell;
            text-align: right;
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }
        .sub-item {
            display: table;
            width: 100%;
            padding: 4px 0 4px 20px;
            font-size: 10px;
        }
        .sub-item .item-label {
            color: #666;
            font-weight: normal;
        }
        .total-row {
            display: table;
            width: 100%;
            padding: 10px 0;
            margin-top: 8px;
            border-top: 2px solid #4F46E5;
            background-color: #F3F4F6;
        }
        .total-row .item-label {
            display: table-cell;
            font-weight: bold;
            color: #1F2937;
            font-size: 13px;
        }
        .total-row .item-value {
            display: table-cell;
            text-align: right;
            font-weight: bold;
            font-size: 13px;
            font-family: 'Courier New', monospace;
        }
        .grand-total {
            background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
            color: white;
            padding: 15px;
            margin-top: 10px;
            border-radius: 4px;
        }
        .grand-total .item-label,
        .grand-total .item-value {
            color: white;
            font-size: 16px;
        }
        .equation-box {
            background-color: #F0F9FF;
            border: 2px solid #3B82F6;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
            text-align: center;
        }
        .equation-box .equation {
            font-size: 14px;
            font-weight: bold;
            color: #1E40AF;
            margin-bottom: 10px;
        }
        .equation-box .values {
            font-size: 16px;
            font-weight: bold;
            color: #1F2937;
        }
        .balance-check {
            text-align: center;
            padding: 12px;
            border-radius: 4px;
            font-weight: bold;
            margin-top: 10px;
        }
        .balance-check.balanced {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .balance-check.imbalanced {
            background-color: #FEE2E2;
            color: #991B1B;
        }
        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
        .notes {
            background-color: #FEF3C7;
            border-left: 4px solid #F59E0B;
            padding: 12px;
            margin-top: 20px;
            font-size: 10px;
        }
        .notes h4 {
            font-weight: bold;
            color: #92400E;
            margin: 0 0 8px 0;
        }
        .notes ul {
            margin: 0;
            padding-left: 20px;
        }
        .notes li {
            margin-bottom: 4px;
            color: #78350F;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1>⚖️ BALANCE SHEET</h1>
        <p class="subtitle">Hospital Management System</p>
        <p class="subtitle"><strong>As of:</strong> {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</p>
        <p class="subtitle" style="font-size: 10px;">Generated on: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <!-- ASSETS -->
    <div class="section">
        <div class="section-header">ASSETS</div>
        
        <!-- Current Assets -->
        <div class="subsection-title">Current Assets</div>
        
        <div class="item">
            <span class="item-label">Cash and Cash Equivalents</span>
            <span class="item-value"></span>
        </div>
        @if(count($balanceSheet['assets']['current_assets']['cash']['cash_accounts']) > 0)
        <div class="sub-item" style="font-weight: bold; color: #4F46E5;">
            <span class="item-label">Cash Accounts:</span>
            <span class="item-value"></span>
        </div>
        @foreach($balanceSheet['assets']['current_assets']['cash']['cash_accounts'] as $account)
        <div class="sub-item">
            <span class="item-label">{{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif</span>
            <span class="item-value">${{ number_format($account->current_balance, 2) }}</span>
        </div>
        @endforeach
        @endif
        @if(count($balanceSheet['assets']['current_assets']['cash']['bank_accounts']) > 0)
        <div class="sub-item" style="font-weight: bold; color: #4F46E5;">
            <span class="item-label">Bank Accounts:</span>
            <span class="item-value"></span>
        </div>
        @foreach($balanceSheet['assets']['current_assets']['cash']['bank_accounts'] as $account)
        <div class="sub-item">
            <span class="item-label">{{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif</span>
            <span class="item-value">${{ number_format($account->current_balance, 2) }}</span>
        </div>
        @endforeach
        @endif
        @if(count($balanceSheet['assets']['current_assets']['cash']['mobile_accounts']) > 0)
        <div class="sub-item" style="font-weight: bold; color: #4F46E5;">
            <span class="item-label">Mobile Money Accounts:</span>
            <span class="item-value"></span>
        </div>
        @foreach($balanceSheet['assets']['current_assets']['cash']['mobile_accounts'] as $account)
        <div class="sub-item">
            <span class="item-label">{{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif</span>
            <span class="item-value">${{ number_format($account->current_balance ?? 0, 2) }}</span>
        </div>
        @endforeach
        @endif
        @if(isset($balanceSheet['assets']['current_assets']['cash']['other_accounts']) && count($balanceSheet['assets']['current_assets']['cash']['other_accounts']) > 0)
        <div class="sub-item" style="font-weight: bold; color: #4F46E5;">
            <span class="item-label">Other Accounts:</span>
            <span class="item-value"></span>
        </div>
        @foreach($balanceSheet['assets']['current_assets']['cash']['other_accounts'] as $account)
        <div class="sub-item">
            <span class="item-label">{{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif <span style="font-size: 9px; color: #666;">({{ $account->account_type }})</span></span>
            <span class="item-value">${{ number_format($account->current_balance ?? 0, 2) }}</span>
        </div>
        @endforeach
        @endif
        <div class="total-row" style="margin-left: 20px; background-color: transparent; border-top: 1px solid #ccc; padding: 5px 0;">
            <span class="item-label" style="font-size: 11px;">Total Cash & Cash Equivalents</span>
            <span class="item-value" style="font-size: 11px;">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
        </div>
        
        <div class="item">
            <span class="item-label">Accounts Receivable</span>
            <span class="item-value">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['total'] ?? (is_numeric($balanceSheet['assets']['current_assets']['accounts_receivable']) ? $balanceSheet['assets']['current_assets']['accounts_receivable'] : 0), 2) }}</span>
        </div>
        
        <div class="item">
            <span class="item-label">Inventory (Pharmacy)</span>
            <span class="item-value">${{ number_format($balanceSheet['assets']['current_assets']['inventory']['value'] ?? (is_numeric($balanceSheet['assets']['current_assets']['inventory']) ? $balanceSheet['assets']['current_assets']['inventory'] : 0), 2) }}</span>
        </div>
        
        <div class="total-row">
            <span class="item-label">Total Current Assets</span>
            <span class="item-value">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
        </div>
        
        <!-- Fixed Assets -->
        <div class="subsection-title" style="margin-top: 15px;">Fixed Assets</div>
        <div class="item">
            <span class="item-label">Asset Cost</span>
            <span class="item-value">${{ number_format($balanceSheet['assets']['fixed_assets']['cost'] ?? 0, 2) }}</span>
        </div>
        <div class="item">
            <span class="item-label">Less: Accumulated Depreciation</span>
            <span class="item-value">-${{ number_format($balanceSheet['assets']['fixed_assets']['accumulated_depreciation'] ?? 0, 2) }}</span>
        </div>
        <div class="total-row">
            <span class="item-label">Net Fixed Assets</span>
            <span class="item-value">${{ number_format($balanceSheet['assets']['fixed_assets']['net_value'] ?? $balanceSheet['assets']['fixed_assets']['total'] ?? 0, 2) }}</span>
        </div>
        
        <div class="grand-total">
            <div style="display: table; width: 100%;">
                <span class="item-label" style="display: table-cell;">TOTAL ASSETS</span>
                <span class="item-value" style="display: table-cell; text-align: right;">${{ number_format($balanceSheet['assets']['total'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- LIABILITIES -->
    <div class="section">
        <div class="section-header" style="background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);">LIABILITIES</div>
        
        <div class="subsection-title" style="color: #DC2626; border-bottom-color: #DC2626;">Current Liabilities</div>
        <div class="item">
            <span class="item-label">Accounts Payable</span>
            <span class="item-value">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable'], 2) }}</span>
        </div>
        
        <div class="total-row">
            <span class="item-label">Total Current Liabilities</span>
            <span class="item-value">${{ number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2) }}</span>
        </div>
        
        <div class="grand-total" style="background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);">
            <div style="display: table; width: 100%;">
                <span class="item-label" style="display: table-cell;">TOTAL LIABILITIES</span>
                <span class="item-value" style="display: table-cell; text-align: right;">${{ number_format($balanceSheet['liabilities']['total'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- EQUITY -->
    <div class="section">
        <div class="section-header" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">EQUITY</div>
        
        <div class="subsection-title" style="color: #059669; border-bottom-color: #059669;">Owner's Equity</div>
        <div class="item">
            <span class="item-label">Total Revenue (All Time)</span>
            <span class="item-value" style="color: #059669;">${{ number_format($balanceSheet['equity']['total_revenue'], 2) }}</span>
        </div>
        <div class="item">
            <span class="item-label">Total Expenses (All Time)</span>
            <span class="item-value" style="color: #DC2626;">-${{ number_format($balanceSheet['equity']['total_expenses'], 2) }}</span>
        </div>
        <div class="total-row">
            <span class="item-label">Retained Earnings</span>
            <span class="item-value">${{ number_format($balanceSheet['equity']['retained_earnings'], 2) }}</span>
        </div>
        
        <div class="grand-total" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div style="display: table; width: 100%;">
                <span class="item-label" style="display: table-cell;">TOTAL EQUITY</span>
                <span class="item-value" style="display: table-cell; text-align: right;">${{ number_format($balanceSheet['equity']['total'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- Accounting Equation -->
    <div class="equation-box">
        <div class="equation">Assets = Liabilities + Equity</div>
        <div class="values">
            ${{ number_format($balanceSheet['assets']['total'], 2) }} = 
            ${{ number_format($balanceSheet['liabilities']['total'], 2) }} + 
            ${{ number_format($balanceSheet['equity']['total'], 2) }}
        </div>
        <div class="balance-check {{ abs($balanceSheet['balance_check']) < 0.01 ? 'balanced' : 'imbalanced' }}">
            @if(abs($balanceSheet['balance_check']) < 0.01)
                ✓ Balance Sheet is Balanced
            @else
                ⚠ Imbalance: ${{ number_format(abs($balanceSheet['balance_check']), 2) }}
            @endif
        </div>
    </div>

    <!-- Notes -->
    <div class="notes">
        <h4>📝 Notes:</h4>
        <ul>
            <li>Cash balances are from active financial accounts (Cash, Sahal, EVC Plus, etc.)</li>
            <li>Accounts Receivable includes all unpaid/partial payments from appointments, lab, radiology, surgery, admissions, and pharmacy</li>
            <li>Inventory value is calculated from current pharmacy stock at unit prices</li>
            <li>Retained Earnings represents the cumulative profit/loss: Total Revenue - Total Expenses</li>
            <li>All figures are as of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</li>
        </ul>
    </div>

@endsection

@section('footer')
    <p>This is a computer-generated financial statement.</p>
    <p>Hospital Management System | Accounting Department</p>
@endsection














