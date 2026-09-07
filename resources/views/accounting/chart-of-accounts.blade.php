@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Chart of Accounts</h1>
                <p class="text-gray-600 mt-1">Complete listing of all accounts organized by type</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Date Filter and Search -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <form method="GET" action="{{ route('accounting.chart-of-accounts') }}" class="flex items-end gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                        <input type="date" name="as_of_date" value="{{ $asOfDate }}" 
                               class="px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                    </div>
                </form>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-search mr-2 text-blue-600"></i>Search Account Name
                    </label>
                    <input type="text" id="accountSearch" placeholder="Type account name to search..." 
                           class="w-full px-4 py-2 border-2 border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>

        <!-- Chart of Accounts by Type -->
        @foreach($accounts as $accountType => $typeAccounts)
        <div class="bg-white rounded-lg shadow mb-6 account-type-section">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800">
                        {{ $accountType }}
                    </h2>
                    <div class="text-right">
                        <p class="text-sm text-gray-600">Total Balance</p>
                        <p class="text-lg font-bold {{ $accountTypeTotals[$accountType] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            ${{ number_format(abs($accountTypeTotals[$accountType]), 2) }}
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account Code</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($typeAccounts as $account)
                        <tr class="hover:bg-gray-50 account-row" data-account-name="{{ strtolower($account->account_name) }}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-mono text-gray-600">{{ $account->account_code ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <i class="fas fa-wallet text-blue-500 mr-2"></i>
                                    <span class="text-sm font-semibold text-gray-900">{{ $account->account_name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-600">{{ $account->description ?? '—' }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($accountType === 'Income' && isset($incomeBreakdowns[$account->id]))
                                    @php
                                        $breakdown = $incomeBreakdowns[$account->id];
                                        // Total = Paid + Unpaid + Partial (accrual basis)
                                        $totalBalance = ($breakdown['total_paid'] ?? 0) + ($breakdown['total_unpaid'] ?? 0) + ($breakdown['total_partial'] ?? 0);
                                    @endphp
                                    <span class="text-sm font-bold {{ $totalBalance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        ${{ number_format(abs($totalBalance), 2) }}
                                    </span>
                                @else
                                    <span class="text-sm font-bold {{ $account->current_balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        ${{ number_format(abs($account->current_balance), 2) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($account->status === 'active')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        Active
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $asOfDate, 'return_to' => 'chart-of-accounts']) }}"
                                   class="text-blue-600 hover:text-blue-800 inline-block"
                                   title="View Transactions">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach

        <!-- Summary Card -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4">Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Total Accounts</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $accounts->flatten()->count() }}</p>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Active Accounts</p>
                    <p class="text-2xl font-bold text-green-600">{{ $accounts->flatten()->where('status', 'active')->count() }}</p>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Account Types</p>
                    <p class="text-2xl font-bold text-purple-600">{{ $accounts->count() }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Account Details Modal -->
<div id="accountModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
                <h3 class="text-lg font-bold text-gray-800" id="modalAccountName">Account Details</h3>
                <button onclick="closeAccountModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto max-h-[calc(90vh-120px)]">
                <div id="accountDetailsContent">
                    <div class="text-center py-8">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i>
                        <p class="mt-4 text-gray-600">Loading account details...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function formatLedgerAmount(value) {
    const n = parseFloat(value || 0);
    if (!Number.isFinite(n)) {
        return '0.000';
    }
    return n.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
}

function showAccountDetails(accountId, accountName, isIncome = false) {
    document.getElementById('modalAccountName').textContent = accountName + ' - Transactions';
    document.getElementById('accountModal').classList.remove('hidden');
    
    // Load account details via AJAX
    fetch('{{ route("accounting.account-transactions.api") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            account_id: accountId,
            as_of_date: '{{ $asOfDate }}'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            let html = '<div class="mb-4">';
            const balance = data.current_balance || data.balance || 0;
            html += '<p class="text-sm text-gray-600">Current Balance: <span class="font-bold text-lg ' + (balance >= 0 ? 'text-green-600' : 'text-red-600') + '">$' + formatLedgerAmount(Math.abs(balance)) + '</span></p>';
            
            // Show paid/unpaid/partial breakdown for income accounts
            if (isIncome && data.breakdown) {
                const breakdown = data.breakdown;
                html += '<div class="mt-4 grid grid-cols-4 gap-4">';
                html += '<div class="bg-blue-50 p-3 rounded-lg">';
                html += '<p class="text-xs text-gray-600">Total Revenue</p>';
                html += '<p class="text-lg font-bold text-blue-600">$' + parseFloat(breakdown.total_revenue || 0).toFixed(2) + '</p>';
                html += '</div>';
                html += '<div class="bg-green-50 p-3 rounded-lg">';
                html += '<p class="text-xs text-gray-600">Paid</p>';
                html += '<p class="text-lg font-bold text-green-600">$' + parseFloat(breakdown.total_paid || 0).toFixed(2) + '</p>';
                html += '</div>';
                html += '<div class="bg-red-50 p-3 rounded-lg">';
                html += '<p class="text-xs text-gray-600">Unpaid</p>';
                html += '<p class="text-lg font-bold text-red-600">$' + parseFloat(breakdown.total_unpaid || 0).toFixed(2) + '</p>';
                html += '</div>';
                html += '<div class="bg-orange-50 p-3 rounded-lg">';
                html += '<p class="text-xs text-gray-600">Partial</p>';
                html += '<p class="text-lg font-bold text-orange-600">$' + parseFloat(breakdown.total_partial || 0).toFixed(2) + '</p>';
                html += '</div>';
                html += '</div>';
            }
            
            html += '</div>';
            
            if (data.transactions && data.transactions.length > 0) {
                // Check if any transaction has patient_name or supplier_name to determine if we need Name/Phone columns
                const hasPatientInfo = data.transactions.some(t => t.patient_name || t.supplier_name);
                
                html += '<div class="overflow-x-auto">';
                html += '<table class="min-w-full divide-y divide-gray-200">';
                html += '<thead class="bg-gray-50"><tr>';
                html += '<th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>';
                html += '<th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>';
                if (hasPatientInfo) {
                    html += '<th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Name</th>';
                    html += '<th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Phone</th>';
                }
                html += '<th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>';
                html += '<th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>';
                html += '<th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>';
                html += '</tr></thead><tbody class="bg-white divide-y divide-gray-200">';
                
                data.transactions.forEach(transaction => {
                    const debit = parseFloat(transaction.debit || 0);
                    const credit = parseFloat(transaction.credit || 0);
                    const balance = parseFloat(transaction.balance || 0);
                    const date = transaction.date || 'N/A';
                    const description = transaction.description || 'N/A';
                    const name = transaction.patient_name || transaction.supplier_name || '';
                    const phone = transaction.patient_phone || transaction.supplier_phone || '';
                    
                    html += '<tr class="hover:bg-gray-50">';
                    html += '<td class="px-4 py-3 text-sm text-gray-600">' + date + '</td>';
                    html += '<td class="px-4 py-3 text-sm text-gray-900">' + description + '</td>';
                    if (hasPatientInfo) {
                        html += '<td class="px-4 py-3 text-sm text-gray-700">' + (name || '—') + '</td>';
                        html += '<td class="px-4 py-3 text-sm text-gray-600">' + (phone || '—') + '</td>';
                    }
                    html += '<td class="px-4 py-3 text-sm text-right ' + (debit > 0 ? 'text-blue-600 font-semibold' : 'text-gray-400') + '">' + (debit > 0 ? '$' + formatLedgerAmount(debit) : '$0.000') + '</td>';
                    html += '<td class="px-4 py-3 text-sm text-right ' + (credit > 0 ? 'text-red-600 font-semibold' : 'text-gray-400') + '">' + (credit > 0 ? '$' + formatLedgerAmount(credit) : '$0.000') + '</td>';
                    html += '<td class="px-4 py-3 text-sm text-right font-semibold ' + (balance >= 0 ? 'text-green-600' : 'text-red-600') + '">$' + formatLedgerAmount(Math.abs(balance)) + '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                html += '</div>';
            } else {
                html += '<p class="text-center text-gray-500 py-8">No transactions found for this account.</p>';
            }
            
            document.getElementById('accountDetailsContent').innerHTML = html;
        } else {
            const errorMsg = data.message || 'Error loading account details.';
            document.getElementById('accountDetailsContent').innerHTML = '<p class="text-center text-red-500 py-8">' + errorMsg + '</p>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('accountDetailsContent').innerHTML = '<p class="text-center text-red-500 py-8">Error loading account details: ' + error.message + '</p>';
    });
}

function closeAccountModal() {
    document.getElementById('accountModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('accountModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAccountModal();
    }
});

// Account Search Functionality
document.getElementById('accountSearch').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase().trim();
    const accountRows = document.querySelectorAll('.account-row');
    // Only target account type sections, NOT the filter card
    const accountSections = document.querySelectorAll('.account-type-section');
    
    let visibleCount = 0;
    
    accountRows.forEach(row => {
        const accountName = row.getAttribute('data-account-name');
        if (accountName && accountName.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Hide/show entire account type sections if no accounts are visible
    // This will NOT affect the filter/search card
    accountSections.forEach(section => {
        const rowsInSection = section.querySelectorAll('.account-row');
        const visibleRowsInSection = Array.from(rowsInSection).filter(row => row.style.display !== 'none');
        
        if (visibleRowsInSection.length === 0 && searchTerm !== '') {
            section.style.display = 'none';
        } else {
            section.style.display = '';
        }
    });
    
    // Show message if no results (insert after the filter card, before account sections)
    if (searchTerm !== '' && visibleCount === 0) {
        if (!document.getElementById('noResultsMessage')) {
            const noResults = document.createElement('div');
            noResults.id = 'noResultsMessage';
            noResults.className = 'bg-white rounded-lg shadow p-8 text-center mb-6';
            noResults.innerHTML = '<p class="text-gray-600 text-lg">No accounts found matching "<strong>' + e.target.value + '</strong>"</p>';
            // Insert after the filter card (first .bg-white.rounded-lg.shadow.mb-6 that is NOT .account-type-section)
            const filterCard = document.querySelector('.bg-white.rounded-lg.shadow.mb-6:not(.account-type-section)');
            if (filterCard && filterCard.nextSibling) {
                filterCard.parentNode.insertBefore(noResults, filterCard.nextSibling);
            } else {
                const firstAccountSection = document.querySelector('.account-type-section');
                if (firstAccountSection) {
                    firstAccountSection.parentNode.insertBefore(noResults, firstAccountSection);
                }
            }
        }
    } else {
        const noResults = document.getElementById('noResultsMessage');
        if (noResults) {
            noResults.remove();
        }
    }
});
</script>
@endsection


