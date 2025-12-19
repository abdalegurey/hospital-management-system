@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📋 Expenses Management</h1>
                <p class="text-gray-600 mt-1">Track and manage hospital expenses</p>
            </div>
            <a href="{{ route('finance.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Create Expense Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Create New Expense</h2>
            <form method="POST" action="{{ route('finance.expenses.create') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <!-- Financial Account Selection - MANDATORY -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Account <span class="text-red-500">*</span>
                        </label>
                        <select name="financial_account_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 @error('financial_account_id') border-red-500 @enderror">
                            <option value="">-- Select Account --</option>
                            @foreach(\App\Models\FinancialAccount::where('status', 'active')->get() as $account)
                                <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->account_name }} (Balance: ${{ number_format($account->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('financial_account_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Expense Type <span class="text-red-500">*</span></label>
                        <select name="expense_type_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md @error('expense_type_id') border-red-500 @enderror">
                            <option value="">-- Select Expense Type --</option>
                            @foreach(\App\Models\ExpenseType::active()->orderBy('expense_name')->get() as $type)
                                <option value="{{ $type->id }}" {{ old('expense_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->expense_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('expense_type_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01" required class="w-full px-4 py-2 border border-gray-300 rounded-md @error('amount') border-red-500 @enderror" placeholder="0.00">
                        @error('amount')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date <span class="text-red-500">*</span></label>
                        <input type="date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                        <input type="text" name="description" value="{{ old('description') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Expense description">
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-plus mr-2"></i>Create Expense
                    </button>
                </div>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('finance.expenses') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
                        <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Approved</option>
                        <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Expense Type</label>
                    <select name="expense_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Types</option>
                        <option value="equipment" @selected(($filters['expense_type'] ?? '') === 'equipment')>Equipment</option>
                        <option value="maintenance" @selected(($filters['expense_type'] ?? '') === 'maintenance')>Maintenance</option>
                        <option value="medicine_purchase" @selected(($filters['expense_type'] ?? '') === 'medicine_purchase')>Medicine Purchase</option>
                        <option value="utility" @selected(($filters['expense_type'] ?? '') === 'utility')>Utility</option>
                        <option value="staff_supplies" @selected(($filters['expense_type'] ?? '') === 'staff_supplies')>Staff Supplies</option>
                        <option value="others" @selected(($filters['expense_type'] ?? '') === 'others')>Others</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Expenses Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($expenses as $expense)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $expense->description }}</td>
                            <td class="px-6 py-4">
                                @if($expense->financialAccount)
                                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                        {{ $expense->financialAccount->account_name }}
                                    </span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $expense->expense_type_label }}</td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">-${{ number_format($expense->amount, 2) }}</td>
                            <td class="px-6 py-4">{{ $expense->expense_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusMap = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800'
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusMap[$expense->status] ?? 'bg-gray-100' }}">
                                    {{ ucfirst($expense->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">{{ $expense->createdBy->name }}</td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- View Action (All Statuses) -->
                                    <a href="{{ route('finance.expenses.view', $expense) }}" 
                                       class="text-blue-600 hover:text-blue-800" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- PDF Print (All Statuses) -->
                                    <a href="{{ route('finance.expenses.pdf', $expense) }}" 
                                       target="_blank"
                                       class="text-purple-600 hover:text-purple-800" 
                                       title="Print PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>

                                    @if($expense->status === 'pending')
                                        <!-- Edit Action (Pending Only) -->
                                        <a href="{{ route('finance.expenses.edit', $expense) }}" 
                                           class="text-yellow-600 hover:text-yellow-800" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <!-- Approve Action (Pending Only) -->
                                        <form method="POST" action="{{ route('finance.expenses.approve', $expense) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-800" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>

                                        <!-- Reject Action (Pending Only) -->
                                        <form method="POST" action="{{ route('finance.expenses.reject', $expense) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-orange-600 hover:text-orange-800" title="Reject">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>

                                        <!-- Delete Action (Pending Only) -->
                                        <form method="POST" action="{{ route('finance.expenses.delete', $expense) }}" class="inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this expense? The amount will be refunded to the account.');">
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
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No expenses found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($expenses->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection


