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
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showAllCashAccounts" data-date="{{ $balanceSheet['as_of_date'] }}">Bank and Cash Accounts</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                                </div>
                                <!-- Individual Accounts with Types -->
                                @if(isset($balanceSheet['assets']['current_assets']['cash']['accounts']) && $balanceSheet['assets']['current_assets']['cash']['accounts']->count() > 0)
                                <div class="ml-6 space-y-1">
                                    @foreach($balanceSheet['assets']['current_assets']['cash']['accounts'] as $account)
                                        @if($account->current_balance != 0 || $account->transactions_count > 0)
                                        <div class="flex justify-between text-sm text-gray-600 cursor-pointer hover:bg-gray-50 px-2 py-1 rounded" 
                                             data-action="showAccountTransactions" data-account-id="{{ $account->id }}" data-account-name="{{ $account->account_name }}" data-date="{{ $balanceSheet['as_of_date'] }}">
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
                                    <span class="cursor-pointer hover:text-blue-600" onclick="showOutstandingPayments('{{ $balanceSheet['as_of_date'] }}')">101404 Outstanding Payments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['outstanding_payments'], 2) }}</span>
                                </div>
                                @endif
                                
                                <!-- Inventory Valuation -->
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showInventoryDetails" data-date="{{ $balanceSheet['as_of_date'] }}">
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
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showPrepaymentsDetails" data-date="{{ $balanceSheet['as_of_date'] }}">Prepayments</span>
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
                                             data-action="showAccountTransactions" data-account-id="{{ $prepaymentAccount->id }}" data-account-name="{{ $prepaymentAccount->account_name }}" data-date="{{ $balanceSheet['as_of_date'] }}" data-start-date="{{ $balanceSheet['as_of_date'] }}">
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
                                         data-action="showAccountTransactions" data-account-id="{{ $fixedAssetAccount->id }}" data-account-name="{{ $fixedAssetAccount->account_name }}" data-date="{{ $balanceSheet['as_of_date'] }}" data-start-date="{{ $balanceSheet['as_of_date'] }}">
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
                                         data-action="showAccountTransactions" data-account-id="{{ $currentLiabilityAccount->id }}" data-account-name="{{ $currentLiabilityAccount->account_name }}" data-date="{{ $balanceSheet['as_of_date'] }}" data-start-date="{{ $balanceSheet['as_of_date'] }}">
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
                                    <span class="cursor-pointer hover:text-red-600" data-action="showCurrentLiabilitiesDetails" data-date="{{ $balanceSheet['as_of_date'] }}">Other Current Liabilities</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['other'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            @endif
                            
                            <!-- Payables -->
                            <div class="mb-2">
                                <div class="flex justify-between text-gray-700">
                                    <span class="cursor-pointer hover:text-red-600" data-action="showAccountsPayable" data-date="{{ $balanceSheet['as_of_date'] }}">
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
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showEquityDetails" data-equity-type="unallocated" data-period="current" data-date="{{ $balanceSheet['as_of_date'] }}">
                                        Current Year Unallocated Earnings
                                    </span>
                                    <span class="font-mono">${{ number_format($balanceSheet['equity']['current_year_unallocated'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showEquityDetails" data-equity-type="unallocated" data-period="previous" data-date="{{ $balanceSheet['as_of_date'] }}">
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
                                         data-action="showAccountTransactions" data-account-id="{{ $account->id }}" data-account-name="{{ $account->account_name }}" data-date="{{ $balanceSheet['as_of_date'] }}">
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
                                    <span class="cursor-pointer hover:text-blue-600" data-action="showEquityDetails" data-equity-type="retained" data-period="current" data-date="{{ $balanceSheet['as_of_date'] }}">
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
// Define showJournalEntryDetails function FIRST - before any event listeners
function showJournalEntryDetails(journalEntryId) {
    console.log('showJournalEntryDetails called with ID:', journalEntryId);
    if (!journalEntryId) {
        console.error('Journal Entry ID is required');
        alert('Error: Journal Entry ID is missing');
        return;
    }
    
    const modal = document.getElementById('journalEntryDetailsModal');
    if (!modal) {
        console.error('Journal Entry Details Modal not found');
        alert('Error: Modal not found. Please refresh the page.');
        return;
    }
    
    const title = document.getElementById('journalEntryDetailsTitle');
    const content = document.getElementById('journalEntryDetailsContent');
    
    if (!title || !content) {
        console.error('Modal elements not found');
        alert('Error: Modal elements not found. Please refresh the page.');
        return;
    }
    
    // Show modal immediately - ensure it's visible
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    modal.style.zIndex = '9999';
    
    title.textContent = 'Journal Entry #' + journalEntryId + ' - Details';
    
    // Show loading state
    content.innerHTML = '<div class="text-center py-8"><p class="text-gray-500">Loading journal entry details...</p></div>';
    
    // Use iframe to load the journal entry page
    setTimeout(() => {
        const iframeHtml = `
            <div class="mb-4 flex justify-between items-center">
                <a href="/accounting/journal-entries/${journalEntryId}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-external-link-alt mr-1"></i>Open in New Tab
                </a>
                <button type="button" onclick="closeJournalEntryDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    Close
                </button>
            </div>
            <iframe src="/accounting/journal-entries/${journalEntryId}" 
                    class="w-full border border-gray-300 rounded" 
                    style="height: 600px; min-height: 400px;"
                    frameborder="0"
                    onload="console.log('Journal entry loaded:', ${journalEntryId})"
                    onerror="console.error('Error loading journal entry:', ${journalEntryId})">
            </iframe>
        `;
        content.innerHTML = iframeHtml;
    }, 100);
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

    return `<a href="/accounting/journal-entries/${journalEntryId}" data-journal-entry-id="${journalEntryId}" target="_blank" class="${colorClass} hover:underline cursor-pointer" style="color: ${colorStyle}; text-decoration: underline;">$${numericAmount.toFixed(2)}</a>`;
}

// Make functions globally accessible immediately
window.showJournalEntryDetails = showJournalEntryDetails;
window.closeJournalEntryDetailsModal = closeJournalEntryDetailsModal;
window.createJournalEntryLink = createJournalEntryLink;

// Test function availability on page load
console.log('showJournalEntryDetails function available:', typeof window.showJournalEntryDetails === 'function');
console.log('closeJournalEntryDetailsModal function available:', typeof window.closeJournalEntryDetailsModal === 'function');
console.log('createJournalEntryLink function available:', typeof window.createJournalEntryLink === 'function');

// Event delegation will be set up AFTER all functions are defined (at the end of script)

// Global variables to store current modal parameters
let currentArParams = { as_of_date: null };
let currentApParams = { as_of_date: null };
let currentInvParams = { as_of_date: null };
let currentAtParams = { account_id: null, account_name: null, as_of_date: null };
let currentEqParams = { equity_type: null, period: null, as_of_date: null };
let currentClParams = { as_of_date: null };

// Global variables to store original transaction data for search
let originalArData = [];
let originalApData = [];
let originalInvData = [];
let originalAtData = [];
let originalEqData = [];
let originalClData = [];

// Keep all existing JavaScript functions from the original file
function showAccountsReceivable(asOfDate) {
    const modal = document.getElementById('accountsReceivableModal');
    const tbody = document.getElementById('accountsReceivableTableBody');
    const arTotalAmount = document.getElementById('arTotalAmount');
    const arTotalPaid = document.getElementById('arTotalPaid');
    const arTotalBalance = document.getElementById('arTotalBalance');
    const arTotalDebit = document.getElementById('arTotalDebit');
    const arTotalCredit = document.getElementById('arTotalCredit');
    
    // Store parameters
    currentArParams = { as_of_date: asOfDate };
    
    // Initialize date fields
    document.getElementById('arFromDate').value = '';
    document.getElementById('arToDate').value = asOfDate;
    
    // Clear search input
    document.getElementById('arSearchInput').value = '';
    
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    loadAccountsReceivable();
}

function filterAccountsReceivable() {
    loadAccountsReceivable();
}

function loadAccountsReceivable() {
    const tbody = document.getElementById('accountsReceivableTableBody');
    const arTotalAmount = document.getElementById('arTotalAmount');
    const arTotalPaid = document.getElementById('arTotalPaid');
    const arTotalBalance = document.getElementById('arTotalBalance');
    const arTotalDebit = document.getElementById('arTotalDebit');
    const arTotalCredit = document.getElementById('arTotalCredit');
    
    const fromDate = document.getElementById('arFromDate').value || null;
    const toDate = document.getElementById('arToDate').value || currentArParams.as_of_date;
    
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.accounts-receivable-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store original data for search
            originalArData = data.receivables || [];
            renderAccountsReceivable(originalArData);
        } else {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function renderAccountsReceivable(receivables) {
    const tbody = document.getElementById('accountsReceivableTableBody');
    const arTotalAmount = document.getElementById('arTotalAmount');
    const arTotalPaid = document.getElementById('arTotalPaid');
    const arTotalBalance = document.getElementById('arTotalBalance');
    const arTotalDebit = document.getElementById('arTotalDebit');
    const arTotalCredit = document.getElementById('arTotalCredit');
    
    tbody.innerHTML = '';
    
    if (!receivables || receivables.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-gray-500">No outstanding receivables found</td></tr>';
    } else {
        receivables.forEach(item => {
                    // Make debit and credit clickable links
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Determine link based on transaction type and reference
                    if (item.journal_entry_id) {
                        // Journal Entry
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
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
                            totalAmountLink = createJournalEntryLink(item.total_amount, item.journal_entry_id, 'text-gray-900 hover:text-blue-800', '#111827');
                        }
                        if (item.paid > 0) {
                            paidLink = createJournalEntryLink(item.paid, item.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a');
                        }
                        if (item.balance > 0) {
                            balanceLink = createJournalEntryLink(item.balance, item.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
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
            
        // Calculate totals from filtered data
        const totalAmount = receivables.reduce((sum, item) => sum + parseFloat(item.total_amount || 0), 0);
        const totalPaid = receivables.reduce((sum, item) => sum + parseFloat(item.paid || 0), 0);
        const totalBalance = receivables.reduce((sum, item) => sum + parseFloat(item.balance || 0), 0);
        const totalDebit = receivables.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
        const totalCredit = receivables.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
        
        arTotalAmount.textContent = '$' + totalAmount.toFixed(2);
        arTotalPaid.textContent = '$' + totalPaid.toFixed(2);
        arTotalBalance.textContent = '$' + totalBalance.toFixed(2);
        arTotalDebit.textContent = '$' + totalDebit.toFixed(2);
        arTotalCredit.textContent = '$' + totalCredit.toFixed(2);
    }
}

function searchAccountsReceivable() {
    const searchQuery = document.getElementById('arSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderAccountsReceivable(originalArData);
        return;
    }
    
    const filtered = originalArData.filter(item => {
        const date = (item.date || '').toLowerCase();
        const type = (item.type || '').toLowerCase();
        const patientName = (item.patient_name || item.customer_name || '').toLowerCase();
        const phone = (item.phone || '').toLowerCase();
        const reference = (item.reference || '').toLowerCase();
        const totalAmount = (item.total_amount || 0).toString();
        const paid = (item.paid || 0).toString();
        const balance = (item.balance || 0).toString();
        
        return date.includes(searchQuery) ||
               type.includes(searchQuery) ||
               patientName.includes(searchQuery) ||
               phone.includes(searchQuery) ||
               reference.includes(searchQuery) ||
               totalAmount.includes(searchQuery) ||
               paid.includes(searchQuery) ||
               balance.includes(searchQuery);
    });
    
    renderAccountsReceivable(filtered);
}

function closeAccountsReceivableModal() {
    document.getElementById('accountsReceivableModal').classList.add('hidden');
}

function showAccountsPayable(asOfDate) {
    const modal = document.getElementById('accountsPayableModal');
    
    // Store parameters
    currentApParams = { as_of_date: asOfDate };
    
    // Initialize date fields and search
    const apFromDate = document.getElementById('apFromDate');
    const apToDate = document.getElementById('apToDate');
    const apSearchInput = document.getElementById('apSearchInput');
    
    if (apFromDate) apFromDate.value = '';
    if (apToDate) apToDate.value = asOfDate;
    if (apSearchInput) apSearchInput.value = '';
    
    modal.classList.remove('hidden');
    loadAccountsPayable();
}

function filterAccountsPayable() {
    loadAccountsPayable();
}

function loadAccountsPayable() {
    const tbody = document.getElementById('accountsPayableTableBody');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    const apTotalBalance = document.getElementById('apTotalBalance');
    
    const fromDate = document.getElementById('apFromDate').value || null;
    const toDate = document.getElementById('apToDate').value || currentApParams.as_of_date;
    
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.accounts-payable-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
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
            // Store original data for search
            originalApData = data.payables || [];
            renderAccountsPayable(originalApData);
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

function renderAccountsPayable(payables) {
    const tbody = document.getElementById('accountsPayableTableBody');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    const apTotalBalance = document.getElementById('apTotalBalance');
    
    tbody.innerHTML = '';
    
    if (!payables || payables.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">No outstanding payables found</td></tr>';
    } else {
        // Sort by date (ascending for running balance calculation)
        const sortedPayables = [...payables].sort((a, b) => {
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
                        description = `<a href="/accounting/journal-entries/${item.journal_entry_id}" data-journal-entry-id="${item.journal_entry_id}" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">${description}</a>`;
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
                            debitLink = createJournalEntryLink(debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (credit > 0) {
                            creditLink = createJournalEntryLink(credit, item.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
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
            
        // Calculate totals from filtered data
        const totalDebit = payables.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
        const totalCredit = payables.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
        const totalBalance = totalCredit - totalDebit;
        
        apTotalDebit.textContent = '$' + totalDebit.toFixed(2);
        apTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        apTotalBalance.textContent = '$' + totalBalance.toFixed(2);
        
        // Set current balance
        const apCurrentBalance = document.getElementById('apCurrentBalance');
        if (apCurrentBalance) {
            apCurrentBalance.textContent = '$' + totalBalance.toFixed(2);
            apCurrentBalance.className = totalBalance >= 0 ? 'font-bold font-mono text-green-600' : 'font-bold font-mono text-red-600';
        }
    }
}

function searchAccountsPayable() {
    const searchQuery = document.getElementById('apSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderAccountsPayable(originalApData);
        return;
    }
    
    const filtered = originalApData.filter(item => {
        const date = (item.date || '').toLowerCase();
        const description = (item.description || item.supplier_name || item.vendor_name || item.partner || '').toLowerCase();
        const reference = (item.reference || '').toLowerCase();
        const type = (item.type || '').toLowerCase();
        const debit = (item.debit || 0).toString();
        const credit = (item.credit || 0).toString();
        
        return date.includes(searchQuery) ||
               description.includes(searchQuery) ||
               reference.includes(searchQuery) ||
               type.includes(searchQuery) ||
               debit.includes(searchQuery) ||
               credit.includes(searchQuery);
    });
    
    renderAccountsPayable(filtered);
}

function closeAccountsPayableModal() {
    document.getElementById('accountsPayableModal').classList.add('hidden');
}

function showInventoryDetails(asOfDate) {
    const modal = document.getElementById('inventoryModal');
    
    // Store parameters
    currentInvParams = { as_of_date: asOfDate };
    
    // Initialize date fields and search
    const invFromDate = document.getElementById('invFromDate');
    const invToDate = document.getElementById('invToDate');
    const invSearchInput = document.getElementById('invSearchInput');
    
    if (invFromDate) invFromDate.value = '';
    if (invToDate) invToDate.value = asOfDate;
    if (invSearchInput) invSearchInput.value = '';
    
    modal.classList.remove('hidden');
    loadInventory();
}

function filterInventory() {
    loadInventory();
}

function loadInventory() {
    const tbody = document.getElementById('inventoryTableBody');
    const totalValue = document.getElementById('inventoryTotalValue');
    const totalDebit = document.getElementById('inventoryTotalDebit');
    const totalCredit = document.getElementById('inventoryTotalCredit');
    
    const fromDate = document.getElementById('invFromDate').value || null;
    const toDate = document.getElementById('invToDate').value || currentInvParams.as_of_date;
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.inventory-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store original data for search
            originalInvData = data.inventory || [];
            renderInventory(originalInvData);
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading inventory</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading inventory</td></tr>';
    });
}

function renderInventory(inventory) {
    const tbody = document.getElementById('inventoryTableBody');
    const totalValue = document.getElementById('inventoryTotalValue');
    const totalDebit = document.getElementById('inventoryTotalDebit');
    const totalCredit = document.getElementById('inventoryTotalCredit');
    
    tbody.innerHTML = '';
    
    if (inventory.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No inventory items found</td></tr>';
    } else {
        inventory.forEach(item => {
                    // Make debit and credit clickable links if reference data is available
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Check if there's a journal entry ID or reference to link to
                    if (item.journal_entry_id) {
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                        }
                    } else if (item.reference) {
                        // Link based on reference type
                        if (item.reference.startsWith('JE/') && item.journal_entry_id) {
                            if (item.debit > 0) {
                                debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                            }
                            if (item.credit > 0) {
                                creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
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
            
        const total = inventory.reduce((sum, item) => sum + parseFloat(item.total_value || 0), 0);
        const totalDebitAmount = inventory.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
        const totalCreditAmount = inventory.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
        
        totalValue.textContent = '$' + total.toFixed(2);
        totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
        totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
    }
}

function closeInventoryModal() {
    document.getElementById('inventoryModal').classList.add('hidden');
}

function showAccountTransactions(accountId, accountName, asOfDate, startDate = null) {
    const modal = document.getElementById('accountTransactionsModal');
    const modalTitle = document.getElementById('accountTransactionsTitle');
    
    // Store parameters
    currentAtParams = { account_id: accountId, account_name: accountName, as_of_date: asOfDate };
    
    // Initialize date fields
    document.getElementById('atFromDate').value = startDate || '';
    document.getElementById('atToDate').value = asOfDate;
    
    // Clear search input
    const searchInput = document.getElementById('atSearchInput');
    if (searchInput) {
        searchInput.value = '';
    }
    
    modalTitle.textContent = accountName + ' - Transactions';
    modal.classList.remove('hidden');
    loadAccountTransactions();
}

function filterAccountTransactions() {
    loadAccountTransactions();
}

function loadAccountTransactions() {
    const modalTitle = document.getElementById('accountTransactionsTitle');
    const tbody = document.getElementById('accountTransactionsTableBody');
    const totalDebit = document.getElementById('atTotalDebit');
    const totalCredit = document.getElementById('atTotalCredit');
    const currentBalance = document.getElementById('atCurrentBalance');
    
    const fromDate = document.getElementById('atFromDate').value || null;
    const toDate = document.getElementById('atToDate').value || currentAtParams.as_of_date;
    
    modalTitle.textContent = currentAtParams.account_name + ' - Transactions';
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.account-transactions") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            account_id: currentAtParams.account_id,
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store original data for search
            originalAtData = data.transactions || [];
            renderAccountTransactions(originalAtData);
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

function renderAccountTransactions(transactions) {
    const tbody = document.getElementById('accountTransactionsTableBody');
    const totalDebit = document.getElementById('atTotalDebit');
    const totalCredit = document.getElementById('atTotalCredit');
    
    tbody.innerHTML = '';
    let totalDebitAmount = 0;
    let totalCreditAmount = 0;
    
    if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        transactions.forEach(transaction => {
                    totalDebitAmount += parseFloat(transaction.debit || 0);
                    totalCreditAmount += parseFloat(transaction.credit || 0);
                    
                    // Make debit and credit clickable links
                    let debitLink = transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-';
                    let creditLink = transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-';
                    
                    // Determine the link URL based on transaction type and reference
                    // Priority: journal_entry_id > reference pattern matching
                    if (transaction.journal_entry_id) {
                        // Journal Entry - make clickable to show in modal
                        if (transaction.debit > 0) {
                            debitLink = createJournalEntryLink(transaction.debit, transaction.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
                        }
                        if (transaction.credit > 0) {
                            creditLink = createJournalEntryLink(transaction.credit, transaction.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a');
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
                    
                    // Create cells
                    const dateCell = document.createElement('td');
                    dateCell.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-900';
                    dateCell.textContent = transaction.date;
                    
                    const typeCell = document.createElement('td');
                    typeCell.className = 'px-6 py-4 text-sm text-gray-600';
                    typeCell.textContent = transaction.type;
                    
                    const descCell = document.createElement('td');
                    descCell.className = 'px-6 py-4 text-sm text-gray-900';
                    descCell.textContent = transaction.description;
                    
                    const refCell = document.createElement('td');
                    refCell.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-500';
                    refCell.textContent = transaction.reference;
                    
                    const debitCell = document.createElement('td');
                    debitCell.className = 'px-6 py-4 whitespace-nowrap text-sm text-right font-mono';
                    if (transaction.journal_entry_id && transaction.debit > 0) {
                        const debitAnchor = document.createElement('a');
                        debitAnchor.href = 'javascript:void(0)';
                        debitAnchor.setAttribute('data-journal-entry-id', transaction.journal_entry_id);
                        debitAnchor.className = 'text-red-600 hover:text-red-800 hover:underline cursor-pointer';
                        debitAnchor.style.color = '#dc2626';
                        debitAnchor.textContent = '$' + parseFloat(transaction.debit).toFixed(2);
                        debitAnchor.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            if (window.showJournalEntryDetails) {
                                window.showJournalEntryDetails(transaction.journal_entry_id);
                            }
                            return false;
                        });
                        debitCell.appendChild(debitAnchor);
                    } else {
                        debitCell.textContent = transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-';
                    }
                    
                    const creditCell = document.createElement('td');
                    creditCell.className = 'px-6 py-4 whitespace-nowrap text-sm text-right font-mono';
                    if (transaction.journal_entry_id && transaction.credit > 0) {
                        const creditAnchor = document.createElement('a');
                        creditAnchor.href = 'javascript:void(0)';
                        creditAnchor.setAttribute('data-journal-entry-id', transaction.journal_entry_id);
                        creditAnchor.className = 'text-green-600 hover:text-green-800 hover:underline cursor-pointer';
                        creditAnchor.style.color = '#16a34a';
                        creditAnchor.textContent = '$' + parseFloat(transaction.credit).toFixed(2);
                        creditAnchor.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            if (window.showJournalEntryDetails) {
                                window.showJournalEntryDetails(transaction.journal_entry_id);
                            }
                            return false;
                        });
                        creditCell.appendChild(creditAnchor);
                    } else {
                        creditCell.textContent = transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-';
                    }
                    
                    row.appendChild(dateCell);
                    row.appendChild(typeCell);
                    row.appendChild(descCell);
                    row.appendChild(refCell);
                    row.appendChild(debitCell);
                    row.appendChild(creditCell);
                    tbody.appendChild(row);
                    
                    // Re-attach event listeners to any links in debit/credit cells after appending
                    if (transaction.journal_entry_id) {
                        const debitLinkEl = debitCell.querySelector('a[data-journal-entry-id]');
                        if (debitLinkEl) {
                            debitLinkEl.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                if (window.showJournalEntryDetails) {
                                    window.showJournalEntryDetails(parseInt(transaction.journal_entry_id));
                                }
                                return false;
                            });
                        }
                        const creditLinkEl = creditCell.querySelector('a[data-journal-entry-id]');
                        if (creditLinkEl) {
                            creditLinkEl.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                if (window.showJournalEntryDetails) {
                                    window.showJournalEntryDetails(parseInt(transaction.journal_entry_id));
                                }
                                return false;
                            });
                        }
                    }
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
    
    // Store parameters
    currentEqParams = { equity_type: equityType, period: period, as_of_date: asOfDate };
    
    // Initialize date fields and search
    const eqFromDate = document.getElementById('eqFromDate');
    const eqToDate = document.getElementById('eqToDate');
    const eqSearchInput = document.getElementById('eqSearchInput');
    
    if (eqFromDate) eqFromDate.value = '';
    if (eqToDate) eqToDate.value = asOfDate;
    if (eqSearchInput) eqSearchInput.value = '';
    
    // Set title based on type and period
    const titleText = equityType === 'retained' 
        ? (period === 'current' ? 'Current Year Retained Earnings - Details' : 'Previous Years Retained Earnings - Details')
        : (period === 'current' ? 'Current Year Unallocated Earnings - Details' : 'Previous Years Unallocated Earnings - Details');
    title.textContent = titleText;
    
    modal.classList.remove('hidden');
    loadEquityDetails();
}

function filterEquityDetails() {
    loadEquityDetails();
}

function loadEquityDetails() {
    const tbody = document.getElementById('equityDetailsTableBody');
    const totalAmount = document.getElementById('equityTotalAmount');
    const totalAmountFooter = document.getElementById('equityTotalAmountFooter');
    const totalDebit = document.getElementById('equityTotalDebit');
    const totalCredit = document.getElementById('equityTotalCredit');
    
    const fromDate = document.getElementById('eqFromDate').value || null;
    const toDate = document.getElementById('eqToDate').value || currentEqParams.as_of_date;
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.equity-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            equity_type: currentEqParams.equity_type,
            period: currentEqParams.period,
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store original data for search
            originalEqData = data.transactions || [];
            renderEquityDetails(originalEqData);
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading data</td></tr>';
    });
}

function renderEquityDetails(transactions) {
    const tbody = document.getElementById('equityDetailsTableBody');
    const totalAmount = document.getElementById('equityTotalAmount');
    const totalAmountFooter = document.getElementById('equityTotalAmountFooter');
    const totalDebit = document.getElementById('equityTotalDebit');
    const totalCredit = document.getElementById('equityTotalCredit');
    
    tbody.innerHTML = '';
    
    if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        transactions.forEach(item => {
                    // Make debit and credit clickable links
                    let debitLink = `$${parseFloat(item.debit || 0).toFixed(2)}`;
                    let creditLink = `$${parseFloat(item.credit || 0).toFixed(2)}`;
                    
                    // Determine link based on transaction type and reference
                    if (item.journal_entry_id) {
                        // Journal Entry
                        if (item.debit > 0) {
                            debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                        }
                        if (item.credit > 0) {
                            creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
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
            
            const total = transactions.reduce((sum, item) => sum + parseFloat(item.amount || 0), 0);
            const totalDebitAmount = transactions.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
            const totalCreditAmount = transactions.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
            
            totalAmount.textContent = '$' + total.toFixed(2);
            totalAmountFooter.textContent = '$' + total.toFixed(2);
            totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
            totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
        }
    }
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
    const prepaymentAccounts = @json($balanceSheet['assets']['current_assets']['prepayment_accounts'] ?? []);
    if (prepaymentAccounts.length === 0) {
        alert('No prepayment accounts found');
        return;
    }
    
    // Show first prepayment account's transactions (or could show combined view)
    if (prepaymentAccounts.length > 0 && prepaymentAccounts[0].id) {
        showAccountTransactions(prepaymentAccounts[0].id, 'Prepayments', asOfDate, asOfDate);
    }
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
    const modal = document.getElementById('currentLiabilitiesModal');
    
    // Store parameters
    currentClParams = { as_of_date: asOfDate };
    
    // Initialize date fields and search
    const clFromDate = document.getElementById('clFromDate');
    const clToDate = document.getElementById('clToDate');
    const clSearchInput = document.getElementById('clSearchInput');
    
    if (clFromDate) clFromDate.value = '';
    if (clToDate) clToDate.value = asOfDate;
    if (clSearchInput) clSearchInput.value = '';
    
    modal.classList.remove('hidden');
    loadCurrentLiabilities();
}

function filterCurrentLiabilities() {
    loadCurrentLiabilities();
}

function loadCurrentLiabilities() {
    const tbody = document.getElementById('currentLiabilitiesTableBody');
    const currentBalance = document.getElementById('clCurrentBalance');
    const totalDebit = document.getElementById('clTotalDebit');
    const totalCredit = document.getElementById('clTotalCredit');
    const totalBalance = document.getElementById('clTotalBalance');
    
    const fromDate = document.getElementById('clFromDate').value || null;
    const toDate = document.getElementById('clToDate').value || currentClParams.as_of_date;
    
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading...</td></tr>';
    
    fetch('{{ route("accounting.current-liabilities-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            as_of_date: toDate,
            start_date: fromDate,
            end_date: toDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store original data for search
            originalClData = data.current_liabilities || [];
            renderCurrentLiabilities(originalClData);
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error: ' + (data.message || 'Failed to load data') + '</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-red-500">Error loading current liabilities</td></tr>';
    });
}

function renderCurrentLiabilities(liabilities) {
    const tbody = document.getElementById('currentLiabilitiesTableBody');
    const currentBalance = document.getElementById('clCurrentBalance');
    const totalDebit = document.getElementById('clTotalDebit');
    const totalCredit = document.getElementById('clTotalCredit');
    const totalBalance = document.getElementById('clTotalBalance');
    
    tbody.innerHTML = '';
    
    if (liabilities.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        // Sort by date ascending to calculate running balance
        const sortedData = [...liabilities].sort((a, b) => {
            return new Date(a.date) - new Date(b.date);
        });
        
        // Calculate running balance per account
        const accountBalances = {};
        sortedData.forEach(item => {
            const accountKey = item.account_name;
            if (!accountBalances[accountKey]) {
                accountBalances[accountKey] = 0;
            }
            accountBalances[accountKey] += (item.credit - item.debit);
            item.balance = accountBalances[accountKey];
        });
        
        // Sort back to descending for display
        sortedData.sort((a, b) => {
            const dateCompare = new Date(b.date) - new Date(a.date);
            if (dateCompare !== 0) return dateCompare;
            return a.account_name.localeCompare(b.account_name);
        });
        
        sortedData.forEach(item => {
            const runningBalance = item.balance || item.running_balance || 0;
            
            // Make debit and credit clickable links
            let debitLink = '-';
            let creditLink = '-';
            
            // Check for journal entry ID first
            if (item.journal_entry_id) {
                if (item.debit > 0) {
                    debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
                }
                if (item.credit > 0) {
                    creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
                }
            } else {
                // For non-journal entries, check reference type
                if (item.debit > 0) {
                    debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
                }
                if (item.credit > 0) {
                    creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
                }
                
                // Link based on reference type
                if (item.reference) {
                    if (item.reference.startsWith('TXN-')) {
                        const txnId = item.reference.replace('TXN-', '');
                        if (item.debit > 0) {
                            debitLink = `<a href="/accounting/transactions/${txnId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                        }
                        if (item.credit > 0) {
                            creditLink = `<a href="/accounting/transactions/${txnId}" class="text-purple-600 hover:text-purple-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                        }
                    }
                }
            }
            
            // Make description clickable if it's a journal entry
            let descriptionHtml = item.description || '-';
            if (item.journal_entry_id) {
                descriptionHtml = `<a href="/accounting/journal-entries/${item.journal_entry_id}" data-journal-entry-id="${item.journal_entry_id}" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">${item.description || '-'}</a>`;
            }
            
            // Make reference clickable
            let referenceHtml = item.reference || '-';
            if (item.journal_entry_id && item.reference) {
                referenceHtml = `<a href="/accounting/journal-entries/${item.journal_entry_id}" data-journal-entry-id="${item.journal_entry_id}" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">${item.reference}</a>`;
            } else if (item.reference && item.reference.startsWith('TXN-')) {
                const txnId = item.reference.replace('TXN-', '');
                referenceHtml = `<a href="/accounting/transactions/${txnId}" class="text-blue-600 hover:text-blue-800 hover:underline" target="_blank">${item.reference}</a>`;
            }
            
            const balanceColor = runningBalance >= 0 ? 'text-green-600' : 'text-red-600';
            
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50';
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                <td class="px-6 py-4 text-sm text-gray-900">
                    ${item.account_name || '-'}
                    ${item.account_number ? `<span class="text-xs text-gray-400">(${item.account_number})</span>` : ''}
                </td>
                <td class="px-6 py-4 text-sm text-gray-600">${descriptionHtml}</td>
                <td class="px-6 py-4 text-sm text-gray-600">${referenceHtml}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold ${balanceColor}">$${parseFloat(runningBalance || 0).toFixed(2)}</td>
            `;
            tbody.appendChild(row);
        });
            }
            
        const totalDebitAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
        const totalCreditAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
        const totalBalanceAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.balance || 0), 0);
        
        currentBalance.textContent = '$' + totalBalanceAmount.toFixed(2);
        totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
        totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
        totalBalance.textContent = '$' + totalBalanceAmount.toFixed(2);
    }
}

function closeCurrentLiabilitiesModal() {
    document.getElementById('currentLiabilitiesModal').classList.add('hidden');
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

// Function is now defined at the top of the script - no need to redefine here

function closeJournalEntryDetailsModal() {
    const modal = document.getElementById('journalEntryDetailsModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
}

// Make sure function is globally accessible
window.closeJournalEntryDetailsModal = closeJournalEntryDetailsModal;

// Alias for consistency
function showJournalEntryInModal(journalEntryId) {
    showJournalEntryDetails(journalEntryId);
}

// Search functions for all modals
function searchAccountTransactions() {
    const searchQuery = document.getElementById('atSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderAccountTransactions(originalAtData);
        return;
    }
    
    const filtered = originalAtData.filter(transaction => {
        const date = (transaction.date || '').toLowerCase();
        const type = (transaction.type || '').toLowerCase();
        const description = (transaction.description || '').toLowerCase();
        const reference = (transaction.reference || '').toLowerCase();
        const debit = (transaction.debit || 0).toString();
        const credit = (transaction.credit || 0).toString();
        
        return date.includes(searchQuery) ||
               type.includes(searchQuery) ||
               description.includes(searchQuery) ||
               reference.includes(searchQuery) ||
               debit.includes(searchQuery) ||
               credit.includes(searchQuery);
    });
    
    renderAccountTransactions(filtered);
}

function renderAccountTransactions(transactions) {
    const tbody = document.getElementById('accountTransactionsTableBody');
    const totalDebit = document.getElementById('atTotalDebit');
    const totalCredit = document.getElementById('atTotalCredit');
    
    tbody.innerHTML = '';
    let totalDebitAmount = 0;
    let totalCreditAmount = 0;
    
    if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        transactions.forEach(transaction => {
            totalDebitAmount += parseFloat(transaction.debit || 0);
            totalCreditAmount += parseFloat(transaction.credit || 0);
            
            // Make debit and credit clickable links - USE EXACT SAME LOGIC AS loadAccountTransactions
            let debitLink = transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-';
            let creditLink = transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-';
            
            // Determine the link URL based on transaction type and reference
            // Priority: journal_entry_id > reference pattern matching
            if (transaction.journal_entry_id) {
                // Journal Entry - make clickable to show in modal
                if (transaction.debit > 0) {
                    debitLink = createJournalEntryLink(transaction.debit, transaction.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
                }
                if (transaction.credit > 0) {
                    creditLink = createJournalEntryLink(transaction.credit, transaction.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a');
                }
            } else if (transaction.type === 'Journal Entry' && transaction.reference && transaction.reference.startsWith('JE/')) {
                // Try to extract journal entry ID from reference if journal_entry_id is not available
                // Note: This is a fallback - ideally journal_entry_id should always be provided
            }
            
            // For other transaction types, link based on reference
            if (!transaction.journal_entry_id && transaction.reference) {
                if (transaction.reference.startsWith('APT-')) {
                    const aptId = transaction.reference.replace('APT-', '');
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/appointments/${aptId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/appointments/${aptId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('SUR-')) {
                    const surId = transaction.reference.replace('SUR-', '');
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/surgeries/${surId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/surgeries/${surId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('INV-')) {
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/pharmacy/invoices" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/pharmacy/invoices" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('LAB-')) {
                    const labId = transaction.reference.replace('LAB-', '');
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/lab-requests/${labId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/lab-requests/${labId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('RAD-')) {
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
                    const admId = transaction.reference.replace('ADM-', '');
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/admissions/${admId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/admissions/${admId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('EMG-')) {
                    const emgId = transaction.reference.replace('EMG-', '');
                    if (transaction.debit > 0) {
                        debitLink = `<a href="/emergency/${emgId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(transaction.debit).toFixed(2)}</a>`;
                    }
                    if (transaction.credit > 0) {
                        creditLink = `<a href="/emergency/${emgId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(transaction.credit).toFixed(2)}</a>`;
                    }
                } else if (transaction.reference.startsWith('TXN-')) {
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
}

function searchInventory() {
    const searchQuery = document.getElementById('invSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderInventory(originalInvData);
        return;
    }
    
    const filtered = originalInvData.filter(item => {
        const name = (item.medicine_name || '').toLowerCase();
        const category = (item.category || '').toLowerCase();
        const quantity = (item.quantity || 0).toString();
        const unitPrice = (item.unit_price || 0).toString();
        const totalValue = (item.total_value || 0).toString();
        
        return name.includes(searchQuery) ||
               category.includes(searchQuery) ||
               quantity.includes(searchQuery) ||
               unitPrice.includes(searchQuery) ||
               totalValue.includes(searchQuery);
    });
    
    renderInventory(filtered);
}

function renderInventory(inventory) {
    const tbody = document.getElementById('inventoryTableBody');
    const totalValue = document.getElementById('inventoryTotalValue');
    const totalDebit = document.getElementById('inventoryTotalDebit');
    const totalCredit = document.getElementById('inventoryTotalCredit');
    
    tbody.innerHTML = '';
    
    if (inventory.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No inventory items found</td></tr>';
    } else {
        inventory.forEach(item => {
            // Render inventory items (same logic as loadInventory)
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50';
            row.innerHTML = `
                <td class="px-6 py-4 text-sm text-gray-900">${item.medicine_name || 'N/A'}</td>
                <td class="px-6 py-4 text-sm text-gray-600">${item.category || 'N/A'}</td>
                <td class="px-6 py-4 text-sm text-center text-gray-900">${item.quantity || 0}</td>
                <td class="px-6 py-4 text-sm text-right font-mono">$${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                <td class="px-6 py-4 text-sm text-right font-mono">$${parseFloat(item.total_value || 0).toFixed(2)}</td>
                <td class="px-6 py-4 text-sm text-right font-mono">$${parseFloat(item.debit || 0).toFixed(2)}</td>
                <td class="px-6 py-4 text-sm text-right font-mono">$${parseFloat(item.credit || 0).toFixed(2)}</td>
            `;
            tbody.appendChild(row);
        });
    }
    
    const total = inventory.reduce((sum, item) => sum + parseFloat(item.total_value || 0), 0);
    const totalDebitAmount = inventory.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
    const totalCreditAmount = inventory.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
    
    totalValue.textContent = '$' + total.toFixed(2);
    totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
    totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
}

function searchEquityDetails() {
    const searchQuery = document.getElementById('eqSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderEquityDetails(originalEqData);
        return;
    }
    
    const filtered = originalEqData.filter(item => {
        const date = (item.date || '').toLowerCase();
        const type = (item.type || '').toLowerCase();
        const description = (item.description || '').toLowerCase();
        const reference = (item.reference || '').toLowerCase();
        const amount = (item.amount || 0).toString();
        const debit = (item.debit || 0).toString();
        const credit = (item.credit || 0).toString();
        
        return date.includes(searchQuery) ||
               type.includes(searchQuery) ||
               description.includes(searchQuery) ||
               reference.includes(searchQuery) ||
               amount.includes(searchQuery) ||
               debit.includes(searchQuery) ||
               credit.includes(searchQuery);
    });
    
    renderEquityDetails(filtered);
}

function renderEquityDetails(transactions) {
    const tbody = document.getElementById('equityDetailsTableBody');
    const totalAmount = document.getElementById('equityTotalAmount');
    const totalAmountFooter = document.getElementById('equityTotalAmountFooter');
    const totalDebit = document.getElementById('equityTotalDebit');
    const totalCredit = document.getElementById('equityTotalCredit');
    
    tbody.innerHTML = '';
    
    if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        transactions.forEach(item => {
            // Make debit and credit clickable links - USE EXACT SAME LOGIC AS loadEquityDetails
            let debitLink = item.debit > 0 ? '$' + parseFloat(item.debit || 0).toFixed(2) : '-';
            let creditLink = item.credit > 0 ? '$' + parseFloat(item.credit || 0).toFixed(2) : '-';
            
            // Determine the link URL based on transaction type and reference
            // Priority: journal_entry_id > reference pattern matching
            if (item.journal_entry_id) {
                // Journal Entry - make clickable to show in modal
                if (item.debit > 0) {
                    debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626');
                }
                if (item.credit > 0) {
                    creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a');
                }
            } else if (item.reference) {
                // For other transaction types, link based on reference
                if (item.reference.startsWith('APT-')) {
                    const aptId = item.reference.replace('APT-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/appointments/${aptId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/appointments/${aptId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('SUR-')) {
                    const surId = item.reference.replace('SUR-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/surgeries/${surId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/surgeries/${surId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('INV-')) {
                    if (item.debit > 0) {
                        debitLink = `<a href="/pharmacy/invoices" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/pharmacy/invoices" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('LAB-')) {
                    const labId = item.reference.replace('LAB-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/lab-requests/${labId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/lab-requests/${labId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('RAD-')) {
                    const radMatch = item.reference.match(/RAD-\d+-\d+/);
                    if (radMatch) {
                        const radId = item.reference.replace('RAD-', '').replace(/\d+-/, '');
                        if (item.debit > 0) {
                            debitLink = `<a href="/radiology/requests/${radId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                        }
                        if (item.credit > 0) {
                            creditLink = `<a href="/radiology/requests/${radId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                        }
                    }
                } else if (item.reference.startsWith('ADM-')) {
                    const admId = item.reference.replace('ADM-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/admissions/${admId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/admissions/${admId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('EMG-')) {
                    const emgId = item.reference.replace('EMG-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/emergency/${emgId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/emergency/${emgId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
                    }
                } else if (item.reference.startsWith('TXN-')) {
                    const txnId = item.reference.replace('TXN-', '');
                    if (item.debit > 0) {
                        debitLink = `<a href="/accounting/transactions/${txnId}" class="text-red-600 hover:text-red-800 hover:underline" target="_blank">$${parseFloat(item.debit || 0).toFixed(2)}</a>`;
                    }
                    if (item.credit > 0) {
                        creditLink = `<a href="/accounting/transactions/${txnId}" class="text-green-600 hover:text-green-800 hover:underline" target="_blank">$${parseFloat(item.credit || 0).toFixed(2)}</a>`;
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
            
            // Re-attach event listeners after innerHTML
            const links = row.querySelectorAll('a[data-journal-entry-id]');
            links.forEach(link => {
                const jeId = link.getAttribute('data-journal-entry-id');
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Link clicked in renderEquityDetails, journal entry ID:', jeId);
                    if (window.showJournalEntryDetails) {
                        window.showJournalEntryDetails(parseInt(jeId));
                    }
                    return false;
                });
            });
        });
    }
    
    const total = transactions.reduce((sum, item) => sum + parseFloat(item.amount || 0), 0);
    const totalDebitAmount = transactions.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
    const totalCreditAmount = transactions.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
    
    totalAmount.textContent = '$' + total.toFixed(2);
    totalAmountFooter.textContent = '$' + total.toFixed(2);
    totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
    totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
}

function searchCurrentLiabilities() {
    const searchQuery = document.getElementById('clSearchInput').value.toLowerCase().trim();
    
    if (!searchQuery) {
        renderCurrentLiabilities(originalClData);
        return;
    }
    
    const filtered = originalClData.filter(item => {
        const date = (item.date || '').toLowerCase();
        const accountName = (item.account_name || '').toLowerCase();
        const description = (item.description || '').toLowerCase();
        const reference = (item.reference || '').toLowerCase();
        const debit = (item.debit || 0).toString();
        const credit = (item.credit || 0).toString();
        
        return date.includes(searchQuery) ||
               accountName.includes(searchQuery) ||
               description.includes(searchQuery) ||
               reference.includes(searchQuery) ||
               debit.includes(searchQuery) ||
               credit.includes(searchQuery);
    });
    
    renderCurrentLiabilities(filtered);
}

function renderCurrentLiabilities(liabilities) {
    const tbody = document.getElementById('currentLiabilitiesTableBody');
    const currentBalance = document.getElementById('clCurrentBalance');
    const totalDebit = document.getElementById('clTotalDebit');
    const totalCredit = document.getElementById('clTotalCredit');
    const totalBalance = document.getElementById('clTotalBalance');
    
    tbody.innerHTML = '';
    
    if (liabilities.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
    } else {
        liabilities.forEach(item => {
            // Render current liabilities (same logic as loadCurrentLiabilities)
            let debitLink = '-';
            let creditLink = '-';
            
            if (item.journal_entry_id && item.debit > 0) {
                debitLink = createJournalEntryLink(item.debit, item.journal_entry_id, 'text-blue-600 hover:text-blue-800', '#2563eb');
            } else if (item.debit > 0) {
                debitLink = '$' + parseFloat(item.debit || 0).toFixed(2);
            }
            
            if (item.journal_entry_id && item.credit > 0) {
                creditLink = createJournalEntryLink(item.credit, item.journal_entry_id, 'text-purple-600 hover:text-purple-800', '#9333ea');
            } else if (item.credit > 0) {
                creditLink = '$' + parseFloat(item.credit || 0).toFixed(2);
            }
            
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50';
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                <td class="px-6 py-4 text-sm text-gray-900">${item.account_name || '-'} ${item.account_number ? `<span class="text-xs text-gray-400">(${item.account_number})</span>` : ''}</td>
                <td class="px-6 py-4 text-sm text-gray-600">${item.description || '-'}</td>
                <td class="px-6 py-4 text-sm text-gray-600">${item.reference || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${debitLink}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${creditLink}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.balance || 0).toFixed(2)}</td>
            `;
            tbody.appendChild(row);
        });
    }
    
    const totalDebitAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.debit || 0), 0);
    const totalCreditAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.credit || 0), 0);
    const totalBalanceAmount = liabilities.reduce((sum, item) => sum + parseFloat(item.balance || 0), 0);
    
    currentBalance.textContent = '$' + totalBalanceAmount.toFixed(2);
    totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
    totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
    totalBalance.textContent = '$' + totalBalanceAmount.toFixed(2);
}

// Make all functions globally accessible at the END of the script
// This ensures all functions are defined before making them global
(function() {
    // Make functions globally accessible IMMEDIATELY
    if (typeof showAccountsReceivable === 'function') {
        window.showAccountsReceivable = showAccountsReceivable;
        console.log('✓ showAccountsReceivable attached to window');
    }
    if (typeof showAccountsPayable === 'function') {
        window.showAccountsPayable = showAccountsPayable;
        console.log('✓ showAccountsPayable attached to window');
    }
    if (typeof showAccountTransactions === 'function') {
        window.showAccountTransactions = showAccountTransactions;
        console.log('✓ showAccountTransactions attached to window');
    }
    if (typeof showEquityDetails === 'function') {
        window.showEquityDetails = showEquityDetails;
        console.log('✓ showEquityDetails attached to window');
    }
    if (typeof showCurrentLiabilitiesDetails === 'function') {
        window.showCurrentLiabilitiesDetails = showCurrentLiabilitiesDetails;
        console.log('✓ showCurrentLiabilitiesDetails attached to window');
    }
    if (typeof showAllCashAccounts === 'function') {
        window.showAllCashAccounts = showAllCashAccounts;
        console.log('✓ showAllCashAccounts attached to window');
    }
    if (typeof showPrepaymentsDetails === 'function') {
        window.showPrepaymentsDetails = showPrepaymentsDetails;
        console.log('✓ showPrepaymentsDetails attached to window');
    }
    if (typeof showInventoryDetails === 'function') {
        window.showInventoryDetails = showInventoryDetails;
        console.log('✓ showInventoryDetails attached to window');
    }
    
    console.log('=== ALL FUNCTIONS MADE GLOBAL ===');
    console.log('showAccountsReceivable:', typeof window.showAccountsReceivable);
    console.log('showAccountsPayable:', typeof window.showAccountsPayable);
    console.log('showAccountTransactions:', typeof window.showAccountTransactions);
    console.log('showEquityDetails:', typeof window.showEquityDetails);
    console.log('showCurrentLiabilitiesDetails:', typeof window.showCurrentLiabilitiesDetails);
    console.log('showAllCashAccounts:', typeof window.showAllCashAccounts);
    console.log('showPrepaymentsDetails:', typeof window.showPrepaymentsDetails);
    console.log('showInventoryDetails:', typeof window.showInventoryDetails);
    
    // NOW set up event delegation AFTER all functions are available
    console.log('Setting up event delegation for balance sheet items...');
    
    // COMPREHENSIVE EVENT DELEGATION FOR ALL BALANCE SHEET ITEMS
    // This handles clicks on all balance sheet items using data attributes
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
})();
</script>
@endsection

