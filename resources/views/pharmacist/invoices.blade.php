@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">📄 Invoices Management</h2>
                <p class="text-gray-600 mt-1">Manage all pharmacy invoices and payments</p>
            </div>
            <a href="{{ route('pharmacist.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-xs font-medium">Fully Paid</p>
                        <p class="text-2xl font-bold mt-1">${{ number_format($paidTotal, 2) }}</p>
                        <p class="text-xs mt-1 text-green-100">{{ $paidCount }} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-check-circle text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-xs font-medium">Partially Paid</p>
                        <p class="text-2xl font-bold mt-1">${{ number_format($partiallyPaidTotal, 2) }}</p>
                        <p class="text-xs mt-1 text-orange-100">{{ $partiallyPaidCount }} invoices</p>
                        <p class="text-xs mt-1 text-orange-100">Balance: ${{ number_format($partiallyPaidBalance, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-hourglass-half text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-xs font-medium">Unpaid</p>
                        <p class="text-2xl font-bold mt-1">${{ number_format($unpaidTotal, 2) }}</p>
                        <p class="text-xs mt-1 text-red-100">{{ $unpaidCount }} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-exclamation-circle text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-xs font-medium">Total Collected</p>
                        <p class="text-2xl font-bold mt-1">${{ number_format($totalRevenue, 2) }}</p>
                        <p class="text-xs mt-1 text-blue-100">Outstanding: ${{ number_format($outstandingBalance, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-dollar-sign text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-xs font-medium">This Month</p>
                        <p class="text-2xl font-bold mt-1">${{ number_format($monthlyRevenue, 2) }}</p>
                        <p class="text-xs mt-1 text-purple-100">{{ $monthlyCount }} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-calendar-alt text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Print Multiple Invoices - Feature not yet implemented
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Print by Date Range -->
            <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">📄 Print Multiple Invoices (Date Range)</h3>
                <form method="POST" action="{{ route('pharmacist.invoices.print-multiple') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">From Date <span class="text-red-500">*</span></label>
                        <input type="date" name="from_date" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">To Date <span class="text-red-500">*</span></label>
                        <input type="date" name="to_date" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-file-pdf mr-2"></i>Print All Invoices
                    </button>
                    <p class="text-xs text-gray-600">Select a date range to print all invoices within that period in one PDF.</p>
                </form>
            </div>

            <!-- Print by Customer -->
            <div class="bg-green-50 border-l-4 border-green-500 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">👤 Print All Invoices for Customer</h3>
                <form method="POST" action="{{ route('pharmacist.invoices.print-by-customer') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Customer <span class="text-red-500">*</span></label>
                        <select name="customer_id" required 
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Customer --</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">
                                    {{ $customer->name }} ({{ $customer->phone }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">From Date (Optional)</label>
                        <input type="date" name="from_date" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">To Date (Optional)</label>
                        <input type="date" name="to_date" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    </div>
                    <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        <i class="fas fa-file-pdf mr-2"></i>Print Customer Invoices
                    </button>
                    <p class="text-xs text-gray-600">Print all invoices for a specific customer. Optionally filter by date range.</p>
                </form>
            </div>
        </div>
        --}}

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.invoices') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Customer..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sale Type</label>
                    <select name="sale_type" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="prescription" {{ request('sale_type') == 'prescription' ? 'selected' : '' }}>Prescription</option>
                        <option value="invoice" {{ request('sale_type') == 'invoice' ? 'selected' : '' }}>Invoice</option>
                        <option value="walk-in" {{ request('sale_type') == 'walk-in' ? 'selected' : '' }}>Walk-in</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Fully Paid</option>
                        <option value="partially_paid" {{ request('payment_status') == 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                        <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="{{ route('pharmacist.invoices') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Invoices Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Pharmacist</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoices as $invoice)
                        @php
                            // Calculate values once per row for efficiency
                            $amountPaid = $invoice->amount_paid ?? 0;
                            $grandTotal = $invoice->grand_total;
                            $totalDiscounts = $invoice->payments()->sum('discount');
                            $totalDueAfterDiscounts = max(0, $grandTotal - $totalDiscounts);
                            $balance = max(0, $totalDueAfterDiscounts - $amountPaid);
                            $effectiveBalance = max(0, $totalDueAfterDiscounts - $amountPaid);
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-bold text-blue-600">{{ $invoice->invoice_number }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $invoice->invoice_date->format('M d, Y') }}
                                <div class="text-xs text-gray-500">{{ $invoice->invoice_date->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $invoice->customer_name ?? 'N/A' }}</div>
                                @if($invoice->customer_phone)
                                    <div class="text-xs text-gray-500">{{ $invoice->customer_phone }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($invoice->sale_type === 'prescription')
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-bold">
                                        Prescription
                                    </span>
                                @elseif($invoice->sale_type === 'invoice')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold">
                                        Invoice
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-bold">
                                        Walk-in
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="font-bold text-gray-900">${{ number_format($grandTotal, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($totalDiscounts > 0)
                                    <div class="font-bold text-orange-600">-${{ number_format($totalDiscounts, 2) }}</div>
                                @else
                                    <div class="font-bold text-gray-400">$0.00</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($amountPaid > 0)
                                    <div class="font-bold text-green-600">${{ number_format($amountPaid, 2) }}</div>
                                @else
                                    <div class="font-bold text-gray-400">$0.00</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($balance > 0.01)
                                    <div class="font-bold text-red-600">${{ number_format($balance, 2) }}</div>
                                @else
                                    <div class="font-bold text-green-600">$0.00</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @php
                                    // Recalculate status based on effective balance
                                    // If balance is effectively 0 and payment was made, it should be paid
                                    if ($effectiveBalance <= 0.01 && $amountPaid > 0) {
                                        $status = 'paid';
                                        // Update invoice if status is incorrect
                                        if ($invoice->payment_status !== 'paid') {
                                            $invoice->payment_status = 'paid';
                                            $invoice->balance = 0;
                                            $invoice->save();
                                        }
                                    } elseif ($amountPaid > 0 && $effectiveBalance > 0.01) {
                                        $status = 'partially_paid';
                                    } elseif ($amountPaid <= 0) {
                                        $status = 'unpaid';
                                    } else {
                                        $status = $invoice->payment_status;
                                    }
                                @endphp
                                
                                @if($status === 'paid')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800">
                                        ✓ PAID
                                    </span>
                                @elseif($status === 'partially_paid' || $status === 'partial')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-800">
                                        ◐ PARTIAL
                                    </span>
                                    <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1.5 max-w-[60px] mx-auto">
                                        <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ ($amountPaid / $grandTotal) * 100 }}%"></div>
                                    </div>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                        ✗ UNPAID
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $invoice->pharmacist->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex justify-center gap-2">
                                    <a href="{{ route('pharmacist.invoice', $invoice) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('pharmacist.invoice-pdf', $invoice) }}" 
                                       class="text-red-600 hover:text-red-900" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    @php
                                        $amountPaid = $invoice->amount_paid ?? 0;
                                        $grandTotal = $invoice->grand_total;
                                        $balance = $grandTotal - $amountPaid;
                                        // Allow editing for invoice-type sales that are unpaid or partially paid
                                        $canEdit = $invoice->sale_type === 'invoice' && ($invoice->payment_status === 'unpaid' || $invoice->payment_status === 'partially_paid');
                                    @endphp
                                    @if($invoice->sale_type === 'invoice')
                                        @if($canEdit)
                                            <a href="{{ route('pharmacist.invoice-sale.edit', $invoice) }}" 
                                               class="text-yellow-600 hover:text-yellow-900" title="Edit Invoice">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @else
                                            <span class="text-gray-400 cursor-not-allowed" title="Cannot edit paid invoices">
                                                <i class="fas fa-edit"></i>
                                            </span>
                                        @endif
                                    @endif
                                    @if($balance > 0)
                                        <button onclick="openPaymentModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', {{ $grandTotal }}, {{ $amountPaid }}, {{ $balance }})"
                                                class="text-green-600 hover:text-green-900" title="Make Payment">
                                            <i class="fas fa-money-bill-wave"></i>
                                        </button>
                                    @endif
                                    @if($invoice->payments->count() > 0)
                                        <button onclick="viewPaymentHistory({{ $invoice->id }})"
                                                class="text-purple-600 hover:text-purple-900" title="Payment History">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    @endif
                                    @can('manage_pharmacy')
                                        <button onclick="confirmDelete({{ $invoice->id }})"
                                                class="text-red-600 hover:text-red-900" title="Delete Invoice">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-file-invoice text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg">No invoices found</p>
                                    <p class="text-gray-400 text-sm mt-2">Invoices will appear here after sales are processed</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($invoices->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-8 border w-full max-w-md shadow-2xl rounded-lg bg-white">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">💰 Mark as Paid</h3>
            <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>

        <form id="paymentForm" method="POST" action="" onsubmit="return validatePaymentForm(event)">
            @csrf
            <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <p class="text-sm text-gray-700">Invoice: <span id="modal_invoice_number" class="font-bold"></span></p>
                <p class="text-lg font-bold text-blue-600 mt-2">Total Amount: $<span id="modal_total_amount"></span></p>
                <p class="text-sm text-gray-600 mt-1">Amount Paid: $<span id="modal_amount_paid">0.00</span></p>
                <p class="text-lg font-bold text-orange-600 mt-1">Balance Due: $<span id="modal_balance"></span></p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status <span class="text-red-500">*</span></label>
                <select name="payment_status" id="payment_status" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500" onchange="updatePaymentStatus()">
                    <option value="unpaid">Unpaid</option>
                    <option value="partial">Partial</option>
                    <option value="paid">Paid</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Financial Account <span class="text-red-500">*</span></label>
                <select name="financial_account_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Account --</option>
                    @forelse($financialAccounts as $account)
                        <option value="{{ $account->id }}">
                            {{ $account->account_name }} (${{ number_format($account->current_balance, 2) }})
                        </option>
                    @empty
                        <option value="" disabled>No financial accounts available</option>
                    @endforelse
                </select>
                @if($financialAccounts->isEmpty())
                    <p class="text-xs text-red-600 mt-1">⚠️ Please create a financial account first</p>
                @else
                    <p class="text-xs text-gray-500 mt-1">Select which account will receive this payment</p>
                @endif
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Discount</label>
                <input type="number" name="discount" id="discount" step="0.01" min="0" value="0.00"
                       class="discount-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                       placeholder="0.00" oninput="calculateBalance()">
                <p class="text-xs text-gray-500 mt-1">Enter discount amount (optional)</p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paid <span class="text-red-500">*</span></label>
                <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('amount_paid') border-red-500 @enderror"
                       placeholder="0.00" oninput="calculateBalance()" onblur="validateAmountOnBlur()" value="{{ old('amount_paid', '') }}">
                <p class="text-xs text-gray-500 mt-1">Enter the payment amount</p>
                <div id="amount_error" class="hidden text-red-600 text-xs mt-1"></div>
                @error('amount_paid')
                    <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Remaining Balance</label>
                <input type="text" id="remaining_balance" readonly
                       class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-bold text-lg"
                       value="$0.00">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Method --</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="mobile">Mobile Payment</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="insurance">Insurance</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Date <span class="text-red-500">*</span></label>
                <input type="date" name="payment_date" required value="{{ date('Y-m-d') }}"
                       class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                <textarea name="payment_notes" rows="3"
                          class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                          placeholder="Any additional notes..."></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="closePaymentModal()"
                        class="flex-1 px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    <i class="fas fa-check mr-2"></i>Confirm Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Payment History Modal -->
<div id="historyModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-8 border w-full max-w-2xl shadow-2xl rounded-lg bg-white">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">📜 Payment History</h3>
            <button onclick="closeHistoryModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="historyContent"></div>
    </div>
</div>

<!-- Delete Confirmation Form -->
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
function openPaymentModal(invoiceId, invoiceNumber, totalAmount, amountPaid = 0, balance = null) {
    totalAmount = parseFloat(totalAmount);
    amountPaid = parseFloat(amountPaid) || 0;
    
    // Always calculate balance from grand_total - amount_paid to ensure accuracy
    // This fixes the issue where balance might be 0.00 in the database
    if (balance === null || balance <= 0) {
        balance = totalAmount - amountPaid;
    } else {
        balance = parseFloat(balance);
        // Recalculate to ensure accuracy
        balance = totalAmount - amountPaid;
    }
    
    // Ensure balance is never negative
    balance = Math.max(0, balance);
    
    // Store original values for calculations
    window.currentInvoiceData = {
        totalAmount: totalAmount,
        amountPaid: amountPaid,
        balance: balance
    };
    
    document.getElementById('modal_invoice_number').textContent = invoiceNumber;
    document.getElementById('modal_total_amount').textContent = totalAmount.toFixed(2);
    document.getElementById('modal_amount_paid').textContent = amountPaid.toFixed(2);
    document.getElementById('modal_balance').textContent = balance.toFixed(2);
    
    // Set form fields
    const amountPaidInput = document.getElementById('amount_paid');
    const discountInput = document.getElementById('discount');
    
    amountPaidInput.value = '';
    discountInput.value = '0.00';
    
    // Always allow editing - remove readonly if it exists
    amountPaidInput.removeAttribute('readonly');
    
    // Remove max attribute to allow users to type freely
    amountPaidInput.removeAttribute('max');
    
    // Set min based on balance
    if (balance > 0) {
        amountPaidInput.min = '0.01';
        amountPaidInput.placeholder = 'Enter amount (Max: $' + balance.toFixed(2) + ')';
    } else {
        amountPaidInput.min = '0';
        amountPaidInput.value = '0.00';
        amountPaidInput.placeholder = '0.00 (Invoice fully paid)';
    }
    
    document.getElementById('remaining_balance').value = '$' + Math.max(0, balance).toFixed(2);
    
    // Set payment status based on current balance
    const statusSelect = document.getElementById('payment_status');
    if (balance <= 0) {
        statusSelect.value = 'paid';
    } else if (amountPaid > 0) {
        statusSelect.value = 'partial';
    } else {
        statusSelect.value = 'unpaid';
    }
    
    // Hide error message
    document.getElementById('amount_error').classList.add('hidden');
    
    document.getElementById('paymentForm').action = `/pharmacy/invoices/${invoiceId}/payment`;
    document.getElementById('paymentModal').classList.remove('hidden');
}

function calculateBalance() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;
    
    const discountInput = parseFloat(document.getElementById('discount').value) || 0;
    const amountPaidInput = parseFloat(document.getElementById('amount_paid').value) || 0;
    
    // Calculate balance after discount
    const balanceAfterDiscount = Math.max(0, invoiceData.balance - discountInput);
    const maxAllowed = balanceAfterDiscount;
    const errorDiv = document.getElementById('amount_error');

    // During typing, only show errors but don't auto-correct values
    // This allows users to type freely without interruption
    
    // Validate discount doesn't exceed balance
    if (discountInput > invoiceData.balance) {
        // Discount validation will be handled separately
    }
    
    // If balance is 0 or less, invoice is already paid
    if (maxAllowed <= 0) {
        if (amountPaidInput !== 0 && document.getElementById('amount_paid').value !== '') {
            errorDiv.textContent = 'Invoice is already fully paid. Amount must be $0.00.';
            errorDiv.classList.remove('hidden');
        } else {
            errorDiv.classList.add('hidden');
        }
    } else {
        // Validate: Amount must be greater than 0 when there's a balance
        if (amountPaidInput <= 0 && document.getElementById('amount_paid').value !== '') {
            errorDiv.textContent = 'Amount paid must be greater than 0.';
            errorDiv.classList.remove('hidden');
        } else if (amountPaidInput > maxAllowed) {
            // Show error but don't auto-correct while typing
            errorDiv.textContent = 'Amount paid cannot exceed the balance after discount ($' + maxAllowed.toFixed(2) + ').';
            errorDiv.classList.remove('hidden');
        } else {
            // Additional check: ensure total paid (existing + new) doesn't exceed total amount after discount
            const newTotalPaid = invoiceData.amountPaid + amountPaidInput;
            const totalAfterDiscount = invoiceData.totalAmount - discountInput;
            if (newTotalPaid > totalAfterDiscount) {
                const maxAllowedPayment = totalAfterDiscount - invoiceData.amountPaid;
                errorDiv.textContent = 'Amount paid cannot exceed the balance after discount ($' + maxAllowedPayment.toFixed(2) + ').';
                errorDiv.classList.remove('hidden');
            } else {
                // Clear error if valid
                errorDiv.classList.add('hidden');
            }
        }
    }

    // Always update the display (remaining balance and payment status)
    // Calculate: balance = (totalAmount - discount) - (amountPaid + newAmountPaid)
    const totalAfterDiscount = Math.max(0, invoiceData.totalAmount - discountInput);
    const newAmountPaid = invoiceData.amountPaid + Math.max(0, amountPaidInput);
    const currentBalance = Math.max(0, totalAfterDiscount - newAmountPaid);

    document.getElementById('remaining_balance').value = '$' + currentBalance.toFixed(2);

    // Update payment status based on new payment
    const statusSelect = document.getElementById('payment_status');
    if (currentBalance <= 0 && amountPaidInput > 0) {
        statusSelect.value = 'paid';
    } else if (amountPaidInput > 0 && currentBalance > 0) {
        statusSelect.value = 'partial';
    } else if (amountPaidInput <= 0) {
        statusSelect.value = 'unpaid';
    }
}

function validateAmountOnBlur() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;
    
    const amountPaidInput = document.getElementById('amount_paid');
    const inputValue = parseFloat(amountPaidInput.value) || 0;
    const maxAllowed = invoiceData.balance;
    const errorDiv = document.getElementById('amount_error');

    // If balance is 0 or less, force to 0.00
    if (maxAllowed <= 0) {
        amountPaidInput.value = '0.00';
        errorDiv.classList.add('hidden');
        calculateBalance();
        return;
    }

    // Auto-correct if amount exceeds the maximum
    if (inputValue > maxAllowed) {
        amountPaidInput.value = maxAllowed.toFixed(2);
        errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowed.toFixed(2) + ').';
        errorDiv.classList.remove('hidden');
        calculateBalance();
        return;
    }

    // Additional check: ensure total paid (existing + new) doesn't exceed total amount
    const newTotalPaid = invoiceData.amountPaid + inputValue;
    if (newTotalPaid > invoiceData.totalAmount) {
        const maxAllowedPayment = invoiceData.totalAmount - invoiceData.amountPaid;
        amountPaidInput.value = maxAllowedPayment.toFixed(2);
        errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowedPayment.toFixed(2) + ').';
        errorDiv.classList.remove('hidden');
        calculateBalance();
        return;
    }

    // If value is valid, just recalculate
    calculateBalance();
}

function updatePaymentStatus() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;

    const statusSelect = document.getElementById('payment_status');
    const amountPaidInput = document.getElementById('amount_paid');
    const errorDiv = document.getElementById('amount_error');

    amountPaidInput.removeAttribute('readonly');

    if (statusSelect.value === 'paid') {
        const fullBalance = invoiceData.balance;
        if (fullBalance > 0.01) {
            amountPaidInput.value = fullBalance.toFixed(2);
            amountPaidInput.removeAttribute('max');
            amountPaidInput.min = '0.01';
            errorDiv.classList.add('hidden');
            calculateBalance();
        } else {
            amountPaidInput.value = '0.00';
            amountPaidInput.removeAttribute('max');
            amountPaidInput.min = '0';
            errorDiv.classList.add('hidden');
            calculateBalance();
        }
    } else if (statusSelect.value === 'unpaid') {
        amountPaidInput.value = '';
        amountPaidInput.removeAttribute('max');
        amountPaidInput.min = '0.01';
        errorDiv.classList.add('hidden');
        calculateBalance();
    } else if (statusSelect.value === 'partial') {
        if (amountPaidInput.value === '' || amountPaidInput.value === '0.00') {
            amountPaidInput.value = '';
        }
        amountPaidInput.removeAttribute('max');
        amountPaidInput.min = '0.01';
        calculateBalance();
    }
}

function validatePaymentForm(event) {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) {
        event.preventDefault();
        alert('Error: Invoice data not loaded. Please try again.');
        return false;
    }

    const amountPaidInput = parseFloat(document.getElementById('amount_paid').value) || 0;
    const maxAllowed = invoiceData.balance;
    const errorDiv = document.getElementById('amount_error');

    // If balance is 0 or less, invoice is already paid - allow 0 only
    if (maxAllowed <= 0) {
        if (amountPaidInput !== 0) {
            errorDiv.textContent = 'Invoice is already fully paid. Amount must be $0.00.';
            errorDiv.classList.remove('hidden');
            event.preventDefault();
            return false;
        }
        return true;
    }

    // Validate: Amount must be greater than 0 when there's a balance
    if (amountPaidInput <= 0) {
        errorDiv.textContent = 'Amount paid must be greater than 0.';
        errorDiv.classList.remove('hidden');
        event.preventDefault();
        return false;
    }

    // Validate: Amount must not exceed the balance
    if (amountPaidInput > maxAllowed) {
        errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowed.toFixed(2) + ').';
        errorDiv.classList.remove('hidden');
        event.preventDefault();
        return false;
    }

    // Additional check: ensure total paid (existing + new) doesn't exceed total amount
    const newTotalPaid = invoiceData.amountPaid + amountPaidInput;
    if (newTotalPaid > invoiceData.totalAmount) {
        const maxAllowedPayment = invoiceData.totalAmount - invoiceData.amountPaid;
        errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowedPayment.toFixed(2) + ').';
        errorDiv.classList.remove('hidden');
        event.preventDefault();
        return false;
    }

    return true;
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.getElementById('paymentForm').reset();
    document.getElementById('amount_error').classList.add('hidden');
    window.currentInvoiceData = null;
}

function viewPaymentHistory(invoiceId) {
    fetch(`/pharmacy/invoices/${invoiceId}/payment-history`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            let html = `
                <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <p class="text-sm text-gray-700">Invoice: <span class="font-bold">${data.invoice_number}</span></p>
                    ${data.invoice_account ? `
                        <p class="text-sm text-gray-700 mt-2">
                            <span class="font-semibold">Account:</span> 
                            <span class="font-bold text-blue-700">${data.invoice_account.name}</span>
                            ${data.invoice_account.number !== 'N/A' ? ` <span class="text-gray-600">(${data.invoice_account.number})</span>` : ''}
                        </p>
                    ` : ''}
                    <div class="grid grid-cols-3 gap-4 mt-3">
                        <div>
                            <p class="text-xs text-gray-600">Total Amount</p>
                            <p class="text-lg font-bold text-blue-600">$${data.grand_total}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-600">Amount Paid</p>
                            <p class="text-lg font-bold text-green-600">$${data.amount_paid}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-600">Balance</p>
                            <p class="text-lg font-bold text-red-600">$${data.balance}</p>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-3">
                    <h4 class="font-bold text-gray-900">Payment Transactions</h4>
            `;
            
            data.payments.forEach((payment, index) => {
                html += `
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                        <div class="flex justify-between items-start mb-2">
                            <span class="text-sm font-bold text-gray-900">Payment #${index + 1}</span>
                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-bold">
                                ${payment.payment_method}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <p class="text-gray-600">Amount Paid:</p>
                                <p class="font-bold text-green-600">$${payment.amount_paid}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Remaining Balance:</p>
                                <p class="font-bold text-red-600">$${payment.remaining_balance}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Date:</p>
                                <p class="font-semibold">${payment.payment_date}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Received By:</p>
                                <p class="font-semibold">${payment.received_by}</p>
                            </div>
                        </div>
                        ${payment.account_name ? `
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <p class="text-gray-600">Account Name:</p>
                                    <p class="font-semibold text-blue-700">${payment.account_name}</p>
                                </div>
                                <div>
                                    <p class="text-gray-600">Account Number:</p>
                                    <p class="font-semibold text-gray-700">${payment.account_number}</p>
                                </div>
                            </div>
                        </div>
                        ` : ''}
                        ${payment.notes ? `<p class="text-xs text-gray-600 mt-2 italic">${payment.notes}</p>` : ''}
                    </div>
                `;
            });
            
            html += '</div>';
            document.getElementById('historyContent').innerHTML = html;
            document.getElementById('historyModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Payment history error:', error);
            alert('Error loading payment history: ' + error.message);
        });
}

function closeHistoryModal() {
    document.getElementById('historyModal').classList.add('hidden');
}

function confirmDelete(invoiceId) {
    if (confirm('⚠️ Are you sure you want to delete this invoice? This action cannot be undone.')) {
        const form = document.getElementById('deleteForm');
        form.action = `/pharmacist/invoice/${invoiceId}`;
        form.submit();
    }
}

// Close modals when clicking outside
document.getElementById('paymentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePaymentModal();
    }
});

document.getElementById('historyModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeHistoryModal();
    }
});
</script>
@endsection
 