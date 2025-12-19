@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('inventory.index') }}" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Inventory
                    </a>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $medicine->name }}</h1>
                <p class="text-gray-600">{{ $medicine->generic_name }}</p>
            </div>
            @can('inventory.manage')
            @if($primarySupplier && $supplierBalance > 0)
            <div>
                <a href="{{ route('inventory.payment', $medicine) }}" class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-semibold shadow-lg">
                    <i class="fas fa-dollar-sign mr-2"></i>Pay Supplier
                </a>
            </div>
            @endif
            @endcan
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Current Stock</p>
                <p class="text-3xl font-bold text-gray-900">{{ $medicine->stock_quantity }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Purchased</p>
                <p class="text-3xl font-bold text-blue-600">{{ $totalPurchased }}</p>
                @can('inventory.view_profit')
                <p class="text-xs text-gray-500 mt-1">Cost: ${{ number_format($totalPurchaseCost, 2) }}</p>
                @endcan
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Sold</p>
                <p class="text-3xl font-bold text-green-600">{{ $totalSold }}</p>
                <p class="text-xs text-gray-500 mt-1">Revenue: ${{ number_format($totalRevenue, 2) }}</p>
            </div>

            @can('inventory.view_profit')
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Profit</p>
                <p class="text-3xl font-bold text-purple-600">${{ number_format($totalProfit, 2) }}</p>
                @if($totalRevenue > 0)
                <p class="text-xs text-gray-500 mt-1">Margin: {{ number_format(($totalProfit / $totalRevenue) * 100, 1) }}%</p>
                @endif
            </div>
            @endcan
        </div>

        <!-- Pricing Information -->
        @can('inventory.view_profit')
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">💰 Pricing & Profit Analysis</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Purchase Price (Unit Cost)</p>
                    <p class="text-2xl font-bold text-gray-900">${{ number_format($medicine->average_purchase_price ?? $medicine->cost ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Selling Price (Unit Price)</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($medicine->selling_price ?? $medicine->unit_price ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Profit Per Item</p>
                    <p class="text-2xl font-bold text-purple-600">${{ number_format($medicine->profit_per_item, 2) }}</p>
                    <p class="text-sm text-gray-500">{{ number_format($medicine->profit_margin, 1) }}% margin</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6 pt-6 border-t border-gray-200">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Purchase Cost</p>
                    <p class="text-xl font-bold text-gray-900">${{ number_format($totalPurchaseCost, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">(Purchase Price × Quantity Purchased)</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Selling Value</p>
                    <p class="text-xl font-bold text-green-600">${{ number_format($totalSellingValue, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">(Selling Price × Quantity Sold)</p>
                </div>
            </div>
            
            <!-- Purchase Cost Breakdown (Gross, Discount, Net) -->
            @if(isset($grossPurchaseCost) && $grossPurchaseCost > 0)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 mb-4">
                    <i class="fas fa-calculator mr-2 text-blue-600"></i>Purchase Cost Breakdown
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                        <p class="text-xs font-semibold text-gray-600 uppercase mb-1">Gross Purchase Cost</p>
                        <p class="text-2xl font-bold text-blue-600">${{ number_format($grossPurchaseCost, 2) }}</p>
                        <p class="text-xs text-gray-500 mt-1">Before discounts</p>
                    </div>
                    @if(isset($totalDiscountApplied) && $totalDiscountApplied > 0)
                    <div class="bg-yellow-50 rounded-lg p-4 border border-yellow-200">
                        <p class="text-xs font-semibold text-gray-600 uppercase mb-1">Total Discount Applied</p>
                        <p class="text-2xl font-bold text-yellow-600">-${{ number_format($totalDiscountApplied, 2) }}</p>
                        <p class="text-xs text-gray-500 mt-1">Savings from discounts</p>
                    </div>
                    @endif
                    <div class="bg-indigo-50 rounded-lg p-4 border border-indigo-200">
                        <p class="text-xs font-semibold text-gray-600 uppercase mb-1">Net Purchase Cost</p>
                        <p class="text-2xl font-bold text-indigo-600">${{ number_format($netPurchaseCost ?? $totalPurchaseCost, 2) }}</p>
                        <p class="text-xs text-gray-500 mt-1">After discounts</p>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Supplier Payable Section (MANDATORY VISIBILITY) -->
        @can('inventory.view_profit')
        @if($primarySupplier)
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg shadow-lg border-2 border-blue-200 p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-file-invoice-dollar text-blue-600"></i>
                        Supplier Payable
                    </h2>
                    <p class="text-sm text-gray-600 mt-1">Financial details for this inventory item's supplier</p>
                </div>
                @can('inventory.manage')
                @if($supplierBalance > 0)
                <a href="{{ route('inventory.payment', $medicine) }}" class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-semibold shadow-lg flex items-center gap-2">
                    <i class="fas fa-dollar-sign"></i>
                    Pay Supplier for This Item
                </a>
                @endif
                @endcan
            </div>
            <!-- Supplier Information -->
            <div class="bg-white rounded-lg p-4 mb-4 border border-blue-200">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Supplier Name</p>
                        <p class="text-xl font-bold text-gray-900">{{ $primarySupplier->name }}</p>
                        @if($primarySupplier->company_name)
                        <p class="text-sm text-gray-600 mt-1">{{ $primarySupplier->company_name }}</p>
                        @endif
                        @if($primarySupplier->phone)
                        <p class="text-sm text-gray-500 mt-1">
                            <i class="fas fa-phone mr-1"></i>{{ $primarySupplier->phone }}
                        </p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Payment Status</p>
                        @if($supplierPaymentStatus == 'paid')
                            <span class="inline-block px-4 py-2 bg-green-100 text-green-800 rounded-lg text-sm font-bold">
                                <i class="fas fa-check-circle mr-2"></i>Paid
                            </span>
                        @elseif($supplierPaymentStatus == 'partial')
                            <span class="inline-block px-4 py-2 bg-orange-100 text-orange-800 rounded-lg text-sm font-bold">
                                <i class="fas fa-exclamation-circle mr-2"></i>Partial Payment
                            </span>
                        @elseif($supplierPaymentStatus == 'unpaid')
                            <span class="inline-block px-4 py-2 bg-red-100 text-red-800 rounded-lg text-sm font-bold">
                                <i class="fas fa-times-circle mr-2"></i>Unpaid
                            </span>
                        @else
                            <span class="inline-block px-4 py-2 bg-gray-100 text-gray-800 rounded-lg text-sm font-bold">
                                <i class="fas fa-info-circle mr-2"></i>No Purchases
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div class="bg-white rounded-lg p-4 border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Net Purchase Cost</p>
                    <p class="text-2xl font-bold text-gray-900">${{ number_format($supplierPayable, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">Total amount owed (after discounts)</p>
                </div>
                <div class="bg-white rounded-lg p-4 border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Amount Already Paid</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($supplierPaid, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">Payments made so far</p>
                </div>
                <div class="bg-white rounded-lg p-4 border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Remaining Balance</p>
                    <p class="text-2xl font-bold {{ $supplierBalance > 0 ? 'text-red-600' : 'text-green-600' }}">
                        ${{ number_format($supplierBalance, 2) }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">Outstanding amount</p>
                </div>
            </div>
            
            <!-- Purchase Cost Breakdown for Supplier Payable -->
            @if(isset($grossPurchaseCost) && $grossPurchaseCost > 0)
            <div class="bg-gradient-to-r from-yellow-50 to-orange-50 rounded-lg p-4 border border-yellow-200 mb-4">
                <h4 class="text-sm font-bold text-gray-700 mb-3">
                    <i class="fas fa-info-circle mr-2 text-yellow-600"></i>Purchase Cost Breakdown
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                    <div>
                        <span class="text-gray-600">Gross Total:</span>
                        <span class="font-bold text-gray-900 ml-2">${{ number_format($grossPurchaseCost, 2) }}</span>
                    </div>
                    @if(isset($totalDiscountApplied) && $totalDiscountApplied > 0)
                    <div>
                        <span class="text-gray-600">Discount:</span>
                        <span class="font-bold text-yellow-600 ml-2">-${{ number_format($totalDiscountApplied, 2) }}</span>
                    </div>
                    @endif
                    <div>
                        <span class="text-gray-600">Net Cost:</span>
                        <span class="font-bold text-indigo-600 ml-2">${{ number_format($netPurchaseCost ?? $supplierPayable, 2) }}</span>
                    </div>
                </div>
            </div>
            @endif

            <!-- Payment History -->
            @if($supplierPayments->count() > 0)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Payment History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Amount</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Method</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Paid By</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Balance After</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($supplierPayments as $payment)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->payment_date->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">${{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->financialAccount->account_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payment->createdBy->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">${{ number_format($payment->new_balance, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
        @endif
        @endcan

        <!-- Tabs -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200">
                <nav class="flex -mb-px">
                    <button class="tab-btn active px-6 py-3 border-b-2 border-blue-600 text-blue-600 font-semibold" onclick="showTab('purchases')">
                        Purchase History
                    </button>
                    <button class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800" onclick="showTab('sales')">
                        Sales History
                    </button>
                    <button class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800" onclick="showTab('adjustments')">
                        Stock Adjustments
                    </button>
                    <button class="tab-btn px-6 py-3 border-b-2 border-transparent text-gray-600 hover:text-gray-800" onclick="showTab('returns')">
                        Returns
                    </button>
                </nav>
            </div>

            <!-- Purchase History Tab -->
            <div id="purchases-tab" class="tab-content p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Purchase History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Supplier</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Quantity</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Unit Price</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Gross</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Discount</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Net Cost</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Added By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentPurchases as $purchase)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $purchase->purchase_date->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $purchase->supplier->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ number_format($purchase->quantity) }}</td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($purchase->purchase_price, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-700">
                                    ${{ number_format($purchase->gross_total ?? ($purchase->purchase_price * $purchase->quantity), 2) }}
                                </td>
                                <td class="px-4 py-3 text-sm text-right">
                                    @if(($purchase->discount_amount ?? 0) > 0)
                                        <span class="font-semibold text-yellow-600">-${{ number_format($purchase->discount_amount, 2) }}</span>
                                    @else
                                        <span class="text-gray-400">$0.00</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-bold text-indigo-600">
                                    ${{ number_format($purchase->net_cost ?? $purchase->total_cost ?? 0, 2) }}
                                </td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $purchase->addedBy->name ?? 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ auth()->user()->can('inventory.view_profit') ? '8' : '4' }}" class="px-4 py-8 text-center text-gray-500">No purchase history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sales History Tab -->
            <div id="sales-tab" class="tab-content p-6 hidden">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Sales History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Type</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Quantity</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Unit Price</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Revenue</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentSales as $sale)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $sale->sold_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">{{ ucfirst($sale->sale_type) }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $sale->quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($sale->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">${{ number_format($sale->total_amount, 2) }}</td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right font-semibold text-purple-600">${{ number_format($sale->profit ?? 0, 2) }}</td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $sale->financialAccount->name ?? 'Cash' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">No sales history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Adjustments Tab -->
            <div id="adjustments-tab" class="tab-content p-6 hidden">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Stock Adjustments</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Type</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Restored Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Previous</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">New</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Performed By</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentRestores as $restore)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $restore->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">{{ ucfirst($restore->restore_type) }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">+{{ $restore->restored_quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-700">{{ $restore->previous_quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $restore->new_quantity }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $restore->performedBy->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $restore->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">No adjustment history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Returns Tab -->
            <div id="returns-tab" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-gray-900">Customer Returns</h3>
                    @can('inventory.manage')
                    <a href="{{ route('inventory.returns.create-manual', $medicine) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">
                        <i class="fas fa-plus mr-2"></i>Manual Return
                    </a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Return #</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Type</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Refund</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit Reversed</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Reason</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Processed By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentReturns as $return)
                            <tr>
                                <td class="px-4 py-3 text-sm font-mono text-gray-700">{{ $return->return_number }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->returned_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 rounded text-xs font-semibold
                                        {{ $return->return_type == 'full' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800' }}">
                                        {{ ucfirst($return->return_type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $return->quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-red-600">${{ number_format($return->total_amount, 2) }}</td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right font-semibold text-orange-600">${{ number_format($return->profit ?? 0, 2) }}</td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->financialAccount->account_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ Str::limit($return->reason, 50) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->processedBy->name ?? 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">No return history</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Returns Tab -->
            <div id="returns-tab" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-gray-900">Customer Returns</h3>
                    @can('inventory.manage')
                    <a href="{{ route('inventory.returns.create-manual', $medicine) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">
                        <i class="fas fa-plus mr-2"></i>Manual Return
                    </a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Return #</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Type</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Refund</th>
                                @can('inventory.view_profit')
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit Reversed</th>
                                @endcan
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Reason</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Processed By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentReturns as $return)
                            <tr>
                                <td class="px-4 py-3 text-sm font-mono text-gray-700">{{ $return->return_number }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->returned_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 rounded text-xs font-semibold
                                        {{ $return->return_type == 'full' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800' }}">
                                        {{ ucfirst($return->return_type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $return->quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-red-600">${{ number_format($return->total_amount, 2) }}</td>
                                @can('inventory.view_profit')
                                <td class="px-4 py-3 text-sm text-right font-semibold text-orange-600">${{ number_format($return->profit ?? 0, 2) }}</td>
                                @endcan
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->financialAccount->account_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ Str::limit($return->reason, 50) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $return->processedBy->name ?? 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">No return history</td>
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
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active', 'border-blue-600', 'text-blue-600');
        btn.classList.add('border-transparent', 'text-gray-600');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.remove('hidden');
    
    // Add active class to clicked button
    event.target.classList.add('active', 'border-blue-600', 'text-blue-600');
    event.target.classList.remove('border-transparent', 'text-gray-600');
}
</script>
@endsection

