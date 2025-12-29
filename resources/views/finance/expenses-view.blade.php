@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">👁️ Expense Details</h1>
                <p class="text-gray-600 mt-1">View expense information</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('finance.expenses.pdf', $expense) }}" 
                   target="_blank"
                   class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                    <i class="fas fa-file-pdf mr-2"></i>Print PDF
                </a>
                <a href="{{ route('finance.expenses') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Expenses
                </a>
            </div>
        </div>

        <!-- Expense Details Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Description</label>
                        <p class="text-lg font-semibold text-gray-900">{{ $expense->description }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Financial Account</label>
                        @if($expense->financialAccount)
                            <span class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded text-sm font-semibold">
                                <i class="fas fa-wallet mr-2"></i>{{ $expense->financialAccount->account_name }}
                            </span>
                        @else
                            <span class="text-gray-400">N/A</span>
                        @endif
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Expense Type</label>
                        <p class="text-gray-900 font-medium">{{ $expense->expenseType->expense_name ?? $expense->expense_type_label }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Amount</label>
                        <p class="text-2xl font-bold text-red-600">-${{ number_format($expense->amount, 2) }}</p>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Date</label>
                        <p class="text-gray-900">{{ $expense->expense_date->format('M d, Y') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Status</label>
                        @php
                            $statusMap = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800'
                            ];
                        @endphp
                        <span class="inline-block px-3 py-1 rounded text-sm font-bold {{ $statusMap[$expense->status] ?? 'bg-gray-100' }}">
                            {{ ucfirst($expense->status) }}
                        </span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Created By</label>
                        <p class="text-gray-900">
                            <i class="fas fa-user-circle mr-2 text-gray-400"></i>{{ $expense->createdBy->name }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">{{ $expense->created_at->format('M d, Y h:i A') }}</p>
                    </div>

                    @if($expense->approvedBy)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Approved/Rejected By</label>
                            <p class="text-gray-900">
                                <i class="fas fa-user-check mr-2 text-gray-400"></i>{{ $expense->approvedBy->name }}
                            </p>
                            @if($expense->updated_at)
                                <p class="text-xs text-gray-500 mt-1">{{ $expense->updated_at->format('M d, Y h:i A') }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            @if($expense->status === 'pending')
                <div class="mt-6 pt-6 border-t border-gray-200 flex gap-2">
                    <a href="{{ route('finance.expenses.edit', $expense) }}" 
                       class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">
                        <i class="fas fa-edit mr-2"></i>Edit
                    </a>
                    <form method="POST" action="{{ route('finance.expenses.approve', $expense) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                            <i class="fas fa-check mr-2"></i>Approve
                        </button>
                    </form>
                    <form method="POST" action="{{ route('finance.expenses.reject', $expense) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded hover:bg-orange-700">
                            <i class="fas fa-times mr-2"></i>Reject
                        </button>
                    </form>
                    <form method="POST" action="{{ route('finance.expenses.delete', $expense) }}" class="inline"
                          onsubmit="return confirm('Are you sure you want to delete this expense? The amount will be refunded to the account.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i>Delete
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection








