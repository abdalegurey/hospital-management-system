@extends('layouts.app')

@section('content')
<style>
    .balance-sheet-report,
    .balance-sheet-report div,
    .balance-sheet-report span,
    .balance-sheet-report h3,
    .balance-sheet-report h4 {
        font-size: 21px !important;
    }
</style>
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Navigation Tabs -->
        @include('accounting.balance-sheet-tabs')
        
        <!-- Unposted Journal Entries Alert -->
        @if(isset($balanceSheet['has_unposted_entries']) && $balanceSheet['has_unposted_entries'])
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-gray-700">
                        <strong>There are unposted Journal Entries prior or included in this period.</strong>
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if(isset($balanceSheet['balance_check']) && abs($balanceSheet['balance_check']) > 0.01)
        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 mb-4 rounded">
            <p class="text-sm text-amber-900">
                <strong>Balance sheet is out of balance by ${{ number_format(abs($balanceSheet['balance_check']), 2) }}.</strong>
                Retained earnings show real P&amp;L only (current year: ${{ number_format($balanceSheet['equity']['current_year_retained'] ?? 0, 2) }}).
                @if(abs($balanceSheet['equity']['equity_reconciliation_gap'] ?? 0) > 0.01)
                    The adjustment line (${{ number_format($balanceSheet['equity']['equity_reconciliation_gap'], 2) }}) is not prior-year profit — it reflects cash, receivables, and opening capital journals not fully captured in retained earnings.
                @endif
            </p>
        </div>
        @endif
        
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">⚖️ Balance Sheet</h1>
                <p class="text-gray-600 mt-1">As of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.balance-sheet.excel', ['as_of_date' => $balanceSheet['as_of_date']]) }}"
                   class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                </a>
                <a href="{{ route('accounting.balance-sheet.pdf', ['as_of_date' => $balanceSheet['as_of_date']]) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.balance-sheet') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $balanceSheet['as_of_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Balance Sheet Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden balance-sheet-report">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-gray-800">As of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('m/d/Y') }}</h2>
                    <div class="text-sm text-gray-600">Balance</div>
                </div>
            </div>
            
            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- LEFT COLUMN: ASSETS -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">ASSETS</h3>
                        
                        <!-- Current Assets -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Current Assets</h4>
                            
                            <!-- Bank and Cash Accounts -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700 mb-1">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'cash-accounts', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">Bank and Cash Accounts</a>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                                </div>
                                <!-- Individual Accounts with Types -->
                                @if(isset($balanceSheet['assets']['current_assets']['cash']['accounts']) && $balanceSheet['assets']['current_assets']['cash']['accounts']->count() > 0)
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['cash']['accounts'] as $account)
                                    @if(abs($account->current_balance) > 0.01)
                                    <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="flex justify-between text-sm text-gray-600 hover:bg-gray-50 px-2 py-1 rounded">
                                        <span>
                                            {{ $account->account_name }}
                                            <span class="text-xs text-gray-400">({{ $account->account_type }})</span>
                                        </span>
                                        <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                    </a>
                                    @endif
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            
                            <!-- Receivables -->
                            <!-- ACCOUNTING RULE: Receivables should always be displayed, even if $0.00 -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'accounts-receivable', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">
                                        Receivables
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable'], 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Indented items under Current Assets -->
                            <div class="ml-6 space-y-1 mb-2">
                                <!-- Outstanding Payments (if any) -->
                                @if(isset($balanceSheet['assets']['current_assets']['outstanding_payments']) && $balanceSheet['assets']['current_assets']['outstanding_payments'] != 0)
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>101404 Outstanding Payments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['outstanding_payments'], 2) }}</span>
                                </div>
                                @endif
                                
                                <!-- Inventory Valuation -->
                                @if(($balanceSheet['assets']['current_assets']['show_inventory'] ?? (abs($balanceSheet['assets']['current_assets']['inventory']) > 0.01)))
                                @php
                                    $inventoryAccount = \App\Models\FinancialAccount::where('account_category', 'Asset')
                                        ->where('status', 'active')
                                        ->where(function ($query) {
                                            $query->where('account_name', 'Inventory Valuation')
                                                ->orWhere('account_name', 'like', '%Inventory Valuation%');
                                        })
                                        ->orderByRaw("CASE WHEN account_name = 'Inventory Valuation' THEN 0 ELSE 1 END")
                                        ->orderBy('id')
                                        ->first();
                                @endphp
                                <div class="flex justify-between text-sm text-gray-600">
                                    @if($inventoryAccount)
                                        <a href="{{ route('accounting.account-transactions', ['account_id' => $inventoryAccount->id, 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                           class="hover:text-blue-600">
                                            110100 Inventory Valuation
                                        </a>
                                    @else
                                        <span class="cursor-pointer hover:text-blue-600" data-action="showInventoryDetails" data-date="{{ $balanceSheet['as_of_date'] }}">
                                            110100 Inventory Valuation
                                        </span>
                                    @endif
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['inventory_display'] ?? $balanceSheet['assets']['current_assets']['inventory'], 2) }}</span>
                                </div>
                                @endif
                            </div>
                            
                            <!-- Total Current Assets (indented items) - REMOVED: This was showing incorrect subtotal -->
                            
                            <!-- Prepayments -->
                            @if(isset($balanceSheet['assets']['current_assets']['prepayment_accounts']) && $balanceSheet['assets']['current_assets']['prepayment_accounts']->count() > 0)
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700 mb-1">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'prepayments', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">Prepayments</a>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['prepayments'] ?? 0, 2) }}</span>
                                </div>
                                <!-- Individual Prepayment Accounts -->
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['prepayment_accounts'] as $account)
                                    <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="flex justify-between text-sm text-gray-600 hover:bg-gray-50 px-2 py-1 rounded">
                                        <span>
                                            {{ $account->account_name }}
                                            @if($account->account_code)
                                            <span class="text-xs text-gray-400">({{ $account->account_code }})</span>
                                            @endif
                                        </span>
                                        <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                    </a>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                            
                            <!-- Total Current Assets (main) -->
                            <div class="flex justify-between font-bold text-gray-800 border-t-2 pt-2 mt-2">
                                <span>Total Current Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Fixed Assets -->
                        @if(abs($balanceSheet['assets']['fixed_assets']['total']) > 0.01)
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span>Plus Fixed Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'], 2) }}</span>
                            </div>
                            <!-- Individual Fixed Assets from Asset Model -->
                            @if(isset($balanceSheet['assets']['fixed_assets']['assets_list']) && count($balanceSheet['assets']['fixed_assets']['assets_list']) > 0)
                            <div class="ml-6 space-y-1 mb-2">
                                @foreach($balanceSheet['assets']['fixed_assets']['assets_list'] as $assetData)
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>
                                        {{ $assetData['asset']->name ?? 'Unnamed Asset' }}
                                        <span class="text-xs text-gray-400">(Book Value)</span>
                                    </span>
                                    <span class="font-mono">${{ number_format($assetData['book_value'], 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            <!-- Fixed Asset Accounts from Chart of Accounts -->
                            @if(isset($balanceSheet['assets']['fixed_assets']['fixed_asset_accounts']) && $balanceSheet['assets']['fixed_assets']['fixed_asset_accounts']->count() > 0)
                            <div class="ml-6 space-y-1 mb-2">
                                @foreach($balanceSheet['assets']['fixed_assets']['fixed_asset_accounts'] as $account)
                                @php
                                    // Fixed assets should always be positive (use absolute value)
                                    $assetValue = abs($account->current_balance);
                                @endphp
                                @if($assetValue > 0.01)
                                <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                   class="flex justify-between text-sm text-gray-600 hover:bg-gray-50 px-2 py-1 rounded">
                                    <span>
                                        {{ $account->account_name }}
                                        @if($account->account_code)
                                        <span class="text-xs text-gray-400">({{ $account->account_code }})</span>
                                        @endif
                                    </span>
                                    <span class="font-mono">${{ number_format($assetValue, 2) }}</span>
                                </a>
                                @endif
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endif
                        
                        <!-- Non-current Assets -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span>Plus Non-current Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['non_current_assets'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL ASSETS -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4">
                            <span>Total ASSETS</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- RIGHT COLUMN: LIABILITIES & EQUITY -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">LIABILITIES</h3>
                        
                        <!-- Current Liabilities -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Current Liabilities</h4>
                            
                            <!-- Accounts Payable (Ledger-based) -->
                            @if(abs($balanceSheet['liabilities']['current_liabilities']['accounts_payable'] ?? 0) > 0.01)
                            <div class="mb-2 ml-4">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'accounts-payable', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-red-600">
                                        Accounts Payable
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable'], 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <!-- Supplier Payables -->
                            @if(abs($balanceSheet['liabilities']['current_liabilities']['supplier_payables'] ?? 0) > 0.01)
                            <div class="mb-2 ml-4">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'supplier-payables', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-red-600">
                                        Supplier Payables
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['supplier_payables'], 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <!-- Total Current Liabilities -->
                            <div class="flex justify-between font-bold text-gray-800 border-t-2 pt-2 mt-2">
                                <span>Total Current Liabilities</span>
                                <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Non-current Liabilities -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span>Plus Non-current Liabilities</span>
                                <span class="font-mono">${{ number_format($balanceSheet['liabilities']['non_current_liabilities'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL LIABILITIES -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4 mb-6">
                            <span>Total LIABILITIES</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['total'], 2) }}</span>
                        </div>
                        
                        <!-- EQUITY -->
                        <h3 class="text-lg font-bold text-gray-800 mb-4">EQUITY</h3>
                        
                        <!-- Unallocated Earnings -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Unallocated Earnings</h4>
                            <p class="ml-6 text-xs text-gray-500 mb-2">Profit split by fiscal year of the as-of date ({{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->year }}).</p>
                            
                            <div class="ml-6 space-y-1 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'equity', 'equity_type' => 'unallocated', 'period' => 'current', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">
                                        Current Year Unallocated Earnings
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['current_year_unallocated'] ?? 0, 2) }}</span>
                                </div>
                                @if(abs($balanceSheet['equity']['previous_years_unallocated'] ?? 0) > 0.01)
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'equity', 'equity_type' => 'unallocated', 'period' => 'previous', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">
                                        Previous Years Unallocated Earnings
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['previous_years_unallocated'] ?? 0, 2) }}</span>
                                </div>
                                @endif
                            </div>
                            
                            <div class="ml-6 flex justify-between text-sm font-semibold text-gray-700 border-t pt-1 mb-2">
                                <span>Total Unallocated Earnings</span>
                                <span class="font-mono">${{ number_format(($balanceSheet['equity']['current_year_unallocated'] ?? 0) + ($balanceSheet['equity']['previous_years_unallocated'] ?? 0), 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.) -->
                        @if(isset($balanceSheet['equity']['equity_accounts']['accounts']) && $balanceSheet['equity']['equity_accounts']['accounts']->count() > 0)
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Equity Accounts</h4>
                            
                            <div class="ml-6 space-y-1 mb-2">
                                @foreach($balanceSheet['equity']['equity_accounts']['accounts'] as $account)
                                <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                   class="flex justify-between text-sm text-gray-600 hover:bg-gray-50 px-2 py-1 rounded">
                                    <span>
                                        {{ $account->account_name }}
                                        <span class="text-xs text-gray-400">({{ $account->account_type }})</span>
                                    </span>
                                    <span class="font-mono {{ $account->current_balance < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                        ${{ number_format($account->current_balance, 2) }}
                                    </span>
                                </a>
                                @endforeach
                            </div>
                            
                            <div class="ml-6 flex justify-between text-sm font-semibold text-gray-700 border-t pt-1 mb-2">
                                <span>Total Equity Accounts</span>
                                <span class="font-mono {{ ($balanceSheet['equity']['equity_accounts']['total'] ?? 0) < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                    ${{ number_format($balanceSheet['equity']['equity_accounts']['total'] ?? 0, 2) }}
                                </span>
                            </div>
                        </div>
                        @endif
                        
                        <!-- Retained Earnings -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Retained Earnings</h4>
                            
                            <div class="ml-6 space-y-1 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'equity', 'equity_type' => 'retained', 'period' => 'current', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">
                                        Current Year Retained Earnings
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['current_year_retained'] ?? $balanceSheet['equity']['retained_earnings'], 2) }}</span>
                                </div>
                                @php
                                    $retainedGross = (float) ($balanceSheet['equity']['current_year_retained_gross'] ?? 0);
                                    $retainedAllocated = (float) ($balanceSheet['equity']['current_year_allocated'] ?? 0);
                                @endphp
                                @if($retainedAllocated > 0.01)
                                <div class="flex justify-between text-xs text-gray-500 ml-2">
                                    <span>Current year earnings (P&amp;L)</span>
                                    <span class="font-mono">${{ number_format($retainedGross, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-xs text-gray-500 ml-2">
                                    <span>Allocated to partner capital</span>
                                    <span class="font-mono text-red-600">-${{ number_format($retainedAllocated, 2) }}</span>
                                </div>
                                @endif
                                @if(abs($balanceSheet['equity']['previous_years_retained'] ?? 0) > 0.01)
                                <div class="flex justify-between text-sm text-gray-600">
                                    <a href="{{ route('accounting.balance-sheet.details', ['type' => 'equity', 'equity_type' => 'retained', 'period' => 'previous', 'as_of_date' => $balanceSheet['as_of_date']]) }}"
                                       class="hover:text-blue-600">
                                        Previous Years Retained Earnings
                                    </a>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['previous_years_retained'] ?? 0, 2) }}</span>
                                </div>
                                @endif
                                @if(abs($balanceSheet['equity']['equity_reconciliation_gap'] ?? 0) > 0.01)
                                <div class="flex justify-between text-sm text-amber-800 bg-amber-50 rounded px-2 py-1" title="Difference between total assets and (capital + retained). Not prior-year profit — review cash, receivables, and opening journals.">
                                    <span>Equity reconciliation adjustment</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['equity_reconciliation_gap'] ?? 0, 2) }}</span>
                                </div>
                                @endif
                            </div>
                            
                            <div class="ml-6 flex justify-between text-sm font-semibold text-gray-700 border-t pt-1 mb-2">
                                <span>Total Retained Earnings (reported)</span>
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['retained_earnings'] ?? (($balanceSheet['equity']['current_year_retained'] ?? 0) + ($balanceSheet['equity']['previous_years_retained'] ?? 0)), 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL EQUITY -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4 mb-6">
                            <span>Total EQUITY</span>
                            <span class="font-mono">${{ number_format($balanceSheet['equity']['total'], 2) }}</span>
                        </div>
                        
                        <!-- LIABILITIES + EQUITY -->
                        @php
                            $liabEquityTotal = ($balanceSheet['liabilities']['total'] ?? 0)
                                + ($balanceSheet['equity']['total'] ?? 0)
                                + ($balanceSheet['equity']['equity_reconciliation_gap'] ?? 0);
                        @endphp
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4">
                            <span>LIABILITIES + EQUITY</span>
                            <span class="font-mono">${{ number_format($liabEquityTotal, 2) }}</span>
                        </div>
                        @if(abs($balanceSheet['equity']['equity_reconciliation_gap'] ?? 0) > 0.01)
                        <p class="text-xs text-amber-700 text-right mt-1">
                            Includes equity reconciliation adjustment (${{ number_format($balanceSheet['equity']['equity_reconciliation_gap'], 2) }}) — review opening capital and unjournaled entries.
                        </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include modals and JavaScript (keep existing modals) -->
