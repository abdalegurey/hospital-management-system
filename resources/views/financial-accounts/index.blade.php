@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Error Message -->
        @if(session('error'))
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">{{ session('error') }}</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Success Message -->
        @if(session('success'))
        <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700">{{ session('success') }}</p>
                </div>
            </div>
        </div>
        @endif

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

        <!-- Search and Filter Section -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('financial-accounts.index') }}" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[250px]">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search Accounts</label>
                    <div class="relative">
                        <input type="text" 
                               id="search" 
                               name="search" 
                               value="{{ request('search') }}"
                               placeholder="Search by name, number, type, or category..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <div class="min-w-[150px]">
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="min-w-[150px]">
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select name="category" id="category" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Categories</option>
                        <option value="Asset" {{ request('category') === 'Asset' ? 'selected' : '' }}>Asset</option>
                        <option value="Liability" {{ request('category') === 'Liability' ? 'selected' : '' }}>Liability</option>
                        <option value="Equity" {{ request('category') === 'Equity' ? 'selected' : '' }}>Equity</option>
                        <option value="Income" {{ request('category') === 'Income' ? 'selected' : '' }}>Income</option>
                        <option value="Expense" {{ request('category') === 'Expense' ? 'selected' : '' }}>Expense</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                    @if(request('search') || request('status') || request('category'))
                    <a href="{{ route('financial-accounts.index') }}" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                    @endif
                </div>
            </form>
            @if(request('search') || request('status') || request('category'))
            <div class="mt-3 text-sm text-gray-600">
                <i class="fas fa-info-circle mr-1"></i>
                Showing {{ $accounts->count() }} account(s)
                @if(request('search'))
                    matching "{{ request('search') }}"
                @endif
            </div>
            @endif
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
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $account->account_name }}</div>
                                @if($account->account_number)
                                <div class="text-sm text-gray-500">#{{ $account->account_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $account->account_type }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $displayBalance = $account->display_balance ?? $account->current_balance;
                                @endphp
                                <div class="text-lg font-bold {{ $displayBalance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    ${{ number_format($displayBalance, 2) }}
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
                                    @if(($account->transactions_count ?? 0) == 0)
                                        <button onclick="confirmDelete({{ $account->id }}, '{{ $account->account_name }}', {{ $account->transactions_count ?? 0 }})" 
                                                class="text-red-600 hover:text-red-800" 
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @else
                                        <button disabled 
                                                class="text-gray-400 cursor-not-allowed opacity-50" 
                                                title="Cannot delete: Account has {{ $account->transactions_count ?? 0 }} transaction(s). Only accounts with no transactions can be deleted.">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="px-6 py-4 border-b border-gray-200 bg-red-50">
                <h3 class="text-lg font-bold text-red-800">⚠️ Confirm Deletion</h3>
            </div>
            <div class="p-6">
                <p class="text-gray-700 mb-4">
                    Are you sure you want to delete the account <strong id="deleteAccountName" class="text-red-600"></strong>?
                </p>
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-sm text-blue-800">
                    <p><strong>Note:</strong> This account has no transactions and can be safely deleted.</p>
                    <p class="mt-2">This action will update the Balance Sheet and Income Statement.</p>
                </div>
                <p class="text-sm text-gray-500 mb-4">This action cannot be undone.</p>
                <form id="deleteForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <div class="flex gap-3 justify-end">
                        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i>Delete Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(accountId, accountName, transactionCount) {
    // Prevent deletion if account has transactions
    if (transactionCount > 0) {
        alert('Cannot delete account with transactions. Only accounts with no transactions can be deleted.');
        return;
    }
    
    document.getElementById('deleteAccountName').textContent = accountName;
    document.getElementById('deleteForm').action = '{{ url("financial-accounts") }}/' + accountId;
    
    // Hide warning since we only allow deletion of accounts with 0 transactions
    const warningDiv = document.getElementById('deleteWarning');
    warningDiv.classList.add('hidden');
    
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});
</script>
@endsection

