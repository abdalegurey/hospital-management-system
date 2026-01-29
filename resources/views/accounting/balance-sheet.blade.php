@extends('layouts.app')

@section('content')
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
                <a href="{{ route('accounting.balance-sheet.pdf', ['as_of_date' => $balanceSheet['as_of_date'], 'view' => 'true']) }}" 
                   class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                   target="_blank">
                    <i class="fas fa-eye mr-2"></i>View PDF
                </a>
                <a href="{{ route('accounting.balance-sheet.pdf', ['as_of_date' => $balanceSheet['as_of_date']]) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.balance-sheet.excel', ['as_of_date' => $balanceSheet['as_of_date']]) }}" 
                   class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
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
        <div class="bg-white rounded-lg shadow overflow-hidden">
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
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showAllCashAccounts('{{ $balanceSheet['as_of_date'] }}')">Bank and Cash Accounts</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                                </div>
                                <!-- Individual Accounts with Types -->
                                @if(isset($balanceSheet['assets']['current_assets']['cash']['accounts']) && $balanceSheet['assets']['current_assets']['cash']['accounts']->count() > 0)
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['cash']['accounts'] as $account)
                                        @if($account->current_balance != 0 || $account->transactions_count > 0)
                                        <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                             onclick="showAccountTransactions({{ $account->id }}, '{{ $account->account_name }}', '{{ $balanceSheet['as_of_date'] }}')">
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
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showAccountsReceivable('{{ $balanceSheet['as_of_date'] }}')">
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
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showOutstandingPayments('{{ $balanceSheet['as_of_date'] }}')">101404 Outstanding Payments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['outstanding_payments'], 2) }}</span>
                                </div>
                                @endif
                                
                                <!-- Inventory Valuation -->
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showInventoryDetails('{{ $balanceSheet['as_of_date'] }}')">
                                        110100 Inventory Valuation
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['inventory'], 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Total Current Assets (indented items) -->
                            <div class="ml-6 mb-2">
                                <div class="flex justify-between text-sm font-semibold text-gray-700 border-t pt-1">
                                    <span>Total Current Assets</span>
                                    <span class="font-mono">${{ number_format(($balanceSheet['assets']['current_assets']['outstanding_payments'] ?? 0) + $balanceSheet['assets']['current_assets']['inventory'], 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Prepayments -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showPrepaymentsDetails('{{ $balanceSheet['as_of_date'] }}')">Prepayments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['prepayments'] ?? 0, 2) }}</span>
                                </div>
                                @if(isset($balanceSheet['assets']['current_assets']['prepayment_accounts']) && $balanceSheet['assets']['current_assets']['prepayment_accounts']->count() > 0)
                                <div class="ml-6 space-y-1 mb-2">
                                    @foreach($balanceSheet['assets']['current_assets']['prepayment_accounts'] as $prepaymentAccount)
                                        @php
                                            $balance = isset($prepaymentAccount->calculated_balance) ? $prepaymentAccount->calculated_balance : max(0, $prepaymentAccount->current_balance ?? 0);
                                        @endphp
                                        @if($balance != 0)
                                        <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                             onclick="showAccountTransactions({{ $prepaymentAccount->id }}, '{{ $prepaymentAccount->account_name }}', '{{ $balanceSheet['as_of_date'] }}', '{{ $balanceSheet['as_of_date'] }}')">
                                            <span>
                                                {{ $prepaymentAccount->account_name }}
                                                @if($prepaymentAccount->account_number)
                                                    <span class="text-xs text-gray-400">({{ $prepaymentAccount->account_number }})</span>
                                                @endif
                                            </span>
                                            <span class="font-mono">${{ number_format($balance, 2) }}</span>
                                        </div>
                                        @endif
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            
                            <!-- Total Current Assets (main) -->
                            <div class="flex justify-between font-bold text-gray-800 border-t-2 pt-2 mt-2">
                                <span class="cursor-pointer hover:text-blue-600" onclick="showAllCurrentAssets('{{ $balanceSheet['as_of_date'] }}')">Total Current Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Fixed Assets -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Fixed Assets</h4>
                            
                            @if(isset($balanceSheet['assets']['fixed_assets']['chart_of_accounts_accounts']) && $balanceSheet['assets']['fixed_assets']['chart_of_accounts_accounts']->count() > 0)
                            <div class="ml-6 space-y-1 mb-2">
                                @foreach($balanceSheet['assets']['fixed_assets']['chart_of_accounts_accounts'] as $fixedAssetAccount)
                                    @php
                                        // Use calculated_balance if available (ensures non-negative), otherwise use current_balance
                                        $balance = isset($fixedAssetAccount->calculated_balance) ? $fixedAssetAccount->calculated_balance : max(0, $fixedAssetAccount->current_balance ?? 0);
                                    @endphp
                                    @if($balance != 0)
                                    <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                         onclick="showAccountTransactions({{ $fixedAssetAccount->id }}, '{{ $fixedAssetAccount->account_name }}', '{{ $balanceSheet['as_of_date'] }}', '{{ $balanceSheet['as_of_date'] }}')">
                                        <span>
                                            {{ $fixedAssetAccount->account_name }}
                                            @if($fixedAssetAccount->account_number)
                                                <span class="text-xs text-gray-400">({{ $fixedAssetAccount->account_number }})</span>
                                            @endif
                                        </span>
                                        <span class="font-mono">${{ number_format($balance, 2) }}</span>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                            @endif
                            
                            @if(isset($balanceSheet['assets']['fixed_assets']['equipment']) && $balanceSheet['assets']['fixed_assets']['equipment'] > 0)
                            <div class="ml-6 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>Physical Assets (Equipment)</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['equipment'], 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <div class="flex justify-between font-semibold text-gray-700 border-t pt-2 mt-2">
                                <span class="cursor-pointer hover:text-blue-600" onclick="showAllFixedAssets('{{ $balanceSheet['as_of_date'] }}')">Total Fixed Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Non-current Assets -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span class="cursor-pointer hover:text-blue-600" onclick="showNonCurrentAssets('{{ $balanceSheet['as_of_date'] }}')">Plus Non-current Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['non_current_assets'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL ASSETS -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4">
                            <span class="cursor-pointer hover:text-blue-600" onclick="showAllAssets('{{ $balanceSheet['as_of_date'] }}')">Total ASSETS</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- RIGHT COLUMN: LIABILITIES & EQUITY -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">LIABILITIES</h3>
                        
                        <!-- Current Liabilities -->
                        <div class="mb-4">
                            <h4 class="text-md font-semibold text-gray-700 mb-2">Current Liabilities</h4>
                            
                            <!-- Current Liability Accounts from Chart of Accounts -->
                            @if(isset($balanceSheet['liabilities']['current_liabilities']['current_liability_accounts']) && $balanceSheet['liabilities']['current_liabilities']['current_liability_accounts']->count() > 0)
                            <div class="ml-6 space-y-1 mb-2">
                                @foreach($balanceSheet['liabilities']['current_liabilities']['current_liability_accounts'] as $currentLiabilityAccount)
                                    @php
                                        $balance = isset($currentLiabilityAccount->calculated_balance) ? $currentLiabilityAccount->calculated_balance : max(0, $currentLiabilityAccount->current_balance ?? 0);
                                    @endphp
                                    @if($balance != 0)
                                    <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                         onclick="showAccountTransactions({{ $currentLiabilityAccount->id }}, '{{ $currentLiabilityAccount->account_name }}', '{{ $balanceSheet['as_of_date'] }}', '{{ $balanceSheet['as_of_date'] }}')">
                                        <span>
                                            {{ $currentLiabilityAccount->account_name }}
                                            @if($currentLiabilityAccount->account_number)
                                                <span class="text-xs text-gray-400">({{ $currentLiabilityAccount->account_number }})</span>
                                            @endif
                                        </span>
                                        <span class="font-mono">${{ number_format($balance, 2) }}</span>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                            @endif
                            
                            <!-- Other Current Liabilities (if any) -->
                            @if(($balanceSheet['liabilities']['current_liabilities']['other'] ?? 0) > 0)
                            <div class="ml-6 space-y-1 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-red-600" onclick="showCurrentLiabilitiesDetails('{{ $balanceSheet['as_of_date'] }}')">Other Current Liabilities</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['other'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <!-- Payables -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <span class="cursor-pointer hover:text-red-600" onclick="showAccountsPayable('{{ $balanceSheet['as_of_date'] }}')">
                                        Payables
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable'], 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Total Current Liabilities -->
                            <div class="flex justify-between font-bold text-gray-800 border-t-2 pt-2 mt-2">
                                <span class="cursor-pointer hover:text-red-600" onclick="showAllCurrentLiabilities('{{ $balanceSheet['as_of_date'] }}')">Total Current Liabilities</span>
                                <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Non-current Liabilities -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span class="cursor-pointer hover:text-red-600" onclick="showNonCurrentLiabilities('{{ $balanceSheet['as_of_date'] }}')">Plus Non-current Liabilities</span>
                                <span class="font-mono">${{ number_format($balanceSheet['liabilities']['non_current_liabilities'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL LIABILITIES -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4 mb-6">
                            <span class="cursor-pointer hover:text-red-600" onclick="showAllLiabilities('{{ $balanceSheet['as_of_date'] }}')">Total LIABILITIES</span>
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
                                    @if($account->current_balance != 0 || $account->transactions_count > 0)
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
                                    @endif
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
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['retained_earnings'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- TOTAL EQUITY -->
                        <div class="flex justify-between font-bold text-lg text-gray-900 border-t-2 pt-3 mt-4 mb-6">
                            <span class="cursor-pointer hover:text-blue-600" onclick="showAllEquity('{{ $balanceSheet['as_of_date'] }}')">Total EQUITY</span>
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
    const arTotalPaid = document.getElementById('arTotalPaid');
    const arTotalBalance = document.getElementById('arTotalBalance');
    const arTotalDebit = document.getElementById('arTotalDebit');
    const arTotalCredit = document.getElementById('arTotalCredit');
    
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4">Loading...</td></tr>';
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
        if (data.success) {
            tbody.innerHTML = '';
            
            if (!data.receivables || data.receivables.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-gray-500">No outstanding receivables found</td></tr>';
            } else {
                data.receivables.forEach(item => {
                    // Make debit and credit clickable links
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Determine link based on transaction type and reference
                    if (item.journal_entry_id) {
                        // Journal Entry
                        if (item.debit > 0) {
                            debitLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                        }
                        if (item.credit > 0) {
                            creditLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                        }
                    } else if (item.reference) {
                        // Link based on reference type
                        if (item.reference.startsWith('APT-')) {
                            const aptId = item.reference.replace('APT-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/appointments/${aptId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/appointments/${aptId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('SUR-')) {
                            const surId = item.reference.replace('SUR-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/surgeries/${surId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/surgeries/${surId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('INV-')) {
                            if (item.debit > 0) {
                                debitLink = `<a href="/pharmacy/invoices" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/pharmacy/invoices" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('LAB-')) {
                            const labId = item.reference.replace('LAB-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/lab-requests/${labId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/lab-requests/${labId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('RAD-')) {
                            const radMatch = item.reference.match(/RAD-\d+-\d+/);
                            if (radMatch) {
                                const radId = item.reference.replace('RAD-', '').replace(/\d+-/, '');
                                if (item.debit > 0) {
                                    debitLink = `<a href="/radiology/requests/${radId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                                }
                                if (item.credit > 0) {
                                    creditLink = `<a href="/radiology/requests/${radId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                                }
                            }
                        } else if (item.reference.startsWith('ADM-')) {
                            const admId = item.reference.replace('ADM-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/admissions/${admId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/admissions/${admId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('EMG-')) {
                            const emgId = item.reference.replace('EMG-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/emergency/${emgId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/emergency/${emgId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        }
                    }
                    
                    // Make Total Amount, Paid, and Balance also clickable
                    let totalAmountLink = `$${parseFloat(item.total_amount || 0).toFixed(2)}`;
                    let paidLink = `$${parseFloat(item.paid || 0).toFixed(2)}`;
                    let balanceLink = `$${parseFloat(item.balance || 0).toFixed(2)}`;
                    
                    // Use the same link logic for all monetary values
                    if (item.journal_entry_id) {
                        // Journal Entry - make all amounts clickable
                        if (item.total_amount > 0) {
                            totalAmountLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-gray-900 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.total_amount || 0).toFixed(2)}</a>`;
                        }
                        if (item.paid > 0) {
                            paidLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.paid || 0).toFixed(2)}</a>`;
                        }
                        if (item.balance > 0) {
                            balanceLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.balance || 0).toFixed(2)}</a>`;
                        }
                    } else if (item.reference) {
                        // Link based on reference type for all amounts
                        let linkUrl = null;
                        if (item.reference.startsWith('APT-')) {
                            const aptId = item.reference.replace('APT-', '');
                            linkUrl = `/appointments/${aptId}`;
                        } else if (item.reference.startsWith('SUR-')) {
                            const surId = item.reference.replace('SUR-', '');
                            linkUrl = `/surgeries/${surId}`;
                        } else if (item.reference.startsWith('INV-')) {
                            linkUrl = `/pharmacy/invoices`;
                        } else if (item.reference.startsWith('LAB-')) {
                            const labId = item.reference.replace('LAB-', '');
                            linkUrl = `/lab-requests/${labId}`;
                        } else if (item.reference.startsWith('RAD-')) {
                            const radMatch = item.reference.match(/RAD-\d+-\d+/);
                            if (radMatch) {
                                const radId = item.reference.replace('RAD-', '').replace(/\d+-/, '');
                                linkUrl = `/radiology/requests/${radId}`;
                            }
                        } else if (item.reference.startsWith('ADM-')) {
                            const admId = item.reference.replace('ADM-', '');
                            linkUrl = `/admissions/${admId}`;
                        } else if (item.reference.startsWith('EMG-')) {
                            const emgId = item.reference.replace('EMG-', '');
                            linkUrl = `/emergency/${emgId}`;
                        }
                        
                        if (linkUrl) {
                            if (item.total_amount > 0) {
                                totalAmountLink = `<a href="${linkUrl}" class="text-gray-900 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.total_amount || 0).toFixed(2)}</a>`;
                            }
                            if (item.paid > 0) {
                                paidLink = `<a href="${linkUrl}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.paid || 0).toFixed(2)}</a>`;
                            }
                            if (item.balance > 0) {
                                balanceLink = `<a href="${linkUrl}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.balance || 0).toFixed(2)}</a>`;
                            }
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.patient_name || item.customer_name || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.phone || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${totalAmountLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${paidLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${balanceLink}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals to ensure consistency with Balance Sheet
            const totalAmount = parseFloat(data.total_amount || 0);
            const totalPaid = parseFloat(data.total_paid || 0);
            const totalBalance = parseFloat(data.total_balance || 0);
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            
            arTotalAmount.textContent = '$' + totalAmount.toFixed(2);
            arTotalPaid.textContent = '$' + totalPaid.toFixed(2);
            arTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            arTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            arTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function closeAccountsReceivableModal() {
    document.getElementById('accountsReceivableModal').classList.add('hidden');
}

function showAccountsPayable(asOfDate) {
    const modal = document.getElementById('accountsPayableModal');
    const tbody = document.getElementById('accountsPayableTableBody');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    const apTotalBalance = document.getElementById('apTotalBalance');
    
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Loading...</td></tr>';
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
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error! status: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Accounts Payable Data:', data);
        if (data.success) {
            tbody.innerHTML = '';
            
            if (!data.payables || data.payables.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">No outstanding payables found</td></tr>';
            } else {
                console.log('Total payables:', data.payables.length);
                console.log('Payables array:', data.payables);
                
                // Sort by date (ascending for running balance calculation)
                const sortedPayables = [...data.payables].sort((a, b) => {
                    const dateA = new Date(a.date || '1900-01-01');
                    const dateB = new Date(b.date || '1900-01-01');
                    return dateA - dateB;
                });
                
                // Calculate running balance
                let runningBalance = 0;
                
                sortedPayables.forEach(item => {
                    console.log('Processing payable item:', item);
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    
                    const debit = parseFloat(item.debit || 0);
                    const credit = parseFloat(item.credit || 0);
                    
                    // For Payable accounts: Credit increases liability, Debit decreases
                    // Running balance = previous balance + credit - debit
                    runningBalance = runningBalance + credit - debit;
                    
                    // Format description (same as Chart of Accounts)
                    let description = item.supplier_name || item.vendor_name || item.partner || 'N/A';
                    
                    // Make description clickable if it's a journal entry reference
                    if (item.type === 'Journal Entry' && item.reference && item.reference !== 'N/A' && item.journal_entry_id) {
                        description = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">${description}</a>`;
                    } else if (item.type === 'Supplier Payable' && item.reference && item.reference.startsWith('SUP-')) {
                        const supplierId = item.reference.replace('SUP-', '');
                        description = `<a href="/pharmacist/suppliers/${supplierId}/view" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">${description}</a>`;
                    }
                    
                    // Color coding for balance (green if positive, red if negative)
                    const balanceColor = runningBalance >= 0 ? 'text-green-600' : 'text-red-600';
                    
                    // Make debit and credit clickable links
                    let debitLink = `$${debit.toFixed(2)}`;
                    let creditLink = `$${credit.toFixed(2)}`;
                    
                    // If it's a journal entry, link to the journal entry page
                    if (item.type === 'Journal Entry' && item.journal_entry_id) {
                        if (debit > 0) {
                            debitLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${debit.toFixed(2)}</a>`;
                        }
                        if (credit > 0) {
                            creditLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${credit.toFixed(2)}</a>`;
                        }
                    } else if (item.type === 'Supplier Payable' && item.reference && item.reference.startsWith('SUP-')) {
                        const supplierId = item.reference.replace('SUP-', '');
                        if (debit > 0) {
                            debitLink = `<a href="/pharmacist/suppliers/${supplierId}/view" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${debit.toFixed(2)}</a>`;
                        }
                        if (credit > 0) {
                            creditLink = `<a href="/pharmacist/suppliers/${supplierId}/view" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${credit.toFixed(2)}</a>`;
                        }
                    }
                    
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${description}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${balanceColor}">$${runningBalance.toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            const totalBalance = parseFloat(data.total_balance || (totalCredit - totalDebit)); // Use backend total_balance
            
            apTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            apTotalCredit.textContent = '$' + totalCredit.toFixed(2);
            apTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            
            // Set current balance (same as total balance from backend)
            const apCurrentBalance = document.getElementById('apCurrentBalance');
            if (apCurrentBalance) {
                apCurrentBalance.textContent = '$' + totalBalance.toFixed(2);
                apCurrentBalance.className = totalBalance >= 0 ? 'font-bold font-mono text-green-600' : 'font-bold font-mono text-red-600';
            }
        } else {
            const errorMsg = data.message || 'Error loading data';
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">' + errorMsg + '</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-red-500">Error loading data: ' + error.message + '</td></tr>';
    });
}

function closeAccountsPayableModal() {
    document.getElementById('accountsPayableModal').classList.add('hidden');
}

function showInventoryDetails(asOfDate) {
    const modal = document.getElementById('inventoryModal');
    const tbody = document.getElementById('inventoryTableBody');
    const totalValue = document.getElementById('inventoryTotalValue');
    const totalDebit = document.getElementById('inventoryTotalDebit');
    const totalCredit = document.getElementById('inventoryTotalCredit');
    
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
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            tbody.innerHTML = '';
            
            if (data.inventory.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No inventory items found</td></tr>';
            } else {
                data.inventory.forEach(item => {
                    // Make debit and credit clickable links if reference data is available
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Check if there's a journal entry ID or reference to link to
                    if (item.journal_entry_id) {
                        if (item.debit > 0) {
                            debitLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                        }
                        if (item.credit > 0) {
                            creditLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                        }
                    } else if (item.reference) {
                        // Link based on reference type
                        if (item.reference.startsWith('JE/') && item.journal_entry_id) {
                            if (item.debit > 0) {
                                debitLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('PUR-')) {
                            // Purchase reference
                            const purId = item.reference.replace('PUR-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/pharmacist/purchases/${purId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/pharmacist/purchases/${purId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        }
                    }
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 text-sm text-gray-900">${item.name}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.category}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">${item.quantity}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.purchase_price || 0).toFixed(4)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-600">$${parseFloat(item.total_value || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            totalValue.textContent = '$' + parseFloat(data.total_value || 0).toFixed(2);
            totalDebit.textContent = '$' + parseFloat(data.total_debit || 0).toFixed(2);
            totalCredit.textContent = '$' + parseFloat(data.total_credit || 0).toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading inventory</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading inventory</td></tr>';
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
                    
                    // Make debit and credit clickable links
                    let debitLink = transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-';
                    let creditLink = transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-';
                    
                    // Determine the link URL based on transaction type and reference
                    // Priority: journal_entry_id > reference pattern matching
                    if (transaction.journal_entry_id) {
                        // Journal Entry - use the journal_entry_id directly
                        if (transaction.debit > 0) {
                            debitLink = `<a href="/accounting/journal-entries/${transaction.journal_entry_id}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                        }
                        if (transaction.credit > 0) {
                            creditLink = `<a href="/accounting/journal-entries/${transaction.journal_entry_id}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                        }
                    } else if (transaction.type === 'Journal Entry' && transaction.reference && transaction.reference.startsWith('JE/')) {
                        // Try to extract journal entry ID from reference if journal_entry_id is not available
                        // Note: This is a fallback - ideally journal_entry_id should always be provided
                        const jeMatch = transaction.reference.match(/JE\/\d+\/\d+\/(\d+)/);
                        if (jeMatch && jeMatch[1]) {
                            // We can't reliably get the ID from the reference number alone
                            // So we'll keep it as plain text for now
                        }
                    }
                    
                    // For other transaction types, link based on reference
                    if (!transaction.journal_entry_id && transaction.reference) {
                        // For other transaction types, link based on reference
                        if (transaction.reference.startsWith('APT-')) {
                            // Appointment
                            const aptId = transaction.reference.replace('APT-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/appointments/${aptId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/appointments/${aptId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('SUR-')) {
                            // Surgery
                            const surId = transaction.reference.replace('SUR-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/surgeries/${surId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/surgeries/${surId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('INV-')) {
                            // Pharmacy Invoice
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/pharmacy/invoices" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/pharmacy/invoices" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('LAB-')) {
                            // Lab Request
                            const labId = transaction.reference.replace('LAB-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/lab-requests/${labId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/lab-requests/${labId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('RAD-')) {
                            // Radiology Request
                            const radMatch = transaction.reference.match(/RAD-\d+-\d+/);
                            if (radMatch) {
                                const radId = transaction.reference.replace('RAD-', '').replace(/\d+-/, '');
                                if (transaction.debit > 0) {
                                    debitLink = `<a href="/radiology/requests/${radId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                                }
                                if (transaction.credit > 0) {
                                    creditLink = `<a href="/radiology/requests/${radId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                                }
                            }
                        } else if (transaction.reference.startsWith('ADM-')) {
                            // Admission
                            const admId = transaction.reference.replace('ADM-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/admissions/${admId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/admissions/${admId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('EMG-')) {
                            // Emergency Billing
                            const emgId = transaction.reference.replace('EMG-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/emergency/${emgId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/emergency/${emgId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
                        } else if (transaction.reference.startsWith('TXN-')) {
                            // Financial Transaction
                            const txnId = transaction.reference.replace('TXN-', '');
                            if (transaction.debit > 0) {
                                debitLink = `<a href="/accounting/transactions/${txnId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                            }
                            if (transaction.credit > 0) {
                                creditLink = `<a href="/accounting/transactions/${txnId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                            }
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
            
            totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
            totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
            currentBalance.textContent = '$' + parseFloat(data.current_balance || 0).toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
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
                    // Make debit and credit clickable links
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Determine link based on transaction type and reference
                    if (item.journal_entry_id) {
                        // Journal Entry
                        if (item.debit > 0) {
                            debitLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                        }
                        if (item.credit > 0) {
                            creditLink = `<a href="/accounting/journal-entries/${item.journal_entry_id}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                        }
                    } else if (item.reference) {
                        // Link based on reference type
                        if (item.reference.startsWith('JE/')) {
                            // Try to extract journal entry ID from reference
                            // Note: This is a fallback - ideally journal_entry_id should be provided
                        } else if (item.reference.startsWith('APT-')) {
                            const aptId = item.reference.replace('APT-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/appointments/${aptId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/appointments/${aptId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('SUR-')) {
                            const surId = item.reference.replace('SUR-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/surgeries/${surId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/surgeries/${surId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
                        } else if (item.reference.startsWith('TXN-')) {
                            const txnId = item.reference.replace('TXN-', '');
                            if (item.debit > 0) {
                                debitLink = `<a href="/accounting/transactions/${txnId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                            }
                            if (item.credit > 0) {
                                creditLink = `<a href="/accounting/transactions/${txnId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                            }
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

// Functions for combined account views
function showAllCashAccounts(asOfDate) {
    // Get all cash/bank accounts and show combined transactions
    const cashAccounts = @json($balanceSheet['assets']['current_assets']['cash']['accounts'] ?? []);
    if (cashAccounts.length === 0) {
        alert('No cash accounts found');
        return;
    }
    
    // Show first account's transactions (or could show combined view)
    if (cashAccounts.length > 0 && cashAccounts[0].id) {
        showAccountTransactions(cashAccounts[0].id, 'All Cash Accounts', asOfDate);
    }
}

function showPrepaymentsDetails(asOfDate) {
    // Find prepayment accounts and show transactions
    alert('Prepayments details - This feature will show all prepayment transactions');
    // TODO: Implement prepayments detail view
}

function showAllCurrentAssets(asOfDate) {
    alert('All Current Assets - This feature will show combined transactions from all current asset accounts');
    // TODO: Implement combined current assets view
}

function showAllFixedAssets(asOfDate) {
    const fixedAssets = @json($balanceSheet['assets']['fixed_assets']['chart_of_accounts_accounts'] ?? []);
    if (fixedAssets.length === 0) {
        alert('No fixed assets found');
        return;
    }
    
    // Show first fixed asset's transactions (or could show combined view)
    if (fixedAssets.length > 0 && fixedAssets[0].id) {
        showAccountTransactions(fixedAssets[0].id, 'All Fixed Assets', asOfDate);
    }
}

function showCurrentLiabilitiesDetails(asOfDate) {
    alert('Current Liabilities details - This feature will show all current liability transactions');
    // TODO: Implement current liabilities detail view
}

function showAllCurrentLiabilities(asOfDate) {
    // Show payables as the main current liability
    showAccountsPayable(asOfDate);
}

function showAllAssets(asOfDate) {
    alert('All Assets - This feature will show combined transactions from all asset accounts');
    // TODO: Implement combined assets view
}

function showAllLiabilities(asOfDate) {
    // Show payables as the main liability
    showAccountsPayable(asOfDate);
}

function showAllEquity(asOfDate) {
    // Get all equity accounts and show first one's transactions
    const equityAccounts = @json($balanceSheet['equity']['equity_accounts']['accounts'] ?? []);
    if (equityAccounts.length > 0 && equityAccounts[0].id) {
        showAccountTransactions(equityAccounts[0].id, 'All Equity Accounts', asOfDate);
    } else {
        // Show retained earnings if no equity accounts
        showEquityDetails('retained', 'current', asOfDate);
    }
}

function showOutstandingPayments(asOfDate) {
    // Find outstanding payments account and show transactions
    alert('Outstanding Payments - Finding account transactions...');
    // TODO: Find the specific account for outstanding payments and show transactions
}

function showNonCurrentAssets(asOfDate) {
    // Find non-current asset accounts and show transactions
    alert('Non-current Assets - Finding account transactions...');
    // TODO: Find non-current asset accounts and show transactions
}

function showNonCurrentLiabilities(asOfDate) {
    // Find non-current liability accounts and show transactions
    alert('Non-current Liabilities - Finding account transactions...');
    // TODO: Find non-current liability accounts and show transactions
}

function showPrepaymentsDetails(asOfDate) {
    // Find prepayment accounts and show transactions
    // Try to find prepayment account type
    alert('Prepayments - Finding account transactions...');
    // TODO: Find prepayment accounts and show transactions
}
</script>
@endsection
