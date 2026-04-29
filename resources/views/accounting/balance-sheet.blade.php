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
                                    <span>Bank and Cash Accounts</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                                </div>
                                <!-- Individual Accounts with Types -->
                                @if(isset($balanceSheet['assets']['current_assets']['cash']['accounts']) && $balanceSheet['assets']['current_assets']['cash']['accounts']->count() > 0)
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['cash']['accounts'] as $account)
                                    @if(abs($account->current_balance) > 0.01)
                                    <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                         data-action="showAccountTransactions"
                                         data-account-id="{{ $account->id }}"
                                         data-account-name="{{ $account->account_name }}"
                                         data-date="{{ $balanceSheet['as_of_date'] }}">
                                        <span>
                                            {{ $account->account_name }}
                                            <span class="text-xs text-gray-400">({{ $account->account_type }})</span>
                                        </span>
                                        <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                    </div>
                                    @endif
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            
                            <!-- Receivables -->
                            <!-- ACCOUNTING RULE: Receivables should always be displayed, even if $0.00 -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showAccountsReceivable" data-date="{{ $balanceSheet['as_of_date'] }}">
                                        Receivables
                                    </span>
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
                                    // Find Inventory Asset account by name (account_code column not available in this schema)
                                    $inventoryAccount = \App\Models\FinancialAccount::where(function($query) {
                                        $query->where('account_name', 'like', '%Inventory Asset%')
                                              ->orWhere('account_name', 'like', '%Inventory Valuation%')
                                              ->orWhere('account_name', 'like', '%Inventory%');
                                    })
                                    ->where('account_category', 'Asset')
                                    ->first();
                                @endphp
                                <div class="flex justify-between text-sm text-gray-600">
                                    @if($inventoryAccount)
                                        <span class="cursor-pointer hover:text-blue-600" 
                                              data-action="showAccountTransactions"
                                              data-account-id="{{ $inventoryAccount->id }}"
                                              data-account-name="{{ $inventoryAccount->account_name }}"
                                              data-date="{{ $balanceSheet['as_of_date'] }}">
                                            110100 Inventory Valuation
                                        </span>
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
                                    <span>Prepayments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['prepayments'] ?? 0, 2) }}</span>
                                </div>
                                <!-- Individual Prepayment Accounts -->
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['prepayment_accounts'] as $account)
                                    <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded"
                                         data-action="showAccountTransactions"
                                         data-account-id="{{ $account->id }}"
                                         data-account-name="{{ $account->account_name }}"
                                         data-date="{{ $balanceSheet['as_of_date'] }}">
                                        <span>
                                            {{ $account->account_name }}
                                            @if($account->account_code)
                                            <span class="text-xs text-gray-400">({{ $account->account_code }})</span>
                                            @endif
                                        </span>
                                        <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                    </div>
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
                                <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded"
                                     data-action="showAccountTransactions"
                                     data-account-id="{{ $account->id }}"
                                     data-account-name="{{ $account->account_name }}"
                                     data-date="{{ $balanceSheet['as_of_date'] }}">
                                    <span>
                                        {{ $account->account_name }}
                                        @if($account->account_code)
                                        <span class="text-xs text-gray-400">({{ $account->account_code }})</span>
                                        @endif
                                    </span>
                                    <span class="font-mono">${{ number_format($assetValue, 2) }}</span>
                                </div>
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
                                    <span class="cursor-pointer hover:text-red-600" data-action="showAccountsPayable" data-date="{{ $balanceSheet['as_of_date'] }}">
                                        Accounts Payable
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable'], 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <!-- Supplier Payables -->
                            @if(abs($balanceSheet['liabilities']['current_liabilities']['supplier_payables'] ?? 0) > 0.01)
                            <div class="mb-2 ml-4">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-red-600" data-action="showSupplierPayables" data-date="{{ $balanceSheet['as_of_date'] }}">
                                        Supplier Payables
                                    </span>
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
                            
                            <div class="ml-6 space-y-1 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showEquityDetails('unallocated', 'current', '{{ $balanceSheet['as_of_date'] }}')">
                                        Current Year Unallocated Earnings
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['current_year_unallocated'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showEquityDetails('unallocated', 'previous', '{{ $balanceSheet['as_of_date'] }}')">
                                        Previous Years Unallocated Earnings
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['previous_years_unallocated'] ?? 0, 2) }}</span>
                                </div>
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
                                <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                     onclick="showAccountTransactions({{ $account->id }}, '{{ $account->account_name }}', '{{ $balanceSheet['as_of_date'] }}')">
                                    <span>
                                        {{ $account->account_name }}
                                        <span class="text-xs text-gray-400">({{ $account->account_type }})</span>
                                    </span>
                                    <span class="font-mono {{ $account->current_balance < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                        ${{ number_format($account->current_balance, 2) }}
                                    </span>
                                </div>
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
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showEquityDetails('retained', 'current', '{{ $balanceSheet['as_of_date'] }}')">
                                        Current Year Retained Earnings
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['current_year_retained'] ?? $balanceSheet['equity']['retained_earnings'], 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showEquityDetails('retained', 'previous', '{{ $balanceSheet['as_of_date'] }}')">
                                        Previous Years Retained Earnings
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['previous_years_retained'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            
                            <div class="ml-6 flex justify-between text-sm font-semibold text-gray-700 border-t pt-1 mb-2">
                                <span>Total Retained Earnings</span>
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['retained_earnings'] ?? (($balanceSheet['equity']['current_year_retained'] ?? 0) + ($balanceSheet['equity']['previous_years_retained'] ?? 0)), 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL EQUITY -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4 mb-6">
                            <span>Total EQUITY</span>
                            <span class="font-mono">${{ number_format($balanceSheet['equity']['total'], 2) }}</span>
                        </div>
                        
                        <!-- LIABILITIES + EQUITY -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4">
                            <span>LIABILITIES + EQUITY</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['total'] + $balanceSheet['equity']['total'], 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include modals and JavaScript (keep existing modals) -->
@include('accounting.balance-sheet-modals')

<script>
// Keep all existing JavaScript functions from the original file
function showAccountsReceivable(asOfDate) {
    const modal = document.getElementById('accountsReceivableModal');
    const tbody = document.getElementById('accountsReceivableTableBody');
    const arTotalAmount = document.getElementById('arTotalAmount');
    const arTotalDiscount = document.getElementById('arTotalDiscount');
    const arTotalPaid = document.getElementById('arTotalPaid');
    const arTotalBalance = document.getElementById('arTotalBalance');
    const arTotalDebit = document.getElementById('arTotalDebit');
    const arTotalCredit = document.getElementById('arTotalCredit');
    
    console.log('showAccountsReceivable called with date:', asOfDate);
    
    tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.accounts-receivable-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: asOfDate
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Receivables data received:', data);
        if (data.success) {
            tbody.innerHTML = '';
            
            if (!data.receivables || data.receivables.length === 0) {
                console.log('No receivables found. Total balance:', data.total_balance);
                tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-gray-500">No outstanding receivables found</td></tr>';
            } else {
                console.log('Found receivables:', data.receivables.length);
                data.receivables.forEach(item => {
                    // Create clickable links for debit/credit if journal_entry_id exists
                    let debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
                    let creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
                    
                    if (item.journal_entry_id && item.debit > 0) {
                        debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                    }
                    if (item.journal_entry_id && item.credit > 0) {
                        creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    const displayName = item.patient_name || item.customer_name || item.partner_name || 'N/A';
                    const displayPhone = item.patient_phone || item.customer_phone || item.phone || 'N/A';
                    const refText = String(item.reference || '');
                    let entryLabel = item.type || 'Ledger';
                    if (refText.startsWith('REV-')) {
                        entryLabel = 'Invoice';
                    } else if (refText.startsWith('RCPT-')) {
                        entryLabel = 'Payment';
                    } else if (refText.startsWith('DISC-')) {
                        entryLabel = 'Discount';
                    }

                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${entryLabel}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${displayName}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${displayPhone}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.total_amount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(item.discount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(item.paid || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(item.balance || 0).toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals to ensure consistency with Balance Sheet
            const totalAmount = parseFloat(data.total_amount || 0);
            const totalDiscount = parseFloat(data.total_discount || 0);
            const totalPaid = parseFloat(data.total_paid || 0);
            const totalBalance = parseFloat(data.total_balance || 0);
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            
            arTotalAmount.textContent = '$' + totalAmount.toFixed(2);
            arTotalDiscount.textContent = '$' + totalDiscount.toFixed(2);
            arTotalPaid.textContent = '$' + totalPaid.toFixed(2);
            arTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            arTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            arTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function closeAccountsReceivableModal() {
    document.getElementById('accountsReceivableModal').classList.add('hidden');
}

function showAccountsPayable(asOfDate) {
    const modal = document.getElementById('accountsPayableModal');
    const tbody = document.getElementById('accountsPayableTableBody');
    const apTotalBalance = document.getElementById('apTotalBalance');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.accounts-payable-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: asOfDate
        })

    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            
            if (data.payables.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-gray-500">No outstanding payables found</td></tr>';
            } else {
                data.payables.forEach(item => {
                    // Create clickable links for debit/credit if journal_entry_id exists
                    let debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
                    let creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
                    
                    if (item.journal_entry_id) {
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.supplier_name || item.vendor_name || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.phone || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(item.balance || 0).toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals to ensure consistency
            const totalBalance = parseFloat(data.total_balance || 0);
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            
            apTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            apTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            apTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function closeAccountsPayableModal() {
    document.getElementById('accountsPayableModal').classList.add('hidden');
}

function showSupplierPayables(asOfDate) {
    const modal = document.getElementById('accountsPayableModal');
    const tbody = document.getElementById('accountsPayableTableBody');
    const apTotalBalance = document.getElementById('apTotalBalance');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.supplier-payables-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: asOfDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            
            if (data.payables.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-gray-500">No outstanding supplier payables found</td></tr>';
            } else {
                data.payables.forEach(item => {
                    // Create clickable links for debit/credit if journal_entry_id exists
                    let debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
                    let creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
                    
                    if (item.journal_entry_id) {
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.supplier_name || item.vendor_name || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.phone || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(item.balance || 0).toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals to ensure consistency
            const totalBalance = parseFloat(data.total_balance || 0);
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            
            apTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            apTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            apTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function showInventoryDetails(asOfDate) {
    const modal = document.getElementById('inventoryModal');
    const tbody = document.getElementById('inventoryTableBody');
    const totalValue = document.getElementById('invTotalValue');
    const totalDebit = document.getElementById('invTotalDebit');
    const totalCredit = document.getElementById('invTotalCredit');
    
    if (!modal || !tbody) {
        console.error('Inventory modal elements not found');
        return;
    }
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.inventory-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: asOfDate
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            
            if (data.inventory.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No inventory items found</td></tr>';
            } else {
                data.inventory.forEach(item => {
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 text-sm text-gray-900">${item.name}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.category}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">${item.quantity}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.purchase_price || 0).toFixed(4)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-600">$${parseFloat(item.total_value || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${item.journal_entry_id && item.debit > 0 ? createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb') : '$' + parseFloat(item.debit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${item.journal_entry_id && item.credit > 0 ? createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea') : '$' + parseFloat(item.credit || 0).toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            if (totalValue) totalValue.textContent = '$' + parseFloat(data.total_value || 0).toFixed(2);
            if (totalDebit) totalDebit.textContent = '$' + parseFloat(data.total_debit || 0).toFixed(2);
            if (totalCredit) totalCredit.textContent = '$' + parseFloat(data.total_credit || 0).toFixed(2);
        } else {
            const errorMsg = data.message || 'Error loading inventory';
            console.error('Server error:', errorMsg);
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">' + errorMsg + '</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading inventory: ' + error.message + '</td></tr>';
    });
}

function closeInventoryModal() {
    document.getElementById('inventoryModal').classList.add('hidden');
}

function showAccountTransactions(accountId, accountName, asOfDate) {
    const modal = document.getElementById('accountTransactionsModal');
    const modalTitle = document.getElementById('accountTransactionsTitle');
    const tbody = document.getElementById('accountTransactionsTableBody');
    const totalDebit = document.getElementById('atTotalDebit');
    const totalCredit = document.getElementById('atTotalCredit');
    const currentBalance = document.getElementById('atCurrentBalance');
    const balanceFormula = document.getElementById('atBalanceFormula');
    
    modalTitle.textContent = accountName + ' - Transactions';
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.account-transactions") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            account_id: accountId,
            as_of_date: asOfDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            let totalDebitAmount = 0;
            let totalCreditAmount = 0;
            
            if (data.transactions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
            } else {
                data.transactions.forEach(transaction => {
                    totalDebitAmount += parseFloat(transaction.debit || 0);
                    totalCreditAmount += parseFloat(transaction.credit || 0);
                    
                    // Create clickable links for debit/credit if journal_entry_id exists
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
                        // Non-journal entry transactions - just show the amount
                        if (transaction.debit > 0) {
                            debitLink = '<span class="text-red-600">$' + parseFloat(transaction.debit).toFixed(2) + '</span>';
                        }
                        if (transaction.credit > 0) {
                            creditLink = '<span class="text-green-600">$' + parseFloat(transaction.credit).toFixed(2) + '</span>';
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.date}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">${transaction.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${transaction.description}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${transaction.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use server-provided totals if available (more accurate), otherwise use calculated totals
            const finalTotalDebit = data.total_debit !== undefined ? parseFloat(data.total_debit) : totalDebitAmount;
            const finalTotalCredit = data.total_credit !== undefined ? parseFloat(data.total_credit) : totalCreditAmount;
            const actualBalance = parseFloat(data.current_balance || 0);
            
            totalDebit.textContent = '$' + finalTotalDebit.toFixed(2);
            totalCredit.textContent = '$' + finalTotalCredit.toFixed(2);
            currentBalance.textContent = '$' + actualBalance.toFixed(2);

            if (balanceFormula) {
                const category = (data.account_category || '').toLowerCase();
                const isDebitNormal = category === 'asset' || category === 'expense';
                const left = isDebitNormal ? finalTotalDebit : finalTotalCredit;
                const right = isDebitNormal ? finalTotalCredit : finalTotalDebit;
                const labelLeft = isDebitNormal ? 'Total Debit' : 'Total Credit';
                const labelRight = isDebitNormal ? 'Total Credit' : 'Total Debit';
                balanceFormula.textContent =
                    `So the current balance = ${labelLeft} $${left.toFixed(2)} − ${labelRight} $${right.toFixed(2)} = $${actualBalance.toFixed(2)}`;
            }
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
            if (balanceFormula) balanceFormula.textContent = '';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
        if (balanceFormula) balanceFormula.textContent = '';
    });
}

function closeAccountTransactionsModal() {
    document.getElementById('accountTransactionsModal').classList.add('hidden');
}

function showEquityDetails(equityType, period, asOfDate) {
    const modal = document.getElementById('equityDetailsModal');
    const title = document.getElementById('equityDetailsTitle');
    const tbody = document.getElementById('equityDetailsTableBody');
    const totalAmount = document.getElementById('equityTotalAmount');
    const totalAmountFooter = document.getElementById('equityTotalAmountFooter');
    const totalDebit = document.getElementById('equityTotalDebit');
    const totalCredit = document.getElementById('equityTotalCredit');
    
    // Set title based on type and period
    const titleText = equityType === 'retained' 
        ? (period === 'current' ? 'Current Year Retained Earnings - Details' : 'Previous Years Retained Earnings - Details')
        : (period === 'current' ? 'Current Year Unallocated Earnings - Details' : 'Previous Years Unallocated Earnings - Details');
    title.textContent = titleText;
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    fetch('{{ route("accounting.equity-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            equity_type: equityType,
            period: period,
            as_of_date: asOfDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            
            if (!data.transactions || data.transactions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
            } else {
                data.transactions.forEach(item => {
                    // Create clickable links for debit/credit if journal_entry_id exists
                    let debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
                    let creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
                    
                    if (item.journal_entry_id) {
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.description || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.amount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            totalAmount.textContent = '$' + parseFloat(data.total_amount || 0).toFixed(2);
            totalAmountFooter.textContent = '$' + parseFloat(data.total_amount || 0).toFixed(2);
            totalDebit.textContent = '$' + parseFloat(data.total_debit || 0).toFixed(2);
            totalCredit.textContent = '$' + parseFloat(data.total_credit || 0).toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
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

// Helper function to create clickable journal entry links
function createJournalEntryLink(amount, journalEntryId, colorClass, colorStyle) {
    const numericAmount = parseFloat(amount || 0);
    if (!journalEntryId || numericAmount <= 0) {
        return numericAmount > 0 ? '$' + numericAmount.toFixed(2) : '-';
    }

    return `<a href="/accounting/journal-entries/${journalEntryId}" 
                data-journal-entry-id="${journalEntryId}" 
                target="_blank" 
                class="${colorClass} hover:underline cursor-pointer" 
                style="color: ${colorStyle}; text-decoration: underline;">$${numericAmount.toFixed(2)}</a>`;
}

// Stub functions for missing handlers (can be implemented later if needed)
function showAllCashAccounts(asOfDate) {
    console.log('showAllCashAccounts called with date:', asOfDate);
    // This could show a modal with all cash accounts - for now just log
    alert('All Cash Accounts view - Coming soon');
}

function showPrepaymentsDetails(asOfDate) {
    console.log('showPrepaymentsDetails called with date:', asOfDate);
    // Prepayments are already shown as individual accounts with showAccountTransactions
    // This function can be implemented if a summary view is needed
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