@include('accounting.balance-sheet-modals')

@php
    $cashAccountsForJs = collect($balanceSheet['assets']['current_assets']['cash']['accounts'] ?? [])
        ->map(fn ($a) => [
            'id' => $a->id,
            'account_name' => $a->account_name,
            'current_balance' => (float) ($a->current_balance ?? 0),
        ])->values();
    $prepaymentAccountsForJs = collect($balanceSheet['assets']['current_assets']['prepayment_accounts'] ?? [])
        ->map(fn ($a) => [
            'id' => $a->id,
            'account_name' => $a->account_name,
            'current_balance' => (float) ($a->current_balance ?? 0),
        ])->values();
    $inventoryAccountForJs = \App\Models\FinancialAccount::where('account_category', 'Asset')
        ->where('status', 'active')
        ->where(function ($query) {
            $query->where('account_name', 'Inventory Valuation')
                ->orWhere('account_name', 'like', '%Inventory Valuation%');
        })
        ->orderByRaw("CASE WHEN account_name = 'Inventory Valuation' THEN 0 ELSE 1 END")
        ->orderBy('id')
        ->value('id');
@endphp
<script>
window.balanceSheetCashAccounts = @json($cashAccountsForJs);
window.balanceSheetPrepaymentAccounts = @json($prepaymentAccountsForJs);
window.balanceSheetInventoryAccountId = @json($inventoryAccountForJs);

