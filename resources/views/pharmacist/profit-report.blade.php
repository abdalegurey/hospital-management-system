@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">💰 Profit Report</h2>
                <p class="text-gray-600 mt-1">View profit calculations and margins</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Dashboard
                </a>
                <button onclick="exportPDF()" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </button>
            </div>
        </div>

        <!-- Profit Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">Total Revenue</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalRevenue, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-dollar-sign text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Total Cost</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalCost, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-shopping-cart text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Total Profit</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalProfit, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-chart-line text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">Profit Margin</p>
                        <p class="text-3xl font-bold mt-2">{{ number_format($profitMargin, 2) }}%</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-percentage text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Period Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Today's Profit</p>
                <p class="text-2xl font-bold text-green-600">${{ number_format($dailyProfit, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">This Month's Profit</p>
                <p class="text-2xl font-bold text-blue-600">${{ number_format($monthlyProfit, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">This Year's Profit</p>
                <p class="text-2xl font-bold text-purple-600">${{ number_format($yearlyProfit, 2) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.profit-report') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $search ?? '' }}" 
                           placeholder="Medicine, customer..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    @include('pharmacist.partials.category-search-combobox', [
                        'categories' => $categories,
                        'selectedValue' => $category ?? request('category'),
                        'placeholder' => 'Search category...',
                        'allLabel' => 'All Categories',
                    ])
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.profit-report') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Profit Details Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Profit Details ({{ $sales->total() ?? count($sales ?? []) }} total)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice / Sale Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Purchase Price</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Selling Price</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Profit</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Financial Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created By</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($sales as $sale)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($sale->sale_type === 'walk-in')
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-blue-100 text-blue-800">Walk-in</span>
                                @elseif($sale->sale_type === 'invoice')
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-800">Invoice</span>
                                    @if($sale->invoice)
                                        <div class="text-xs text-gray-500 mt-1">#{{ $sale->invoice->invoice_number }}</div>
                                    @endif
                                @elseif($sale->sale_type === 'prescription')
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-purple-100 text-purple-800">Prescription</span>
                                @else
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-gray-100 text-gray-800">{{ ucfirst($sale->sale_type ?? 'N/A') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $sale->sold_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                @if($sale->invoice && $sale->invoice->customer)
                                    {{ $sale->invoice->customer->name }}
                                @elseif($sale->patient)
                                    {{ $sale->patient->first_name }} {{ $sale->patient->last_name }}
                                @else
                                    {{ $sale->customer_name ?? 'N/A' }}
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">{{ $sale->medicine_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                                @php
                                    $returnedQty = $sale->returned_quantity ?? 0;
                                    $netQty = $sale->net_quantity ?? $sale->quantity;
                                @endphp
                                @if($returnedQty > 0)
                                    <div class="font-bold text-gray-700">{{ $netQty }}</div>
                                    <div class="text-xs text-gray-400 line-through">{{ $sale->quantity }}</div>
                                @else
                                    {{ $sale->quantity }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                                @php
                                    // CRITICAL: Use STORED values from database (calculated at sale time using FIFO/LIFO)
                                    // DO NOT recalculate - this ensures consistency with accounting records
                                    // The stored total_cost was calculated correctly when the sale occurred
                                    $purchasePrice = $sale->purchase_price ?? 0;
                                    $totalCost = $sale->total_cost ?? 0;
                                    
                                    // Fallback only if stored values are missing (should not happen for properly processed sales)
                                    if ($purchasePrice == 0 && $sale->medicine) {
                                        $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                                    }
                                    if ($totalCost == 0 && $purchasePrice > 0) {
                                        $totalCost = $purchasePrice * $sale->quantity;
                                    }
                                @endphp
                                ${{ number_format($purchasePrice, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">${{ number_format($sale->unit_price, 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-red-600 font-semibold">
                                -${{ number_format((float) ($sale->discount ?? 0), 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-green-600 font-semibold">
                                @php
                                    $netAmount = $sale->net_amount ?? $sale->total_amount;
                                @endphp
                                @if($returnedQty > 0)
                                    <div class="font-bold">${{ number_format($netAmount, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($sale->total_amount, 2) }}</div>
                                @else
                                    ${{ number_format($sale->total_amount, 2) }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-blue-600 font-bold">
                                @php
                                    $netProfit = $sale->displayNetProfit();
                                    $grossProfit = $sale->profit ?? ($sale->total_amount - $totalCost);
                                @endphp
                                @if($returnedQty > 0)
                                    <div class="font-bold">${{ number_format($netProfit, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($grossProfit, 2) }}</div>
                                @else
                                    ${{ number_format($grossProfit, 2) }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-800">Paid</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                {{ $sale->financialAccount ? $sale->financialAccount->account_name : ($sale->invoice && $sale->invoice->financialAccount ? $sale->invoice->financialAccount->account_name : 'N/A') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                @if($sale->pharmacist)
                                    <div class="flex items-center">
                                        <i class="fas fa-user-circle mr-2 text-gray-400"></i>
                                        <span>{{ $sale->pharmacist->name }}</span>
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="13" class="px-6 py-12 text-center text-gray-500">
                                No paid sales found for the selected period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-right font-bold text-gray-900">Totals:</td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">-${{ number_format((float) ($totalDiscount ?? 0), 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($totalRevenue, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold text-blue-600">${{ number_format($totalProfit, 2) }}</td>
                            <td colspan="4" class="px-6 py-4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $sales->links() }}
            </div>
        </div>
    </div>
</div>

<script>
function exportPDF() {
    const fromDate = document.querySelector('input[name="from_date"]').value;
    const toDate = document.querySelector('input[name="to_date"]').value;
    const search = document.querySelector('input[name="search"]').value;
    const category = document.querySelector('select[name="category"]').value;
    
    let url = '{{ route("pharmacist.profit-report.pdf") }}?';
    if (fromDate) url += 'from_date=' + fromDate + '&';
    if (toDate) url += 'to_date=' + toDate + '&';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';
    if (category) url += 'category=' + encodeURIComponent(category) + '&';
    
    window.location.href = url;
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.category-search-combobox').forEach(function (combobox) {
        if (window.CategorySearchCombobox) {
            CategorySearchCombobox.init(combobox);
        }
    });
});
</script>
@endsection







