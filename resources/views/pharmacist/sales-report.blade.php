@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">📊 Pharmacy Sales Report</h1>
            <p class="text-gray-600 mt-1">View and export sales analytics</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('pharmacist.sales-report.pdf', ['year' => $year, 'month' => $month, 'search' => $search, 'sale_type' => $saleType]) }}" 
               class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 shadow-lg transition">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <a href="{{ route('pharmacist.dashboard') }}" 
               class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
                <i class="fas fa-arrow-left mr-2"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Sales Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Daily Sales -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Today's Sales</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($dailyTotal, 2) }}</p>
                    <p class="text-xs mt-2 text-blue-100">{{ $dailyCount }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-day text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Monthly Sales -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">This Month</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($monthlyTotal, 2) }}</p>
                    <p class="text-xs mt-2 text-green-100">{{ $monthlyCount }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-alt text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Yearly Sales -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">This Year</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($yearlyTotal, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-100">{{ $yearlyCount}} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-chart-line text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('pharmacist.sales-report') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sale Type</label>
                    <select name="sale_type" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="prescription" {{ request('sale_type') == 'prescription' ? 'selected' : '' }}>Prescription</option>
                        <option value="invoice" {{ request('sale_type') == 'invoice' ? 'selected' : '' }}>Invoice</option>
                        <option value="walk-in" {{ request('sale_type') == 'walk-in' ? 'selected' : '' }}>Walk-in</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    @include('pharmacist.partials.category-search-combobox', [
                        'categories' => $categories,
                        'selectedValue' => request('category'),
                    ])
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Year</label>
                    <select name="year" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        @for($y = Carbon\Carbon::now()->year; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Month (Optional)</label>
                    <select name="month" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="">All Months</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ $search }}" 
                           placeholder="Medicine, patient name..." 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t pt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.sales-report') }}" 
                       class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </div>

        </form>
    </div>

    @if($fromDate && $toDate)
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 text-white rounded-lg shadow-lg p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-amber-100 text-sm font-medium">Filtered Period</p>
                    <p class="text-lg font-semibold mt-1">
                        {{ \Carbon\Carbon::parse($fromDate)->format('M d, Y') }}
                        &mdash;
                        {{ \Carbon\Carbon::parse($toDate)->format('M d, Y') }}
                    </p>
                </div>
                <div class="flex gap-8">
                    <div>
                        <p class="text-amber-100 text-sm font-medium">Total Income</p>
                        <p class="text-3xl font-bold mt-1">₹{{ number_format($filteredIncome, 2) }}</p>
                    </div>
                    <div>
                        <p class="text-amber-100 text-sm font-medium">Transactions</p>
                        <p class="text-3xl font-bold mt-1">{{ number_format($filteredCount) }}</p>
                    </div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4 self-start md:self-center">
                    <i class="fas fa-calendar-check text-3xl"></i>
                </div>
            </div>
        </div>
    @endif

    <!-- Sales Table -->
    <div class="bg-white rounded-lg shadow-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-xl font-bold text-gray-900">
                <i class="fas fa-receipt text-green-600 mr-2"></i>
                Sales Transactions ({{ $sales->total() }} total)
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sale Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer/Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicine</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Discount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount Paid</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacist</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Journal Entry</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $sale->sold_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                @if($sale->sale_type === 'prescription')
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded text-xs">Prescription</span>
                                @elseif($sale->sale_type === 'invoice')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Invoice</span>
                                @else
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">Walk-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                @if($sale->prescription && $sale->prescription->patient)
                                    {{ $sale->prescription->patient->first_name }} {{ $sale->prescription->patient->last_name }}
                                @elseif($sale->patient)
                                    {{ $sale->patient->first_name }} {{ $sale->patient->last_name }}
                                @elseif($sale->customer_name)
                                    {{ $sale->customer_name }}
                                @else
                                    <span class="text-gray-400">Walk-in Customer</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $sale->medicine_name }}
                                @if($sale->medicine_id)
                                    <span class="text-xs text-blue-600">(Inventory)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $sale->quantity }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                ₹{{ number_format($sale->unit_price, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-green-600">
                                ₹{{ number_format($sale->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @php
                                    // Get discount from invoice or sale
                                    $discount = 0;
                                    $amountPaid = $sale->total_amount;
                                    
                                    if ($sale->invoice) {
                                        // Get total discount from invoice payments
                                        $invoiceDiscount = $sale->invoice->payments()->sum('discount');
                                        // If invoice has discount but no payment discount, use invoice discount
                                        if ($invoiceDiscount == 0 && $sale->invoice->discount > 0) {
                                            $invoiceDiscount = $sale->invoice->discount;
                                        }
                                        
                                        // Calculate discount proportionally for this sale item
                                        if ($invoiceDiscount > 0 && $sale->invoice->subtotal > 0) {
                                            $discount = ($sale->total_amount / $sale->invoice->subtotal) * $invoiceDiscount;
                                        }
                                        
                                        // Calculate amount paid proportionally
                                        if ($sale->invoice->amount_paid > 0 && $sale->invoice->grand_total > 0) {
                                            $amountPaid = ($sale->total_amount / $sale->invoice->subtotal) * ($sale->invoice->grand_total - $invoiceDiscount);
                                            // Adjust for actual payment received
                                            $paymentRatio = $sale->invoice->amount_paid / max($sale->invoice->grand_total - $invoiceDiscount, 0.01);
                                            $amountPaid = $amountPaid * $paymentRatio;
                                        } else {
                                            $amountPaid = max(0, $sale->total_amount - $discount);
                                        }
                                    } elseif ($sale->discount) {
                                        // Walk-in sales store total_amount as net paid amount.
                                        $discount = $sale->discount;
                                        if (($sale->sale_type ?? null) === 'walk-in') {
                                            $amountPaid = $sale->total_amount;
                                        } else {
                                            $amountPaid = max(0, $sale->total_amount - $discount);
                                        }
                                    }
                                @endphp
                                @if($discount > 0)
                                    <span class="text-orange-600 font-semibold">-₹{{ number_format($discount, 2) }}</span>
                                @else
                                    <span class="text-gray-400">₹0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                ₹{{ number_format($amountPaid, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($sale->financialAccount)
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded text-xs">
                                        {{ $sale->financialAccount->account_name }}
                                    </span>
                                @elseif($sale->invoice && $sale->invoice->financialAccount)
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded text-xs">
                                        {{ $sale->invoice->financialAccount->account_name }}
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">Not recorded</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($sale->return_status === 'returned')
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-semibold">
                                        <i class="fas fa-undo mr-1"></i>Returned
                                    </span>
                                @elseif($sale->return_status === 'partially_returned')
                                    <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded text-xs font-semibold">
                                        <i class="fas fa-exchange-alt mr-1"></i>Partially Returned
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-semibold">
                                        <i class="fas fa-check-circle mr-1"></i>Active
                                    </span>
                                @endif
                                @if($sale->returns->count() > 0)
                                    <div class="text-xs text-gray-500 mt-1">
                                        {{ $sale->total_returned_quantity }}/{{ $sale->quantity }} returned
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $sale->pharmacist->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $sale])
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($sale->financial_account_id && $sale->canBeReturned())
                                    <a href="{{ route('pharmacist.sales.return', $sale->id) }}" 
                                       class="inline-flex items-center px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-lg transition"
                                       title="Return/Refund Medicine">
                                        <i class="fas fa-undo mr-1"></i>
                                        Return
                                    </a>
                                @elseif($sale->return_status === 'returned')
                                    <span class="text-xs text-gray-400">Fully Returned</span>
                                @elseif(!$sale->financial_account_id)
                                    <span class="text-xs text-gray-400" title="No account recorded">N/A</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2"></i>
                                <p>No sales found for selected period</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($sales->count() > 0)
                    <tfoot class="bg-gray-100">
                        @php
                            $totalSales = 0;        // Gross sales (before discounts & returns)
                            $totalDiscount = 0;     // Total discounts applied
                            $totalAmountPaid = 0;   // Amount actually received (before returns)
                            $totalRefunded = 0;     // Total refunded amount
                            
                            foreach($sales as $sale) {
                                $saleGross = $sale->total_amount;
                                $totalRefunded += $sale->total_refunded_amount ?? 0;
                                
                                // Calculate discount for this sale
                                $discount = 0;
                                $amountPaid = $sale->total_amount;
                                
                                if ($sale->invoice) {
                                    $invoiceDiscount = $sale->invoice->payments()->sum('discount');
                                    if ($invoiceDiscount == 0 && $sale->invoice->discount > 0) {
                                        $invoiceDiscount = $sale->invoice->discount;
                                    }
                                    
                                    if ($invoiceDiscount > 0 && $sale->invoice->subtotal > 0) {
                                        $discount = ($sale->total_amount / $sale->invoice->subtotal) * $invoiceDiscount;
                                    }
                                    
                                    if ($sale->invoice->amount_paid > 0 && $sale->invoice->grand_total > 0) {
                                        $amountPaid = ($sale->total_amount / $sale->invoice->subtotal) * ($sale->invoice->grand_total - $invoiceDiscount);
                                        $paymentRatio = $sale->invoice->amount_paid / max($sale->invoice->grand_total - $invoiceDiscount, 0.01);
                                        $amountPaid = $amountPaid * $paymentRatio;
                                    } else {
                                        $amountPaid = max(0, $sale->total_amount - $discount);
                                    }
                                } elseif ($sale->discount) {
                                    $discount = $sale->discount;
                                    if (($sale->sale_type ?? null) === 'walk-in') {
                                        $amountPaid = $sale->total_amount;
                                        $saleGross = $sale->total_amount + $discount;
                                    } else {
                                        $amountPaid = max(0, $sale->total_amount - $discount);
                                    }
                                }
                                
                                $totalSales += $saleGross;
                                $totalDiscount += $discount;
                                $totalAmountPaid += $amountPaid;
                            }
                            
                            // Net amount received after returns
                            $netAmountReceived = max(0, $totalAmountPaid - $totalRefunded);
                        @endphp
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-right font-bold text-gray-900">Total Sales (Gross):</td>
                            <td class="px-6 py-4 font-bold text-green-600">
                                ₹{{ number_format($totalSales, 2) }}
                            </td>
                            <td class="px-6 py-4 font-bold text-orange-600">
                                -₹{{ number_format($totalDiscount, 2) }}
                            </td>
                            <td class="px-6 py-4 font-bold text-blue-600">
                                ₹{{ number_format($totalAmountPaid, 2) }}
                            </td>
                            <td colspan="3"></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-6 py-2 text-right font-bold text-red-900">Total Refunded:</td>
                            <td class="px-6 py-2 font-bold text-red-600">
                                ₹{{ number_format($totalRefunded, 2) }}
                            </td>
                            <td colspan="5"></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-right font-bold text-gray-900">Net Sales (After Returns):</td>
                            <td class="px-6 py-4 font-bold text-green-700">
                                ₹{{ number_format($netAmountReceived, 2) }}
                            </td>
                            <td colspan="6"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        
        <!-- Pagination -->
        @if($sales->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.category-search-combobox').forEach(function (combobox) {
        if (window.CategorySearchCombobox) {
            CategorySearchCombobox.init(combobox);
        }
    });
});
</script>
@endsection


