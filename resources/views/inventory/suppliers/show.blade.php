@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('inventory.suppliers.index') }}" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Suppliers
                    </a>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $supplier->name }}</h1>
                <p class="text-gray-600">{{ $supplier->company_name }}</p>
            </div>
            <div class="flex gap-2">
                @can('inventory.manage')
                @if($balance > 0)
                <a href="{{ route('inventory.suppliers.payment', $supplier) }}" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                    <i class="fas fa-dollar-sign mr-2"></i>Make Payment
                </a>
                @endif
                @if($totalPaid > 0)
                <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id]) }}" class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">
                    <i class="fas fa-file-invoice-dollar mr-2"></i>Payment history
                </a>
                @endif
                <a href="{{ route('inventory.suppliers.edit', $supplier) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                @endcan
            </div>
        </div>

        <!-- Supplier Info Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Supplier Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Contact Person</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplier->name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Company</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplier->company_name ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Status</p>
                    @if($supplier->status == 'active')
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">Active</span>
                    @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm font-semibold">Inactive</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1"><i class="fas fa-phone text-gray-400 mr-2"></i>Phone</p>
                    <p class="text-gray-900">{{ $supplier->phone ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1"><i class="fas fa-envelope text-gray-400 mr-2"></i>Email</p>
                    <p class="text-gray-900">{{ $supplier->email ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1"><i class="fas fa-map-marker-alt text-gray-400 mr-2"></i>Location</p>
                    <p class="text-gray-900">{{ $supplier->city }}, {{ $supplier->country }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1"><i class="fas fa-calendar-alt text-gray-400 mr-2"></i>Last Purchase</p>
                    <p class="text-gray-900">
                        @if($lastPurchaseDate)
                            {{ \Carbon\Carbon::parse($lastPurchaseDate)->format('M d, Y') }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1"><i class="fas fa-calendar-check text-gray-400 mr-2"></i>Last Payment</p>
                    <p class="text-gray-900">
                        @if($lastPaymentDate)
                            {{ $lastPaymentDate->format('M d, Y') }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
            </div>

            @if($supplier->address)
            <div class="mt-6">
                <p class="text-sm text-gray-600 mb-1">Address</p>
                <p class="text-gray-900">{{ $supplier->address }}</p>
            </div>
            @endif
        </div>

        <!-- TOTAL AMOUNT OWED (Large and Clearly Visible) -->
        @can('inventory.view_profit')
        <div class="bg-gradient-to-br from-red-50 to-orange-50 rounded-lg shadow-lg border-2 border-red-200 p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-600 uppercase mb-2">Total Amount Owed</p>
                    <p class="text-4xl font-bold text-red-600">${{ number_format($totalPayable, 2) }}</p>
                    <p class="text-sm text-gray-600 mt-2">Sum of all inventory items linked to this supplier</p>
                </div>
                <div class="bg-white rounded-full p-6">
                    <i class="fas fa-file-invoice-dollar text-5xl text-red-500"></i>
                </div>
            </div>
        </div>

        <!-- Financial Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Payable</p>
                <p class="text-2xl font-bold text-gray-900">${{ number_format($totalPayable, 2) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Paid</p>
                <p class="text-2xl font-bold text-green-600">${{ number_format($totalPaid, 2) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Outstanding Balance</p>
                <p class="text-2xl font-bold {{ $balance > 0 ? 'text-red-600' : 'text-gray-900' }}">${{ number_format($balance, 2) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Payment Status</p>
                <div class="mt-2">
                    @if($paymentStatus == 'paid')
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">Fully Paid</span>
                    @elseif($paymentStatus == 'partial')
                        <span class="px-3 py-1 bg-orange-100 text-orange-800 rounded-full text-sm font-semibold">Partial Payment</span>
                    @elseif($paymentStatus == 'unpaid')
                        <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">Unpaid</span>
                    @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm font-semibold">No Purchases</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- LAST PAYMENT INFORMATION (IMMEDIATE UPDATE) -->
        @can('inventory.view_profit')
        @if($lastPaymentDate)
        <div class="bg-gradient-to-br from-green-50 to-blue-50 rounded-lg shadow-lg border-2 border-green-200 p-6 mb-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-clock text-green-600 mr-2"></i>Last Payment Information
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Payment Date</p>
                    <p class="text-lg font-bold text-gray-900">
                        {{ $lastPaymentDate->format('M d, Y') }}
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Payment Time</p>
                    <p class="text-lg font-bold text-gray-900">
                        {{ $lastPaymentTime ? $lastPaymentTime->format('H:i:s') : 'N/A' }}
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Amount Paid</p>
                    <p class="text-lg font-bold text-green-600">
                        ${{ number_format($lastPaymentAmount, 2) }}
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Account Used</p>
                    <p class="text-lg font-semibold text-blue-600">
                        {{ $lastPaymentAccount ?? 'N/A' }}
                    </p>
                    @if($lastPaymentUser)
                    <p class="text-xs text-gray-500 mt-1">Paid by: {{ $lastPaymentUser }}</p>
                    @endif
                </div>
            </div>
        </div>
        @else
        <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 mb-6">
            <p class="text-sm text-gray-600">
                <i class="fas fa-info-circle mr-2"></i>
                No payment history available for this supplier.
            </p>
        </div>
        @endif
        @endcan

        <!-- ITEM-BY-ITEM BREAKDOWN TABLE -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-list-ul text-blue-600 mr-2"></i>
                Item-by-Item Breakdown
            </h2>
            
            @if($itemsBreakdown->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Inventory Item</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                                <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Category</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Gross</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Discount</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Net Total</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Paid</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Remaining</th>
                                <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                                @can('inventory.manage')
                                <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Action</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($itemsBreakdown as $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('inventory.show', $item['medicine']) }}" 
                                           class="text-blue-600 hover:text-blue-800 font-semibold">
                                            {{ $item['name'] }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
                                        @php
                                            $firstDate = $item['first_purchase_date'] ?? null;
                                            $lastDate = $item['last_purchase_date'] ?? null;
                                        @endphp
                                        @if($firstDate && $lastDate)
                                            @if(\Carbon\Carbon::parse($firstDate)->isSameDay(\Carbon\Carbon::parse($lastDate)))
                                                {{ \Carbon\Carbon::parse($firstDate)->format('M d, Y') }}
                                            @else
                                                {{ \Carbon\Carbon::parse($firstDate)->format('M d, Y') }}
                                                –
                                                {{ \Carbon\Carbon::parse($lastDate)->format('M d, Y') }}
                                            @endif
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($item['category'] === 'Pharmacy')
                                            <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">Pharmacy</span>
                                        @elseif($item['category'] === 'Supermarket')
                                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">Supermarket</span>
                                        @else
                                            <span class="text-gray-400 text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">
                                        {{ number_format($item['quantity_purchased']) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-700">
                                        ${{ number_format($item['purchase_price'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">
                                        ${{ number_format($item['gross_total'] ?? $item['total_cost'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        @if(($item['discount_amount'] ?? 0) > 0)
                                            <span class="font-semibold text-yellow-600">-${{ number_format($item['discount_amount'], 2) }}</span>
                                        @else
                                            <span class="text-gray-400">$0.00</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-bold text-indigo-600">
                                        ${{ number_format($item['net_cost'] ?? $item['total_cost'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-green-600">
                                        ${{ number_format($item['amount_paid'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-bold {{ $item['remaining_balance'] > 0 ? 'text-red-600' : 'text-green-600' }}">
                                        ${{ number_format($item['remaining_balance'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @php
                                            $statusMap = [
                                                'paid' => 'bg-green-100 text-green-800',
                                                'partial' => 'bg-orange-100 text-orange-800',
                                                'unpaid' => 'bg-red-100 text-red-800',
                                                'none' => 'bg-gray-100 text-gray-800'
                                            ];
                                        @endphp
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusMap[$item['payment_status']] ?? 'bg-gray-100' }}">
                                            {{ ucfirst($item['payment_status']) }}
                                        </span>
                                    </td>
                                @can('inventory.manage')
                                <td class="px-4 py-3 text-center space-x-2 whitespace-nowrap">
                                    @if($item['remaining_balance'] > 0)
                                            <a href="{{ route('inventory.payment', $item['medicine']) }}" 
                                               class="text-purple-600 hover:text-purple-800 text-xs font-semibold" 
                                               title="Pay from inventory module">
                                                <i class="fas fa-dollar-sign mr-1"></i>Pay
                                            </a>
                                        @else
                                            <span class="text-gray-400 text-xs">—</span>
                                        @endif
                                    <a href="{{ route('pharmacist.inventory.edit', $item['medicine']) }}" class="text-blue-600 hover:text-blue-800 text-xs font-semibold" title="Edit inventory item">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                        <!-- VISIBLE ADDITION FOOTER -->
                        <tfoot class="bg-blue-50 border-t-4 border-blue-500">
                            <tr>
                                <td colspan="4" class="px-4 py-4 text-right font-bold text-gray-900">
                                    <span class="text-lg">TOTAL = </span>
                                    <span class="text-sm text-gray-600">
                                        @foreach($itemsBreakdown as $index => $item)
                                            Item {{ $index + 1 }}
                                            @if(!$loop->last) + @endif
                                        @endforeach
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right text-sm text-gray-600">
                                    <span class="font-semibold">Gross:</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <span class="text-lg font-bold text-gray-700">${{ number_format($itemsBreakdown->sum('gross_total'), 2) }}</span>
                                </td>
                                <td class="px-4 py-4 text-right text-sm text-gray-600">
                                    <span class="font-semibold">Discount:</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <span class="text-lg font-bold text-yellow-600">-${{ number_format($itemsBreakdown->sum('discount_amount'), 2) }}</span>
                                </td>
                                <td class="px-4 py-4 text-right text-sm text-gray-600">
                                    <span class="font-semibold">Net:</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <span class="text-2xl font-bold text-indigo-600">${{ number_format($itemsBreakdown->sum('net_cost'), 2) }}</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <span class="text-xl font-bold text-green-600">${{ number_format($itemsBreakdown->sum('amount_paid'), 2) }}</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <span class="text-xl font-bold text-red-600">${{ number_format($itemsBreakdown->sum('remaining_balance'), 2) }}</span>
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-box-open text-4xl mb-2"></i>
                    <p>No inventory items linked to this supplier yet.</p>
                </div>
            @endif
        </div>
        @endcan

        <!-- Tabs -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200">
                <nav class="flex -mb-px">
                    <button class="tab-btn active px-6 py-3 border-b-2 border-blue-600 text-blue-600 font-semibold" onclick="showTab('purchases')">
                        Purchase History
                    </button>
                    <button class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800" onclick="showTab('payments')">
                        Payment History
                    </button>
                </nav>
            </div>

            <!-- Purchases Tab -->
            <div id="purchases-tab" class="tab-content p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Purchase History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Invoice#</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Medicine</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Quantity</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Unit Price</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Total Cost</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Added By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($purchases as $purchase)
                            <tr>
                                <td class="px-4 py-3 text-sm font-mono text-gray-700">{{ $purchase->invoice_number }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $purchase->purchase_date->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900 font-semibold">{{ $purchase->medicine->name ?? 'Deleted' }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $purchase->quantity }}</td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($purchase->purchase_price, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">${{ number_format($purchase->total_cost, 2) }}</td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $purchase->addedBy->name ?? 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">No purchase history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payments Tab -->
            <div id="payments-tab" class="tab-content p-6 hidden">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Payment History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Inventory Item</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Amount</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Previous Balance</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">New Balance</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Method</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Paid By</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Journal Entry</th>
                                @can('inventory.manage')
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Actions</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($payments as $payment)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->payment_date->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    @if($payment->medicine)
                                        <a href="{{ route('inventory.show', $payment->medicine) }}" class="text-blue-600 hover:text-blue-800">
                                            {{ $payment->medicine->name }}
                                        </a>
                                    @else
                                        <span class="text-gray-500">All Items</span>
                                    @endif
                                </td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">${{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($payment->previous_balance, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">${{ number_format($payment->new_balance, 2) }}</td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->financialAccount->account_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->createdBy->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $payment])
                                </td>
                                @can('inventory.manage')
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('inventory.suppliers.payment.edit', $payment) }}" 
                                           class="text-orange-600 hover:text-orange-800" 
                                           title="Quick edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if(($payment->allocation_children_count ?? 0) > 0 || $payment->parent_supplier_payment_id)
                                            <a href="{{ route('inventory.suppliers.payment.edit-professional', $payment) }}" 
                                               class="text-indigo-600 hover:text-indigo-800" 
                                               title="Batch / professional edit">
                                                <i class="fas fa-layer-group"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                @endcan
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ auth()->user()->can('inventory.view_profit') ? (auth()->user()->can('inventory.manage') ? '9' : '8') : (auth()->user()->can('inventory.manage') ? '5' : '4') }}" class="px-4 py-8 text-center text-gray-500">No payment history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active', 'border-blue-600', 'text-blue-600');
        btn.classList.add('border-transparent', 'text-gray-600');
    });
    
    document.getElementById(tabName + '-tab').classList.remove('hidden');
    
    event.target.classList.add('active', 'border-blue-600', 'text-blue-600');
    event.target.classList.remove('border-transparent', 'text-gray-600');
}
</script>
@endsection