// Keep all existing JavaScript functions from the original file
function showAccountsReceivable(asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'accounts-receivable',
        as_of_date: asOfDate || '',
    }).toString();
}

function closeAccountsReceivableModal() {
    document.getElementById('accountsReceivableModal').classList.add('hidden');
}

function showAccountsPayable(asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'accounts-payable',
        as_of_date: asOfDate || '',
    }).toString();
}

function closeAccountsPayableModal() {
    document.getElementById('accountsPayableModal')?.classList.add('hidden');
}

function showSupplierPayables(asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'supplier-payables',
        as_of_date: asOfDate || '',
    }).toString();
}

function showInventoryDetails(asOfDate) {
    const accountId = window.balanceSheetInventoryAccountId;
    if (accountId) {
        window.location.href = '{{ route("accounting.account-transactions") }}?' + new URLSearchParams({
            account_id: String(accountId),
            as_of_date: asOfDate || '',
        }).toString();
        return;
    }
    window.location.href = '{{ route("accounting.inventory-valuation.transactions") }}?' + new URLSearchParams({
        as_of_date: asOfDate || '',
    }).toString();
}

function closeInventoryModal() {
    document.getElementById('inventoryModal').classList.add('hidden');
}

let atModalState = { accountId: null, accountName: '', asOfDate: '' };

function renderInventoryJournalEntries(journalEntries) {
    const section = document.getElementById('atJournalEntriesSection');
    const activityHeading = document.getElementById('atActivityHeading');
    if (!section) return;

    section.innerHTML = '';
    if (!journalEntries || journalEntries.length === 0) {
        section.classList.add('hidden');
        activityHeading?.classList.add('hidden');
        return;
    }

    section.classList.remove('hidden');
    activityHeading?.classList.remove('hidden');

    journalEntries.forEach(entry => {
        const card = document.createElement('div');
        card.className = 'bg-white border border-purple-200 rounded-lg shadow-sm overflow-hidden border-l-4 border-l-purple-500';

        const header = document.createElement('div');
        header.className = 'bg-purple-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2';
        header.innerHTML = `
            <div>
                <a href="/accounting/journal-entries/${entry.id}" target="_blank"
                   class="text-lg font-bold text-purple-900 hover:underline">${entry.entry_number}</a>
                <span class="ml-2 text-xs text-gray-600">${entry.accounting_date} · ${entry.journal_type || 'Journal'}</span>
            </div>
            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Posted</span>
        `;
        card.appendChild(header);

        const tableWrap = document.createElement('div');
        tableWrap.className = 'overflow-x-auto';
        let rowsHtml = '';
        (entry.items || []).forEach(item => {
            const rowClass = item.is_inventory_line ? 'bg-amber-50' : '';
            const debitCell = item.debit > 0
                ? `<span class="text-blue-700 font-semibold">$${parseFloat(item.debit).toFixed(2)}</span>`
                : '<span class="text-gray-400">$0.00</span>';
            const creditCell = item.credit > 0
                ? `<span class="text-red-700 font-semibold">$${parseFloat(item.credit).toFixed(2)}</span>`
                : '<span class="text-gray-400">$0.00</span>';
            rowsHtml += `
                <tr class="${rowClass} hover:bg-gray-50">
                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">${item.account_name}</td>
                    <td class="px-4 py-3 text-sm text-gray-600">${item.partner || '—'}</td>
                    <td class="px-4 py-3 text-sm text-gray-800">${item.label || '—'}</td>
                    <td class="px-4 py-3 text-sm text-right font-mono">${debitCell}</td>
                    <td class="px-4 py-3 text-sm text-right font-mono">${creditCell}</td>
                </tr>`;
        });

        tableWrap.innerHTML = `
            <p class="px-4 pt-3 text-xs font-bold text-gray-600 uppercase tracking-wide">Journal Items</p>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Account</th>
                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Partner</th>
                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Label</th>
                        <th class="px-4 py-2 text-right text-xs font-bold text-gray-600 uppercase">Debit</th>
                        <th class="px-4 py-2 text-right text-xs font-bold text-gray-600 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">${rowsHtml}</tbody>
                <tfoot class="bg-gray-100">
                    <tr>
                        <td colspan="3" class="px-4 py-2 text-right font-bold text-gray-800">Total:</td>
                        <td class="px-4 py-2 text-right font-bold text-blue-800 font-mono">$${parseFloat(entry.total_debit || 0).toFixed(2)}</td>
                        <td class="px-4 py-2 text-right font-bold text-red-800 font-mono">$${parseFloat(entry.total_credit || 0).toFixed(2)}</td>
                    </tr>
                </tfoot>
            </table>
            <p class="px-4 py-2 text-xs text-green-700"><i class="fas fa-check-circle mr-1"></i>Entry is balanced</p>
        `;
        card.appendChild(tableWrap);
        section.appendChild(card);
    });
}

