@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">💰 Supplier Payment History</h1>
                <p class="text-gray-600 mt-1">View all supplier payment transactions</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inventory.suppliers.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Suppliers
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('inventory.suppliers.payment-history') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Supplier</label>
                    <select name="supplier_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Account</label>
                    <select name="financial_account_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ request('financial_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>

                <div class="md:col-span-4 flex gap-2">
                    <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.suppliers.payment-history') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Payments Card -->
            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-indigo-100 text-sm mb-1">Total Payments</p>
                        <p class="text-3xl font-bold">${{ number_format($totalPayments ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-money-bill-wave text-4xl opacity-50"></i>
                </div>
            </div>

            <!-- Payment Count Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Number of Payments</p>
                        <p class="text-3xl font-bold text-gray-900">{{ number_format($paymentCount ?? 0) }}</p>
                    </div>
                    <i class="fas fa-list-alt text-4xl text-gray-300"></i>
                </div>
            </div>

            <!-- Average Payment Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Average Payment</p>
                        <p class="text-3xl font-bold text-gray-900">${{ number_format($averagePayment ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-chart-line text-4xl text-gray-300"></i>
                </div>
            </div>

            <!-- Supplier Balance Card (if filtered) -->
            @if(isset($selectedSupplier) && $selectedSupplier)
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Outstanding Balance</p>
                        <p class="text-3xl font-bold {{ $selectedSupplier->balance > 0 ? 'text-red-600' : 'text-green-600' }}">
                            ${{ number_format($selectedSupplier->balance, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">{{ $selectedSupplier->name }}</p>
                    </div>
                    <i class="fas fa-balance-scale text-4xl text-gray-300"></i>
                </div>
            </div>
            @else
            <!-- All Suppliers Summary -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Total Suppliers</p>
                        <p class="text-3xl font-bold text-gray-900">{{ $suppliers->count() }}</p>
                    </div>
                    <i class="fas fa-users text-4xl text-gray-300"></i>
                </div>
            </div>
            @endif
        </div>

        <!-- Payments Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Payment Records ({{ $payments->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Previous Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">New Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid By</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Journal Entry</th>
                            @can('inventory.manage')
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($payments as $payment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $payment->supplier->name }}</div>
                                    @if($payment->supplier->company_name)
                                        <div class="text-sm text-gray-500">{{ $payment->supplier->company_name }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-green-600">
                                    ${{ number_format($payment->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $payment->financialAccount->account_name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    ${{ number_format($payment->previous_balance, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    ${{ number_format($payment->new_balance, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $payment->createdBy->name ?? 'System' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $payment->notes ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $payment])
                                </td>
                                @can('inventory.manage')
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('inventory.suppliers.payment.edit', $payment) }}" 
                                           class="text-orange-600 hover:text-orange-800 inline-block p-1" 
                                           title="Quick edit this row">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if(($payment->allocation_children_count ?? 0) > 0 || $payment->parent_supplier_payment_id)
                                            <a href="{{ route('inventory.suppliers.payment.edit-professional', $payment) }}" 
                                               class="text-indigo-600 hover:text-indigo-800 inline-block p-1" 
                                               title="Professional batch: ledger + item allocations">
                                                <i class="fas fa-layer-group"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->can('inventory.manage') ? '9' : '8' }}" class="px-6 py-4 text-center text-gray-500">
                                    No payment records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</div>
@endsection








