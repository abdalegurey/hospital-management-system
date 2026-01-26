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
                                    <span>Bank and Cash Accounts</span>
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
                                    <span>101404 Outstanding Payments</span>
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
                                    <span>Prepayments</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['prepayments'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Total Current Assets (main) -->
                            <div class="flex justify-between font-bold text-gray-800 border-t-2 pt-2 mt-2">
                                <span>Total Current Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Fixed Assets -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700 mb-2">
                                <span>Plus Fixed Assets</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'], 2) }}</span>
                            </div>
                        </div>
                        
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
                            
                            <!-- Indented items under Current Liabilities -->
                            <div class="ml-6 space-y-1 mb-2">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>Current Liabilities</span>
                                    <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['other'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            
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
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.patient_name || item.customer_name || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.phone || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.total_amount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(item.paid || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.debit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(item.credit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(item.balance || 0).toFixed(2)}</td>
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
    const apTotalAmount = document.getElementById('apTotalAmount');
    const apTotalPaid = document.getElementById('apTotalPaid');
    const apTotalBalance = document.getElementById('apTotalBalance');
    const apTotalDebit = document.getElementById('apTotalDebit');
    const apTotalCredit = document.getElementById('apTotalCredit');
    
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4">Loading...</td></tr>';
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
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-gray-500">No outstanding payables found</td></tr>';
            } else {
                data.payables.forEach(item => {
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 text-sm text-gray-900">${item.supplier_name || item.vendor_name || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.total_amount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(item.paid || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(item.balance || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.debit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(item.credit || 0).toFixed(2)}</td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            // Use backend-calculated totals to ensure consistency
            const totalAmount = parseFloat(data.total_amount || 0);
            const totalPaid = parseFloat(data.total_paid || 0);
            const totalBalance = parseFloat(data.total_balance || 0);
            const totalDebit = parseFloat(data.total_debit || 0);
            const totalCredit = parseFloat(data.total_credit || 0);
            
            apTotalAmount.textContent = '$' + totalAmount.toFixed(2);
            apTotalPaid.textContent = '$' + totalPaid.toFixed(2);
            apTotalBalance.textContent = '$' + totalBalance.toFixed(2);
            apTotalDebit.textContent = '$' + totalDebit.toFixed(2);
            apTotalCredit.textContent = '$' + totalCredit.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-red-500">Error loading data</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-red-500">Error loading data</td></tr>';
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
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 text-sm text-gray-900">${item.name}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.category}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">${item.quantity}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.purchase_price || 0).toFixed(4)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-600">$${parseFloat(item.total_value || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.debit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(item.credit || 0).toFixed(2)}</td>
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
                    
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.date}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">${transaction.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${transaction.description}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${transaction.reference}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.debit > 0 ? 'text-red-600' : ''}">${transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.credit > 0 ? 'text-green-600' : ''}">${transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-'}</td>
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
                    const row = document.createElement('tr');
                    row.className = 'hover:bg-gray-50';
                    row.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.date}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${item.type}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.description || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.reference || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(item.amount || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-blue-600">$${parseFloat(item.debit || 0).toFixed(2)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(item.credit || 0).toFixed(2)}</td>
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
</script>
@endsection