function renderAccountTransactionsTable(data) {
    const tbody = document.getElementById('accountTransactionsTableBody');
    const totalDebit = document.getElementById('atTotalDebit');
    const totalCredit = document.getElementById('atTotalCredit');
    const currentBalance = document.getElementById('atCurrentBalance');
    const balanceFormula = document.getElementById('atBalanceFormula');
    const filterHint = document.getElementById('atFilterHint');
    const inventoryFilters = document.getElementById('atInventoryFilters');

    if (!data.success) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">' + (data.message || 'Error loading transactions') + '</td></tr>';
        if (balanceFormula) balanceFormula.textContent = '';
        if (filterHint) filterHint.classList.add('hidden');
        return;
    }

    tbody.innerHTML = '';
    let totalDebitAmount = 0;
    let totalCreditAmount = 0;
    const showBalanceCol = !!data.is_inventory_valuation;
    const balanceHeader = document.getElementById('atBalanceColHeader');
    const endingBalance = document.getElementById('atEndingBalance');

    const unjournaledWarning = document.getElementById('atUnjournaledOpeningWarning');
    if (showBalanceCol) {
        inventoryFilters?.classList.remove('hidden');
        balanceHeader?.classList.remove('hidden');
        endingBalance?.classList.remove('hidden');
        renderInventoryJournalEntries(data.journal_entries || []);
        if (data.inventory_summary?.has_unjournaled_opening_stock) {
            unjournaledWarning?.classList.remove('hidden');
        } else {
            unjournaledWarning?.classList.add('hidden');
        }
        const modalBox = document.querySelector('#accountTransactionsModal > div');
        if (modalBox) modalBox.classList.add('lg:w-11/12', 'xl:w-5/6');
    } else {
        inventoryFilters?.classList.add('hidden');
        balanceHeader?.classList.add('hidden');
        endingBalance?.classList.add('hidden');
        document.getElementById('atJournalEntriesSection')?.classList.add('hidden');
        document.getElementById('atActivityHeading')?.classList.add('hidden');
        unjournaledWarning?.classList.add('hidden');
    }

    if (!data.transactions || data.transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found for the selected filters</td></tr>';
    } else {
        data.transactions.forEach(transaction => {
            if (!transaction.is_brought_forward) {
                totalDebitAmount += parseFloat(transaction.debit || 0);
                totalCreditAmount += parseFloat(transaction.credit || 0);
            }

            let debitLink = '-';
            let creditLink = '-';

            if (transaction.journal_entry_id) {
                if (transaction.debit > 0) {
                    debitLink = createJournalEntryLink(transaction.debit, transaction.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
                }
                if (transaction.credit > 0) {
                    creditLink = createJournalEntryLink(transaction.credit, transaction.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a');
                }
            } else {
                if (transaction.debit > 0) {
                    debitLink = '<span class="text-red-600">$' + formatLedgerAmount(transaction.debit) + '</span>';
                }
                if (transaction.credit > 0) {
                    creditLink = '<span class="text-green-600">$' + formatLedgerAmount(transaction.credit) + '</span>';
                }
            }

            const isJournalEntry = !!transaction.journal_entry_id;
            const rowClass = transaction.is_brought_forward
                ? 'bg-indigo-50 italic'
                : (isJournalEntry ? 'bg-amber-50 hover:bg-amber-100' : 'hover:bg-gray-50');
            const balanceCell = showBalanceCol
                ? `<td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-700">$${formatLedgerAmount(transaction.balance || 0)}</td>`
                : '';

            const typeLabel = isJournalEntry
                ? `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-900">Journal Entry</span>`
                : (transaction.type || '—');

            let referenceCell = createJournalEntryReferenceLink(transaction.reference, transaction.journal_entry_id);
            const descriptionCell = transaction.journal_entry_id
                ? createJournalEntryReferenceLink(transaction.description || '—', transaction.journal_entry_id)
                : (transaction.description || '—');

            const row = document.createElement('tr');
            row.className = rowClass;
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.date}</td>
                <td class="px-6 py-4 text-sm text-gray-600">${typeLabel}</td>
                <td class="px-6 py-4 text-sm text-gray-900">${descriptionCell}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${referenceCell}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                ${balanceCell}
            `;
            tbody.appendChild(row);
        });
    }

    const finalTotalDebit = data.total_debit !== undefined ? parseFloat(data.total_debit) : totalDebitAmount;
    const finalTotalCredit = data.total_credit !== undefined ? parseFloat(data.total_credit) : totalCreditAmount;
    const actualBalance = parseFloat(data.current_balance || 0);

    totalDebit.textContent = '$' + formatLedgerAmount(finalTotalDebit);
    totalCredit.textContent = '$' + formatLedgerAmount(finalTotalCredit);
    currentBalance.textContent = '$' + formatLedgerAmount(actualBalance);
    if (endingBalance) {
        endingBalance.textContent = '$' + formatLedgerAmount(actualBalance);
    }

    if (filterHint && data.filter && data.filter.is_filtered) {
        const parts = [];
        if (data.filter.start_date) parts.push('from ' + data.filter.start_date);
        if (data.filter.end_date) parts.push('to ' + data.filter.end_date);
        if (data.filter.search) parts.push('matching "' + data.filter.search + '"');
        filterHint.textContent = 'Showing filtered activity ' + parts.join(' ') + '. Balance as of ' + (data.filter.as_of_date || '') + ' remains $' + formatLedgerAmount(actualBalance) + '.';
        filterHint.classList.remove('hidden');
    } else if (filterHint) {
        filterHint.classList.add('hidden');
    }

    if (balanceFormula) {
        if (data.is_inventory_valuation && data.inventory_summary) {
            const s = data.inventory_summary;
            const opening = parseFloat(s.opening_balance ?? 0);
            const purchases = parseFloat(s.stock_purchases ?? 0);
            const sales = parseFloat(s.sales_cogs ?? 0);
            const returns = parseFloat(s.returns_cogs ?? 0);
            const balance = parseFloat(s.on_hand_balance ?? 0);
            const periodLabel = s.is_period_filtered ? 'Period activity: ' : 'Stock on hand = ';
            let formula = periodLabel;
            const openingJournal = parseFloat(s.opening_journal_debit ?? 0);
            if (opening > 0.009 || openingJournal > 0.009) {
                const openingAmt = openingJournal > 0.009 ? openingJournal : opening;
                formula += s.is_period_filtered
                    ? `Beginning $${openingAmt.toFixed(2)}`
                    : (s.uses_opening_journal
                        ? `Opening balance (journal) $${openingAmt.toFixed(2)}`
                        : `Opening stock at cost $${openingAmt.toFixed(2)}`);
            }
            if (purchases > 0.009) {
                formula += (opening > 0.009 ? ' + ' : '') + `Purchases $${purchases.toFixed(2)}`;
            }
            if (sales > 0.009) {
                formula += ` − Sales COGS $${sales.toFixed(2)}`;
            }
            if (returns > 0.009) {
                formula += ` + Returns COGS $${returns.toFixed(2)}`;
            }
            if (s.is_period_filtered) {
                formula += ` | On hand (as of report date) $${balance.toFixed(2)}`;
            } else {
                formula += ` = $${balance.toFixed(2)}`;
            }
            balanceFormula.textContent = formula;
        } else {
            const category = (data.account_category || '').toLowerCase();
            const isDebitNormal = category === 'asset' || category === 'expense';
            const left = isDebitNormal ? finalTotalDebit : finalTotalCredit;
            const right = isDebitNormal ? finalTotalCredit : finalTotalDebit;
            const labelLeft = isDebitNormal ? 'Total Debit' : 'Total Credit';
            const labelRight = isDebitNormal ? 'Total Credit' : 'Total Debit';
            const impliedBalance = isDebitNormal
                ? (finalTotalDebit - finalTotalCredit)
                : (finalTotalCredit - finalTotalDebit);
            balanceFormula.textContent =
                `Current balance = ${labelLeft} $${formatLedgerAmount(left)} − ${labelRight} $${formatLedgerAmount(right)} = $${formatLedgerAmount(impliedBalance)}`;
        }
    }
}

function loadAccountTransactions() {
    const { accountId, asOfDate } = atModalState;
    if (!accountId) return;

    const tbody = document.getElementById('accountTransactionsTableBody');
    const balanceFormula = document.getElementById('atBalanceFormula');
    const startInput = document.getElementById('atFilterStart');
    const endInput = document.getElementById('atFilterEnd');
    const searchInput = document.getElementById('atSearchQuery');

    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    if (balanceFormula) balanceFormula.textContent = '';

    const payload = {
        account_id: accountId,
        as_of_date: asOfDate,
    };
    if (startInput?.value) payload.start_date = startInput.value;
    if (endInput?.value) payload.end_date = endInput.value;
    if (searchInput?.value?.trim()) payload.search = searchInput.value.trim();

    fetch('{{ route("accounting.account-transactions.api") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json().then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (!ok && data.message) {
            renderAccountTransactionsTable({ success: false, message: data.message });
            return;
        }
        renderAccountTransactionsTable(data);
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
        if (balanceFormula) balanceFormula.textContent = '';
    });
}

function showAccountTransactions(accountId, accountName, asOfDate) {
    const params = new URLSearchParams({
        account_id: String(accountId),
        as_of_date: asOfDate || '',
    });
    window.location.href = '{{ route("accounting.account-transactions") }}?' + params.toString();
}

document.getElementById('atApplyFilter')?.addEventListener('click', loadAccountTransactions);
document.getElementById('atResetFilter')?.addEventListener('click', function () {
    const startInput = document.getElementById('atFilterStart');
    const endInput = document.getElementById('atFilterEnd');
    const searchInput = document.getElementById('atSearchQuery');
    if (startInput) startInput.value = '';
    if (endInput) endInput.value = atModalState.asOfDate || '';
    if (searchInput) searchInput.value = '';
    loadAccountTransactions();
});
document.getElementById('atSearchQuery')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        loadAccountTransactions();
    }
});

function closeAccountTransactionsModal() {
    document.getElementById('accountTransactionsModal').classList.add('hidden');
    document.getElementById('atJournalEntriesSection')?.classList.add('hidden');
    document.getElementById('atActivityHeading')?.classList.add('hidden');
    document.getElementById('atUnjournaledOpeningWarning')?.classList.add('hidden');
}

function showEquityDetails(equityType, period, asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'equity',
        equity_type: equityType || 'retained',
        period: period || 'current',
        as_of_date: asOfDate || '',
    }).toString();
}

function closeEquityDetailsModal() {
    document.getElementById('equityDetailsModal').classList.add('hidden');
}

// Journal Entry Details Functions
function showJournalEntryDetails(journalEntryId) {
    const modal = document.getElementById('journalEntryDetailsModal');
    const content = document.getElementById('journalEntryDetailsContent');
    
    if (!modal) {
        console.error('Journal entry details modal not found');
        return;
    }
    
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    content.innerHTML = '<div class="text-center py-8"><p class="text-gray-500">Loading journal entry details...</p></div>';
    
    // Fetch journal entry data
    fetch(`{{ url('/accounting/journal-entries') }}/${journalEntryId}/json`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.journal_entry) {
            const entry = data.journal_entry;
            
            // Render the journal entry in the same format as the show page
            let itemsHtml = '';
            entry.items.forEach(item => {
                const debitBadge = item.debit > 0 
                    ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                         <i class="fas fa-arrow-up mr-1"></i>$${parseFloat(item.debit).toFixed(2)}
                       </span>`
                    : '<span class="text-gray-400">$0.00</span>';
                
                const creditBadge = item.credit > 0
                    ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                         <i class="fas fa-arrow-down mr-1"></i>$${parseFloat(item.credit).toFixed(2)}
                       </span>`
                    : '<span class="text-gray-400">$0.00</span>';
                
                itemsHtml += `
                    <tr class="hover:bg-blue-50 transition-colors duration-150">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <span class="font-semibold text-gray-900">${item.account_name}</span>
                                ${item.account_code ? `<span class="ml-2 text-xs text-gray-500">(${item.account_code})</span>` : ''}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-600">${item.partner || '—'}</td>
                        <td class="px-6 py-4 text-gray-600">${item.label || '—'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">${debitBadge}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">${creditBadge}</td>
                    </tr>
                `;
            });
            
            const balanceStatus = entry.is_balanced
                ? '<span class="text-xs text-green-600 font-semibold"><i class="fas fa-check-circle mr-1"></i>Entry is balanced</span>'
                : '<span class="text-xs text-red-600 font-semibold"><i class="fas fa-exclamation-triangle mr-1"></i>Entry is not balanced!</span>';
            
            content.innerHTML = `
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold">${entry.entry_number}</h1>
                        <p class="text-gray-600 mt-1">
                            ${entry.status === 'posted' ? 'Posted' : 'Draft'} - ${entry.accounting_date}
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ url('/accounting/journal-entries') }}/${journalEntryId}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-external-link-alt mr-2"></i>Open in New Tab
                        </a>
                        <button type="button" onclick="window.closeJournalEntryDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                            <i class="fas fa-times mr-2"></i>Close
                        </button>
                    </div>
                </div>
                
                <!-- Entry Details -->
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-blue-500">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Reference</p>
                            <p class="text-lg font-bold text-gray-900">${entry.reference || '—'}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Journal Type</p>
                            <p class="text-lg font-semibold text-gray-900">${entry.journal_type}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Status</p>
                            ${entry.status === 'posted' 
                                ? '<span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>Posted</span>'
                                : '<span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800"><i class="fas fa-clock mr-1"></i>Draft</span>'
                            }
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Accounting Date</p>
                            <p class="text-base font-semibold text-gray-900">
                                <i class="fas fa-calendar mr-2 text-gray-400"></i>${entry.accounting_date}
                            </p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Created By</p>
                            <p class="text-base font-semibold text-gray-900">
                                <i class="fas fa-user mr-2 text-gray-400"></i>${entry.created_by}
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Journal Items -->
                <div class="bg-white rounded-lg shadow-lg p-6 border-l-4 border-purple-500">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">
                            <i class="fas fa-list-alt mr-2 text-purple-600"></i>Journal Items
                        </h2>
                        <div class="text-sm text-gray-600">
                            <span class="font-semibold">${entry.items.length}</span> items
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Account</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Partner</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Label</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Debit</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Credit</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                ${itemsHtml}
                            </tbody>
                            <tfoot class="bg-gradient-to-r from-gray-100 to-gray-200 border-t-2 border-gray-300">
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-right font-bold text-gray-800">Total:</td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-blue-200 text-blue-900">
                                            $${parseFloat(entry.total_debit).toFixed(2)}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-red-200 text-red-900">
                                            $${parseFloat(entry.total_credit).toFixed(2)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="px-6 py-2 text-center">
                                        ${balanceStatus}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            `;
        } else {
            content.innerHTML = '<div class="text-center py-8 text-red-500"><p>Error loading journal entry details</p></div>';
        }
    })
    .catch(error => {
        console.error('Error loading journal entry:', error);
        content.innerHTML = '<div class="text-center py-8 text-red-500"><p>Error loading journal entry details: ' + error.message + '</p></div>';
    });
}

function closeJournalEntryDetailsModal() {
    const modal = document.getElementById('journalEntryDetailsModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
}

// Format ledger amounts with 3-decimal precision (e.g. 1270.585)
function formatLedgerAmount(value) {
    const n = parseFloat(value || 0);
    if (!Number.isFinite(n)) {
        return '0.000';
    }
    return n.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
}

// Helper function to create clickable journal entry links
function createJournalEntryLink(amount, journalEntryId, colorClass, colorStyle) {
    const numericAmount = parseFloat(amount || 0);
    if (!journalEntryId || numericAmount <= 0) {
        return numericAmount > 0 ? '$' + formatLedgerAmount(numericAmount) : '-';
    }

    return `<a href="/accounting/journal-entries/${journalEntryId}" 
                data-journal-entry-id="${journalEntryId}" 
                target="_blank" 
                class="${colorClass} hover:underline cursor-pointer" 
                style="color: ${colorStyle}; text-decoration: underline;">$${formatLedgerAmount(numericAmount)}</a>`;
}

function createJournalEntryReferenceLink(reference, journalEntryId) {
    const label = reference || '—';
    if (!journalEntryId) {
        return label;
    }

    return `<a href="/accounting/journal-entries/${journalEntryId}"
                data-journal-entry-id="${journalEntryId}"
                target="_blank"
                class="text-blue-600 hover:underline font-mono text-xs cursor-pointer">${label}</a>`;
}

function showAccountListSummary(title, accounts, asOfDate) {
    const modal = document.getElementById('accountListSummaryModal');
    const titleEl = document.getElementById('accountListSummaryTitle');
    const tbody = document.getElementById('accountListSummaryTableBody');
    const totalEl = document.getElementById('accountListSummaryTotal');

    if (!modal || !tbody) {
        console.error('Account list summary modal not found');
        return;
    }

    titleEl.textContent = title;
    tbody.innerHTML = '';

    const list = Array.isArray(accounts) ? accounts : [];
    let total = 0;

    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="2" class="text-center py-4 text-gray-500">No accounts found</td></tr>';
    } else {
        list.forEach(account => {
            const balance = parseFloat(account.current_balance || 0);
            total += balance;
            const row = document.createElement('tr');
            row.className = 'hover:bg-blue-50 cursor-pointer';
            row.setAttribute('data-action', 'showAccountTransactions');
            row.setAttribute('data-account-id', account.id);
            row.setAttribute('data-account-name', account.account_name);
            row.setAttribute('data-date', asOfDate || '');
            row.innerHTML = `
                <td class="px-6 py-3 text-sm text-gray-900">${account.account_name}</td>
                <td class="px-6 py-3 text-sm text-right font-mono text-gray-900">$${balance.toFixed(2)}</td>
            `;
            tbody.appendChild(row);
        });
    }

    totalEl.textContent = '$' + total.toFixed(2);
    modal.classList.remove('hidden');
}

function closeAccountListSummaryModal() {
    const modal = document.getElementById('accountListSummaryModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function showAllCashAccounts(asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'cash-accounts',
        as_of_date: asOfDate || '',
    }).toString();
}

function showPrepaymentsDetails(asOfDate) {
    window.location.href = '{{ route("accounting.balance-sheet.details") }}?' + new URLSearchParams({
        type: 'prepayments',
        as_of_date: asOfDate || '',
    }).toString();
}

function showCurrentLiabilitiesDetails(asOfDate) {
    console.log('showCurrentLiabilitiesDetails called with date:', asOfDate);
    // This could show a modal with current liabilities details
    if (typeof showAccountsPayable === 'function') {
        showAccountsPayable(asOfDate);
    }
}

function closeAccountsPayableModal() {
    const modal = document.getElementById('accountsPayableModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function closeCurrentLiabilitiesModal() {
    const modal = document.getElementById('currentLiabilitiesModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Search functionality for Accounts Receivable
function searchAccountsReceivable() {
    const searchInput = document.getElementById('arSearchInput');
    const searchTerm = searchInput.value.toLowerCase().trim();
    const tbody = document.getElementById('accountsReceivableTableBody');
    const rows = tbody.querySelectorAll('tr');
    
    let visibleCount = 0;
    let totalAmount = 0;
    let totalPaid = 0;
    let totalBalance = 0;
    let totalDebit = 0;
    let totalCredit = 0;
    
    rows.forEach(row => {
        // Skip empty rows or "no data" rows
        if (row.querySelector('td[colspan]')) {
            row.style.display = searchTerm === '' ? '' : 'none';
            return;
        }
        
        // Get all text content from the row
        const rowText = row.textContent.toLowerCase();
        
        // Show/hide based on search term
        if (searchTerm === '' || rowText.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
            
            // Extract numeric values from visible rows for totals
            const cells = row.querySelectorAll('td');
            if (cells.length >= 10) {
                // Parse amounts from cells (skip $ and commas)
                const amountText = cells[5].textContent.replace(/[$,]/g, '');
                const paidText = cells[6].textContent.replace(/[$,]/g, '');
                const debitText = cells[7].textContent.replace(/[$,]/g, '');
                const creditText = cells[8].textContent.replace(/[$,]/g, '');
                const balanceText = cells[9].textContent.replace(/[$,]/g, '');
                
                totalAmount += parseFloat(amountText) || 0;
                totalPaid += parseFloat(paidText) || 0;
                totalDebit += parseFloat(debitText) || 0;
                totalCredit += parseFloat(creditText) || 0;
                totalBalance += parseFloat(balanceText) || 0;
            }
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update totals
    document.getElementById('arTotalAmount').textContent = '$' + totalAmount.toFixed(2);
    document.getElementById('arTotalPaid').textContent = '$' + totalPaid.toFixed(2);
    document.getElementById('arTotalDebit').textContent = '$' + totalDebit.toFixed(2);
    document.getElementById('arTotalCredit').textContent = '$' + totalCredit.toFixed(2);
    document.getElementById('arTotalBalance').textContent = '$' + totalBalance.toFixed(2);
}

// Search functionality for Accounts Payable
function searchAccountsPayable() {
    const searchInput = document.getElementById('apSearchInput');
    const searchTerm = searchInput.value.toLowerCase().trim();
    const tbody = document.getElementById('accountsPayableTableBody');
    const rows = tbody.querySelectorAll('tr');
    
    let visibleCount = 0;
    let totalBalance = 0;
    let totalDebit = 0;
    let totalCredit = 0;
    
    rows.forEach(row => {
        // Skip empty rows or "no data" rows
        if (row.querySelector('td[colspan]')) {
            row.style.display = searchTerm === '' ? '' : 'none';
            return;
        }
        
        // Get all text content from the row
        const rowText = row.textContent.toLowerCase();
        
        // Show/hide based on search term
        if (searchTerm === '' || rowText.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
            
            // Extract numeric values from visible rows for totals
            // Column order: Date(0), Type(1), Supplier(2), Phone(3), Reference(4), Debit(5), Credit(6), Balance(7)
            const cells = row.querySelectorAll('td');
            if (cells.length >= 8) {
                // Parse amounts from cells (skip $ and commas, and handle HTML links)
                const debitText = cells[5].textContent.replace(/[$,]/g, '');
                const creditText = cells[6].textContent.replace(/[$,]/g, '');
                const balanceText = cells[7].textContent.replace(/[$,]/g, '');
                
                totalBalance += parseFloat(balanceText) || 0;
                totalDebit += parseFloat(debitText) || 0;
                totalCredit += parseFloat(creditText) || 0;
            }
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update totals
    document.getElementById('apTotalBalance').textContent = '$' + totalBalance.toFixed(2);
    document.getElementById('apTotalDebit').textContent = '$' + totalDebit.toFixed(2);
    document.getElementById('apTotalCredit').textContent = '$' + totalCredit.toFixed(2);
}

// Search functionality for Inventory
function searchInventory() {
    const searchInput = document.getElementById('invSearchInput');
    const searchTerm = searchInput.value.toLowerCase().trim();
    const tbody = document.getElementById('inventoryTableBody');
    const rows = tbody.querySelectorAll('tr');
    
    let visibleCount = 0;
    let totalValue = 0;
    let totalDebit = 0;
    let totalCredit = 0;
    
    rows.forEach(row => {
        // Skip empty rows or "no data" rows
        if (row.querySelector('td[colspan]')) {
            row.style.display = searchTerm === '' ? '' : 'none';
            return;
        }
        
        // Get all text content from the row
        const rowText = row.textContent.toLowerCase();
        
        // Show/hide based on search term
        if (searchTerm === '' || rowText.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
            
            // Extract numeric values from visible rows for totals
            const cells = row.querySelectorAll('td');
            if (cells.length >= 7) {
                // Parse amounts from cells (skip $ and commas)
                const valueText = cells[4].textContent.replace(/[$,]/g, '');
                const debitText = cells[5].textContent.replace(/[$,]/g, '');
                const creditText = cells[6].textContent.replace(/[$,]/g, '');
                
                totalValue += parseFloat(valueText) || 0;
                totalDebit += parseFloat(debitText) || 0;
                totalCredit += parseFloat(creditText) || 0;
            }
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update totals
    document.getElementById('invTotalValue').textContent = '$' + totalValue.toFixed(2);
    document.getElementById('invTotalDebit').textContent = '$' + totalDebit.toFixed(2);
    document.getElementById('invTotalCredit').textContent = '$' + totalCredit.toFixed(2);
}

// Search functionality for Current Liabilities
function searchCurrentLiabilities() {
    const searchInput = document.getElementById('clSearchInput');
    const searchTerm = searchInput.value.toLowerCase().trim();
    const tbody = document.getElementById('currentLiabilitiesTableBody');
    const rows = tbody.querySelectorAll('tr');
    
    let visibleCount = 0;
    let totalDebit = 0;
    let totalCredit = 0;
    let totalBalance = 0;
    
    rows.forEach(row => {
        // Skip empty rows or "no data" rows
        if (row.querySelector('td[colspan]')) {
            row.style.display = searchTerm === '' ? '' : 'none';
            return;
        }
        
        // Get all text content from the row
        const rowText = row.textContent.toLowerCase();
        
        // Show/hide based on search term
        if (searchTerm === '' || rowText.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
            
            // Extract numeric values from visible rows for totals
            const cells = row.querySelectorAll('td');
            if (cells.length >= 8) {
                // Parse amounts from cells (skip $ and commas)
                const debitText = cells[5].textContent.replace(/[$,]/g, '');
                const creditText = cells[6].textContent.replace(/[$,]/g, '');
                const balanceText = cells[7].textContent.replace(/[$,]/g, '');
                
                totalDebit += parseFloat(debitText) || 0;
                totalCredit += parseFloat(creditText) || 0;
                totalBalance += parseFloat(balanceText) || 0;
            }
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update totals
    document.getElementById('clTotalDebit').textContent = '$' + totalDebit.toFixed(2);
    document.getElementById('clTotalCredit').textContent = '$' + totalCredit.toFixed(2);
    document.getElementById('clCurrentBalance').textContent = '$' + totalBalance.toFixed(2);
}

// Make all functions globally accessible
window.showAccountsReceivable = showAccountsReceivable;
window.showAccountsPayable = showAccountsPayable;
window.showSupplierPayables = showSupplierPayables;
window.showAccountTransactions = showAccountTransactions;
window.showEquityDetails = showEquityDetails;
window.showCurrentLiabilitiesDetails = showCurrentLiabilitiesDetails;
window.showAllCashAccounts = showAllCashAccounts;
window.showPrepaymentsDetails = showPrepaymentsDetails;
window.showInventoryDetails = showInventoryDetails;
window.showJournalEntryDetails = showJournalEntryDetails;
window.closeJournalEntryDetailsModal = closeJournalEntryDetailsModal;
window.createJournalEntryLink = createJournalEntryLink;
window.createJournalEntryReferenceLink = createJournalEntryReferenceLink;
window.closeAccountListSummaryModal = closeAccountListSummaryModal;
window.closeAccountsReceivableModal = closeAccountsReceivableModal;
window.closeAccountsPayableModal = closeAccountsPayableModal;
window.closeAccountTransactionsModal = closeAccountTransactionsModal;
window.closeEquityDetailsModal = closeEquityDetailsModal;
window.closeCurrentLiabilitiesModal = closeCurrentLiabilitiesModal;
window.searchAccountsReceivable = searchAccountsReceivable;
window.searchAccountsPayable = searchAccountsPayable;
window.searchInventory = searchInventory;
window.searchCurrentLiabilities = searchCurrentLiabilities;

// COMPREHENSIVE EVENT DELEGATION FOR ALL BALANCE SHEET ITEMS
// This handles clicks on all balance sheet items using data-action attributes
document.addEventListener('click', function(e) {
    // First check for journal entry links
    const journalEntryLink = e.target.closest('[data-journal-entry-id]');
    if (journalEntryLink) {
        const journalEntryId = journalEntryLink.getAttribute('data-journal-entry-id');
        if (journalEntryId && typeof window.showJournalEntryDetails === 'function') {
            e.preventDefault();
            e.stopPropagation();
            window.showJournalEntryDetails(parseInt(journalEntryId, 10));
            return false;
        }
    }
    
    // Check for balance sheet item clicks (using data-action attribute)
    let target = e.target;
    let depth = 0;
    const maxDepth = 5; // Check up to 5 levels up

    while (target && target !== document && depth < maxDepth) {
        const action = target.getAttribute('data-action');
        if (action) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Balance sheet item clicked:', action);
            
            // Handle different actions
            switch(action) {
                case 'showAllCashAccounts':
                    const cashDate = target.getAttribute('data-date');
                    console.log('showAllCashAccounts clicked, date:', cashDate);
                    if (typeof window.showAllCashAccounts === 'function') {
                        window.showAllCashAccounts(cashDate);
                    } else {
                        console.error('showAllCashAccounts not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showAccountsReceivable':
                    const arDate = target.getAttribute('data-date');
                    console.log('showAccountsReceivable clicked, date:', arDate);
                    if (typeof window.showAccountsReceivable === 'function') {
                        window.showAccountsReceivable(arDate);
                    } else {
                        console.error('showAccountsReceivable not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showPrepaymentsDetails':
                    const prepDate = target.getAttribute('data-date');
                    console.log('showPrepaymentsDetails clicked, date:', prepDate);
                    if (typeof window.showPrepaymentsDetails === 'function') {
                        window.showPrepaymentsDetails(prepDate);
                    } else {
                        console.error('showPrepaymentsDetails not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showAccountsPayable':
                    const apDate = target.getAttribute('data-date');
                    console.log('showAccountsPayable clicked, date:', apDate);
                    if (typeof window.showAccountsPayable === 'function') {
                        window.showAccountsPayable(apDate);
                    } else {
                        console.error('showAccountsPayable not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showSupplierPayables':
                    const spDate = target.getAttribute('data-date');
                    console.log('showSupplierPayables clicked, date:', spDate);
                    if (typeof window.showSupplierPayables === 'function') {
                        window.showSupplierPayables(spDate);
                    } else {
                        console.error('showSupplierPayables not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showAccountTransactions':
                    const accountId = target.getAttribute('data-account-id');
                    const accountName = target.getAttribute('data-account-name');
                    const atDate = target.getAttribute('data-date');
                    const startDate = target.getAttribute('data-start-date');
                    console.log('showAccountTransactions clicked, accountId:', accountId, 'accountName:', accountName, 'date:', atDate);
                    if (typeof window.showAccountTransactions === 'function') {
                        if (startDate) {
                            window.showAccountTransactions(accountId, accountName, atDate, startDate);
                        } else {
                            window.showAccountTransactions(accountId, accountName, atDate);
                        }
                    } else {
                        console.error('showAccountTransactions not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showEquityDetails':
                    const equityType = target.getAttribute('data-equity-type');
                    const period = target.getAttribute('data-period');
                    const eqDate = target.getAttribute('data-date');
                    console.log('showEquityDetails clicked, type:', equityType, 'period:', period, 'date:', eqDate);
                    if (typeof window.showEquityDetails === 'function') {
                        window.showEquityDetails(equityType, period, eqDate);
                    } else {
                        console.error('showEquityDetails not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showCurrentLiabilitiesDetails':
                    const clDate = target.getAttribute('data-date');
                    console.log('showCurrentLiabilitiesDetails clicked, date:', clDate);
                    if (typeof window.showCurrentLiabilitiesDetails === 'function') {
                        window.showCurrentLiabilitiesDetails(clDate);
                    } else {
                        console.error('showCurrentLiabilitiesDetails not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
                    
                case 'showInventoryDetails':
                    const invDate = target.getAttribute('data-date');
                    console.log('showInventoryDetails clicked, date:', invDate);
                    if (typeof window.showInventoryDetails === 'function') {
                        window.showInventoryDetails(invDate);
                    } else {
                        console.error('showInventoryDetails not available');
                        alert('Function not available. Please refresh the page.');
                    }
                    return false;
            }
        }
        
        target = target.parentElement;
        depth++;
    }
}, true); // Use capture phase

console.log('Event delegation set up successfully!');
</script>
@endsection

