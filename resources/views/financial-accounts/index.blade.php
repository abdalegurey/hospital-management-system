@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💼 Financial Accounts</h1>
                <p class="text-gray-600 mt-1">Manage all financial accounts and balances</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('financial-accounts.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Create Account
                </a>
                <a href="{{ route('account-transfers.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-arrows-alt mr-2"></i>Transfer Money
                </a>
                <a href="{{ route('financial-reset.index') }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-trash-alt mr-2"></i>Reset All (Testing)
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Balance</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($totalBalance ?? 0, 2) }}</div>
                <p class="text-xs text-gray-500 mt-2">Across all active accounts</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Active Accounts</div>
                <div class="text-3xl font-bold text-blue-600">{{ $activeAccounts ?? 0 }}</div>
                <p class="text-xs text-gray-500 mt-2">Currently active</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Accounts</div>
                <div class="text-3xl font-bold text-purple-600">{{ $accounts->count() }}</div>
                <p class="text-xs text-gray-500 mt-2">All accounts</p>
            </div>
        </div>

        <!-- Search Input -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                <i class="fas fa-search mr-2 text-blue-600"></i>Search Account Name
            </label>
            <input type="text" id="accountSearch" placeholder="Type account name to search..." 
                   class="w-full px-4 py-2 border-2 border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>

        <!-- Accounts Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transactions</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($accounts as $account)
                        <tr class="hover:bg-gray-50 account-row" data-account-name="{{ strtolower($account->account_name) }}">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $account->account_name }}</div>
                                @if($account->account_number)
                                <div class="text-sm text-gray-500">#{{ $account->account_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $account->account_type }}</td>
                            <td class="px-6 py-4">
                                <div class="text-lg font-bold {{ $account->current_balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    ${{ number_format($account->current_balance, 2) }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold 
                                    {{ $account->status === 'active' ? 'bg-green-100 text-green-800' : 
                                       ($account->status === 'inactive' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ ucfirst($account->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $account->transactions_count ?? 0 }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $account->creator->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <a href="{{ route('financial-accounts.show', $account) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('financial-accounts.edit', $account) }}" class="text-yellow-600 hover:text-yellow-800" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('financial-accounts.toggle-status', $account) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-{{ $account->status === 'active' ? 'yellow' : 'green' }}-600 hover:text-{{ $account->status === 'active' ? 'yellow' : 'green' }}-800" title="{{ $account->status === 'active' ? 'Disable' : 'Enable' }}">
                                            <i class="fas fa-{{ $account->status === 'active' ? 'pause' : 'play' }}"></i>
                                        </button>
                                    </form>
                                    @php
                                        $hasTransactions = ($account->transactions_count ?? 0) > 0 || 
                                                          ($account->transaction_lines_count ?? 0) > 0 || 
                                                          ($account->transfers_from_count ?? 0) > 0 || 
                                                          ($account->transfers_to_count ?? 0) > 0;
                                        $canDelete = !$hasTransactions && abs($account->current_balance) < 0.01;
                                    @endphp
                                    @if($canDelete)
                                    <form action="{{ route('financial-accounts.destroy', $account) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this account? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">No accounts found. <a href="{{ route('financial-accounts.create') }}" class="text-blue-600 hover:underline">Create one</a></td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Account Search Functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('accountSearch');
    if (searchInput) {
        const tbody = document.querySelector('tbody');
        const emptyRow = tbody ? tbody.querySelector('tr:not(.account-row)') : null;
        
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            const accountRows = document.querySelectorAll('.account-row');
            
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
            
            // Hide/show empty message
            if (emptyRow) {
                if (searchTerm === '') {
                    // Show original empty message only if there are no accounts at all
                    if (accountRows.length === 0) {
                        emptyRow.style.display = '';
                    } else {
                        emptyRow.style.display = 'none';
                    }
                } else {
                    // Hide original empty message when searching
                    emptyRow.style.display = 'none';
                    
                    // Show custom no results message if search has no matches
                    if (visibleCount === 0) {
                        if (!document.getElementById('noResultsMessage')) {
                            const noResults = document.createElement('tr');
                            noResults.id = 'noResultsMessage';
                            noResults.className = 'account-row';
                            noResults.innerHTML = '<td colspan="7" class="px-6 py-4 text-center text-gray-500">No accounts found matching "<strong>' + e.target.value + '</strong>"</td>';
                            if (tbody) {
                                tbody.appendChild(noResults);
                            }
                        }
                    } else {
                        const noResults = document.getElementById('noResultsMessage');
                        if (noResults) {
                            noResults.remove();
                        }
                    }
                }
            }
        });
    }
});
</script>
@endsection

