@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Navigation Tabs -->
        @include('accounting.income-statement-tabs')
        
        <!-- Unposted Journal Entries Alert -->
        @if($incomeStatement['has_unposted_entries'] ?? false)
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
                <h1 class="text-3xl font-bold">📊 Profit and Loss (US)</h1>
                <p class="text-gray-600 mt-1">
                    Period: {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('F d, Y') }} 
                    to {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('F d, Y') }}
                </p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.income-statement') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $incomeStatement['start_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $incomeStatement['end_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Income Statement -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-gray-800">Profit and Loss (US)</h2>
                    <div class="text-sm text-gray-600">
                        {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('Y') }} | Balance
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <!-- INCOME SECTION (Collapsible) -->
                <div class="mb-4">
                    <button onclick="toggleSection('income')" class="w-full flex items-center justify-between text-left py-2 hover:bg-gray-50 rounded px-2">
                        <span class="font-semibold text-gray-800">
                            <span id="income-arrow">►</span> Income
                        </span>
                        <span class="text-gray-600"></span>
                    </button>
                    
                    <div id="income-section" class="hidden ml-6 mt-2 space-y-2">
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer" 
                             onclick="showAccountDetails('Revenue', 'Surgeries', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Surgeries</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['surgeries'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Lab Services', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Lab Services</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['lab'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Radiology Services', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Radiology Services</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['radiology'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Appointments', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Appointments</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['appointments'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Admissions', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Admissions</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['admissions'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Pharmacy Sales', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Pharmacy Sales</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['pharmacy'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Revenue', 'Emergency Services', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Emergency Services</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['breakdown']['emergency'] ?? 0, 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- Income Total -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Income</span>
                        <span class="font-mono">${{ number_format($incomeStatement['revenue']['total'], 2) }}</span>
                    </div>
                    
                    <!-- Cost of Sales -->
                    <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer mt-2"
                         onclick="showAccountDetails('Cost of Sales', 'Cost of Goods Sold', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                        <span>Cost of Sales</span>
                        <span class="font-mono">${{ number_format($incomeStatement['cost_of_sales'], 2) }}</span>
                    </div>
                    
                    <!-- Gross Profit -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Gross Profit</span>
                        <span class="font-mono">${{ number_format($incomeStatement['gross_profit'], 2) }}</span>
                    </div>
                </div>
                
                <!-- EXPENSE SECTION (Collapsible) -->
                <div class="mb-4">
                    <button onclick="toggleSection('expense')" class="w-full flex items-center justify-between text-left py-2 hover:bg-gray-50 rounded px-2">
                        <span class="font-semibold text-gray-800">
                            <span id="expense-arrow">▼</span> Expense
                        </span>
                        <span class="text-gray-600"></span>
                    </button>
                    
                    <div id="expense-section" class="ml-6 mt-2 space-y-2">
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Expense', 'General Expenses', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>General Expenses</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['expenses'], 2) }}</span>
                        </div>
                        @if($incomeStatement['operating_expenses']['breakdown']['salaries'] > 0)
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Expense', 'Salaries', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Salaries & Wages</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['salaries'], 2) }}</span>
                        </div>
                        @endif
                        @if($incomeStatement['operating_expenses']['breakdown']['supplier_payments'] > 0)
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Expense', 'Supplier Payments', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Supplier Payments</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['supplier_payments'], 2) }}</span>
                        </div>
                        @endif
                        @if($incomeStatement['operating_expenses']['depreciation'] > 0)
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Expense', 'Depreciation', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Depreciation</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['depreciation'], 2) }}</span>
                        </div>
                        @endif
                        @if($incomeStatement['operating_expenses']['breakdown']['other'] > 0)
                        <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                             onclick="showAccountDetails('Expense', 'Other Expenses', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                            <span>Other Expenses</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['other'], 2) }}</span>
                        </div>
                        @endif
                        
                        <!-- Chart of Accounts Expense Accounts -->
                        @if(isset($incomeStatement['operating_expenses']['expense_accounts']) && $incomeStatement['operating_expenses']['expense_accounts']->count() > 0)
                        <div class="mt-4 pt-4 border-t border-gray-300">
                            <div class="text-xs font-semibold text-gray-500 uppercase mb-2">Chart of Accounts - Expenses</div>
                            @foreach($incomeStatement['operating_expenses']['expense_accounts'] as $expenseAccount)
                            <div class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded cursor-pointer"
                                 onclick="showAccountTransactions({{ $expenseAccount['id'] }}, '{{ $expenseAccount['account_name'] }}', '{{ $incomeStatement['start_date'] }}', '{{ $incomeStatement['end_date'] }}')">
                                <span>
                                    {{ $expenseAccount['account_name'] }}
                                    @if($expenseAccount['account_code'])
                                    <span class="text-xs text-gray-400">({{ $expenseAccount['account_code'] }})</span>
                                    @endif
                                </span>
                                <span class="font-mono text-red-600">-${{ number_format(abs($expenseAccount['balance']), 2) }}</span>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    
                    <!-- Total Expense -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Total Expense</span>
                        <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['total'], 2) }}</span>
                    </div>
                </div>
                
                <!-- NET OPERATING INCOME -->
                <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mb-4 {{ $incomeStatement['net_income'] < 0 ? 'text-red-600' : '' }}">
                    <span>Net Operating Income</span>
                    <span class="font-mono">${{ number_format($incomeStatement['net_income'], 2) }}</span>
                </div>
                
                <!-- OTHER INCOME/EXPENSE -->
                <div class="mb-4">
                    <div class="flex justify-between text-gray-700 px-2 py-1">
                        <span>Other Income</span>
                        <span class="font-mono">$0.00</span>
                    </div>
                    <div class="flex justify-between text-gray-700 px-2 py-1">
                        <span>Other Expense</span>
                        <span class="font-mono">$0.00</span>
                    </div>
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Net Other Income</span>
                        <span class="font-mono">$0.00</span>
                    </div>
                </div>
                
                <!-- NET INCOME -->
                <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded {{ $incomeStatement['net_income'] < 0 ? 'text-red-600' : '' }}">
                    <span>Net Income</span>
                    <span class="font-mono">${{ number_format($incomeStatement['net_income'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Account Details -->
<div id="accountDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Account Details</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50" id="tableHeader">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="transactionsTableBody" class="bg-white divide-y divide-gray-200">
                    <!-- Transactions will be loaded here -->
                </tbody>
                <tfoot class="bg-gray-50" id="tableFooter">
                    <tr>
                        <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function toggleSection(section) {
    const sectionDiv = document.getElementById(section + '-section');
    const arrow = document.getElementById(section + '-arrow');
    
    if (sectionDiv.classList.contains('hidden')) {
        sectionDiv.classList.remove('hidden');
        arrow.textContent = '▼';
    } else {
        sectionDiv.classList.add('hidden');
        arrow.textContent = '►';
    }
}

function showAccountTransactions(accountId, accountName, startDate, endDate) {
    const modal = document.getElementById('accountDetailsModal');
    const modalTitle = document.getElementById('modalTitle');
    const tbody = document.getElementById('transactionsTableBody');
    const totalDebit = document.getElementById('totalDebit');
    const totalCredit = document.getElementById('totalCredit');
    
    modalTitle.textContent = accountName + ' - Transaction Details';
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    // Fetch account transactions via AJAX
    fetch(`/accounting/financial-accounts/${accountId}/transactions?start_date=${startDate}&end_date=${endDate}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.transactions) {
            tbody.innerHTML = '';
            let totalDebitAmount = 0;
            let totalCreditAmount = 0;
            
            data.transactions.forEach(transaction => {
                const row = document.createElement('tr');
                row.className = 'hover:bg-gray-50';
                row.innerHTML = `
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.transaction_date || ''}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.description || ''}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${transaction.transaction_number || ''}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${transaction.debit ? '$' + parseFloat(transaction.debit).toFixed(2) : '$0.00'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${transaction.credit ? '$' + parseFloat(transaction.credit).toFixed(2) : '$0.00'}</td>
                `;
                tbody.appendChild(row);
                totalDebitAmount += parseFloat(transaction.debit || 0);
                totalCreditAmount += parseFloat(transaction.credit || 0);
            });
            
            totalDebit.textContent = '$' + totalDebitAmount.toFixed(2);
            totalCredit.textContent = '$' + totalCreditAmount.toFixed(2);
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">Error loading transactions</td></tr>';
    });
}

function showAccountDetails(accountType, accountName, startDate, endDate) {
    const modal = document.getElementById('accountDetailsModal');
    const modalTitle = document.getElementById('modalTitle');
    const tbody = document.getElementById('transactionsTableBody');
    const totalDebit = document.getElementById('totalDebit');
    const totalCredit = document.getElementById('totalCredit');
    
    modalTitle.textContent = accountName + ' - Details';
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Loading...</td></tr>';
    modal.classList.remove('hidden');
    
    // Fetch account details via AJAX
    fetch('{{ route("accounting.account-details") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            account_type: accountType,
            account_name: accountName,
            start_date: startDate,
            end_date: endDate
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error! status: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Account details response:', data); // Debug log
        
        if (data.success) {
            tbody.innerHTML = '';
            let totalDebitAmount = 0;
            let totalCreditAmount = 0;
            
            // Check if this is a Revenue breakdown (new format)
            if (data.breakdown && data.breakdown.total_revenue !== undefined) {
                // Display Paid/Unpaid breakdown for Revenue accounts
                const breakdown = data.breakdown;
                
                // Update table header for Revenue breakdown
                const tableHeader = document.getElementById('tableHeader');
                if (tableHeader) {
                    tableHeader.innerHTML = `
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Code</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                        </tr>
                    `;
                }
                
                // Summary row
                const summaryRow = document.createElement('tr');
                summaryRow.className = 'bg-blue-50 font-semibold border-b-2 border-blue-300';
                summaryRow.innerHTML = `
                    <td colspan="3" class="px-6 py-3 text-sm text-blue-800 font-bold">${accountName} Revenue Breakdown:</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-blue-800 font-bold">$${parseFloat(breakdown.total_revenue || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-green-600 font-bold">$${parseFloat(breakdown.total_paid || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-red-600 font-bold">$${parseFloat(breakdown.total_unpaid || 0).toFixed(2)}</td>
                `;
                tbody.appendChild(summaryRow);
                
                // Details rows
                if (breakdown.details && breakdown.details.length > 0) {
                    breakdown.details.forEach(detail => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50 border-b border-gray-200';
                        row.innerHTML = `
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-gray-900">${detail.date || 'N/A'}</td>
                            <td class="px-6 py-3 text-sm text-gray-900">${detail.patient_name || 'N/A'}</td>
                            <td class="px-6 py-3 text-sm text-gray-500">${detail.service_code || 'N/A'}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(detail.total || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(detail.paid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(detail.balance || 0).toFixed(2)}</td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    const noDataRow = document.createElement('tr');
                    noDataRow.innerHTML = '<td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No records found</td>';
                    tbody.appendChild(noDataRow);
                }
                
                // Reset header for next time (non-Revenue accounts)
                setTimeout(() => {
                    const tableHeader = document.getElementById('tableHeader');
                    if (tableHeader) {
                        tableHeader.innerHTML = `
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            </tr>
                        `;
                    }
                }, 100);
                
                // Update totals - for Revenue breakdown, show different footer with 6 columns
                const footer = document.getElementById('tableFooter');
                if (footer) {
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Totals:</td>
                            <td class="px-6 py-3 text-right font-bold font-mono">$${parseFloat(breakdown.total_revenue || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-green-600">$${parseFloat(breakdown.total_paid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-red-600">$${parseFloat(breakdown.total_unpaid || 0).toFixed(2)}</td>
                        </tr>
                    `;
                }
                // Note: Don't fall back to totalDebit/totalCredit as they no longer exist after innerHTML replacement
            } else if (data.transactions && data.transactions.length > 0) {
                // Standard transaction format - ensure header is correct (5 columns)
                const tableHeader = document.getElementById('tableHeader');
                if (tableHeader) {
                    tableHeader.innerHTML = `
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        </tr>
                    `;
                }
                
                // Show transactions
                data.transactions.forEach(transaction => {
                    if (transaction) {
                        totalDebitAmount += parseFloat(transaction.debit || 0);
                        totalCreditAmount += parseFloat(transaction.credit || 0);
                        
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50';
                        row.innerHTML = `
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.date || 'N/A'}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">${transaction.description || 'N/A'}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">${transaction.reference || 'N/A'}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.debit > 0 ? 'text-red-600' : ''}">${transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-'}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.credit > 0 ? 'text-green-600' : ''}">${transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-'}</td>
                        `;
                        tbody.appendChild(row);
                    }
                });
                
                // Ensure footer has correct 5-column structure for transactions
                const footer = document.getElementById('tableFooter');
                if (footer && !document.getElementById('totalDebit')) {
                    // Footer was replaced by previous revenue breakdown, restore it
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                            <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        </tr>
                    `;
                }
                
                // Get fresh references to footer elements
                const footerDebit = document.getElementById('totalDebit');
                const footerCredit = document.getElementById('totalCredit');
                
                if (footerDebit) footerDebit.textContent = '$' + totalDebitAmount.toFixed(2);
                if (footerCredit) footerCredit.textContent = '$' + totalCreditAmount.toFixed(2);
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
                
                // Ensure footer has correct structure even for empty results
                const footer = document.getElementById('tableFooter');
                if (footer && !document.getElementById('totalDebit')) {
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                            <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        </tr>
                    `;
                }
            }
        } else {
            const errorMsg = data.message || 'Error loading transactions';
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">' + errorMsg + '</td></tr>';
            console.error('Error response:', data);
        }
    })
    .catch(error => {
        console.error('Error loading account details:', error);
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">Error loading transactions: ' + error.message + '</td></tr>';
    });
}

function closeModal() {
    document.getElementById('accountDetailsModal').classList.add('hidden');
}
</script>
@endsection
