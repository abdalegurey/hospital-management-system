@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{!! session('success') !!}</span>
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
                <h2 class="text-3xl font-bold text-gray-900">🧾 Invoice Sales (Unpaid)</h2>
                <p class="text-gray-600 mt-1">Manage unpaid invoices for hospital patients and credit customers</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.invoice-sale.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    <i class="fas fa-plus mr-2"></i>Create New Invoice Sale
                </a>
                <a href="{{ route('pharmacist.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Total Unpaid</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalUnpaid, 2) }}</p>
                        <p class="text-xs mt-2 text-red-100">{{ $unpaidCount }} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">This Month</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($monthlyUnpaid, 2) }}</p>
                        <p class="text-xs mt-2 text-orange-100">{{ $monthlyCount }} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">Oldest Unpaid</p>
                        <p class="text-2xl font-bold mt-2">{{ $oldestDays }} days</p>
                        <p class="text-xs mt-2 text-purple-100">Needs attention</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-clock text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.invoice-sale') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Customer..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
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

                <div class="flex items-end gap-2 md:col-span-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.invoice-sale') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Reset
                    </a>
                    <button type="button" onclick="exportPDF()" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- Unpaid Invoices Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase" title="Units still on invoice (sold − returns)">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Days Unpaid</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-bold text-blue-600">{{ $invoice->invoice_number }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $invoice->invoice_date->format('M d, Y') }}
                                <div class="text-xs text-gray-500">{{ $invoice->invoice_date->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if($invoice->customer_id && $invoice->customer)
                                    <div class="font-medium text-gray-900">{{ $invoice->customer->name }}</div>
                                    @if($invoice->customer->phone)
                                        <div class="text-xs text-gray-500">{{ $invoice->customer->phone }}</div>
                                    @endif
                                @else
                                    <div class="font-medium text-gray-900">{{ $invoice->customer_name }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $invoice->customer_phone }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                @php
                                    $invoiceItems = is_array($invoice->items) ? $invoice->items : [];
                                    $medicineNames = collect($invoiceItems)
                                        ->pluck('medicine_name')
                                        ->filter()
                                        ->values();
                                @endphp
                                @if($medicineNames->isNotEmpty())
                                    <div class="font-medium">{{ $medicineNames->take(2)->join(', ') }}</div>
                                    @if($medicineNames->count() > 2)
                                        <div class="text-xs text-gray-500">+{{ $medicineNames->count() - 2 }} more</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-800" title="Units remaining after returns">
                                {{ $invoice->netUnitsSold() }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @php
                                    $balanceDue = max(0, (float) $invoice->grand_total - (float) ($invoice->amount_paid ?? 0));
                                @endphp
                                <span class="font-bold text-red-600">${{ number_format($balanceDue, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $daysUnpaid = $invoice->invoice_date->diffInDays(now());
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold 
                                    {{ $daysUnpaid > 30 ? 'bg-red-100 text-red-800' : ($daysUnpaid > 15 ? 'bg-orange-100 text-orange-800' : 'bg-yellow-100 text-yellow-800') }}">
                                    {{ $daysUnpaid }} days
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $invoice])
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @php $invoiceSalePrevDiscounts = $invoice->payments->sum('discount'); @endphp
                                <div class="flex justify-center gap-2">
                                    <a href="{{ route('pharmacist.invoice', $invoice) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('pharmacist.invoice-sale.edit', $invoice) }}" 
                                       class="text-green-600 hover:text-green-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('pharmacist.invoice-pdf', $invoice) }}" 
                                       class="text-red-600 hover:text-red-900" title="PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <button onclick="openPaymentModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', {{ $invoice->grand_total }}, {{ $invoice->amount_paid ?? 0 }}, {{ $invoice->balance ?? $invoice->grand_total }}, {{ $invoiceSalePrevDiscounts }})"
                                           class="text-purple-600 hover:text-purple-900" title="Make Payment">
                                       <i class="fas fa-money-bill-wave"></i>
                                   </button>
                                    <a href="{{ route('pharmacist.invoice.return', $invoice->id) }}"
                                            class="text-orange-600 hover:text-orange-900" title="Process Return">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-check-circle text-6xl text-green-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg">No unpaid invoices</p>
                                    <p class="text-gray-400 text-sm mt-2">All invoices are paid or no invoices exist</p>
                                    <a href="{{ route('pharmacist.invoice-sale.create') }}" class="mt-4 px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                        <i class="fas fa-plus mr-2"></i>Create New Invoice
                                    </a>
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
                       class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                       placeholder="0.00" oninput="calculateBalance()">
                <p class="text-xs text-gray-500 mt-1">Enter discount amount (optional)</p>
                <div id="discount_error" class="hidden text-red-600 text-xs mt-1"></div>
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
                <button type="submit" id="invoice-payment-submit-btn"
                        class="flex-1 px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-check mr-2"></i>Confirm Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
function computePharmacyPaymentTerms(invoiceData, discountRaw, amountPaidNumeric) {
    const d = invoiceData || {};
    const discount = Math.max(0, parseFloat(discountRaw) || 0);
    const amtNow = typeof amountPaidNumeric === 'number' && Number.isFinite(amountPaidNumeric)
        ? Math.max(0, amountPaidNumeric)
        : 0;

    const balance = typeof d.balance === 'number' ? d.balance : parseFloat(d.balance) || 0;
    const totalAmt = typeof d.totalAmount === 'number' ? d.totalAmount : parseFloat(d.totalAmount) || 0;
    const paidSoFar = typeof d.amountPaid === 'number' ? d.amountPaid : parseFloat(d.amountPaid) || 0;
    const prevDisc = parseFloat(d.totalPreviousDiscounts) || 0;

    const clippedDiscountFromBalance = Math.min(discount, Math.max(0, balance));
    const balanceAfterDiscount = Math.max(0, balance - clippedDiscountFromBalance);
    const totalDiscountsAfter = prevDisc + discount;
    const totalDueAfterDiscounts = Math.max(0, totalAmt - totalDiscountsAfter);
    const maxByInvoiceCap = Math.max(0, totalDueAfterDiscounts - paidSoFar);
    const maxAllowedThisPayment = Math.min(balanceAfterDiscount, maxByInvoiceCap);

    let remainingDisplay = Math.max(0, balanceAfterDiscount - amtNow);
    if (amtNow > balanceAfterDiscount + 1e-9 && balanceAfterDiscount > 1e-9) {
        remainingDisplay = balanceAfterDiscount;
    }

    return {
        discount,
        amountPaidNow: amtNow,
        discountExceedsBalance: discount > balance + 1e-9,
        totalDiscountsExceedGrand: totalDiscountsAfter > totalAmt + 1e-9,
        maxAllowedGrandDiscount: Math.max(0, totalAmt - prevDisc),
        balanceAfterDiscount,
        maxAllowedThisPayment,
        remainingDisplay,
        totalDueAfterDiscounts,
    };
}

function openPaymentModal(invoiceId, invoiceNumber, totalAmount, amountPaid = 0, balance = null, totalPreviousDiscounts = 0) {
    totalAmount = parseFloat(totalAmount);
    amountPaid = parseFloat(amountPaid) || 0;

    if (balance === null || balance <= 0) {
        balance = totalAmount - amountPaid;
    } else {
        balance = parseFloat(balance);
        balance = totalAmount - amountPaid;
    }

    balance = Math.max(0, balance);

    window.currentInvoiceData = {
        totalAmount: totalAmount,
        amountPaid: amountPaid,
        balance: balance,
        totalPreviousDiscounts: parseFloat(totalPreviousDiscounts) || 0,
    };

    document.getElementById('modal_invoice_number').textContent = invoiceNumber;
    document.getElementById('modal_total_amount').textContent = totalAmount.toFixed(2);
    document.getElementById('modal_amount_paid').textContent = amountPaid.toFixed(2);
    document.getElementById('modal_balance').textContent = balance.toFixed(2);

    const amountPaidInput = document.getElementById('amount_paid');
    const discountInput = document.getElementById('discount');
    amountPaidInput.value = '';
    discountInput.value = '0.00';
    amountPaidInput.removeAttribute('readonly');
    amountPaidInput.removeAttribute('max');

    if (balance > 0) {
        amountPaidInput.min = '0.01';
        amountPaidInput.placeholder = 'Enter amount (Max: $' + balance.toFixed(2) + ')';
    } else {
        amountPaidInput.min = '0';
        amountPaidInput.value = '0.00';
        amountPaidInput.placeholder = '0.00 (Invoice fully paid)';
    }

    document.getElementById('remaining_balance').value = '$' + Math.max(0, balance).toFixed(2);

    const statusSelect = document.getElementById('payment_status');
    statusSelect.disabled = false;
    if (balance <= 0) {
        statusSelect.value = 'paid';
    } else if (amountPaid > 0) {
        statusSelect.value = 'partial';
    } else {
        statusSelect.value = 'unpaid';
    }

    document.getElementById('amount_error').classList.add('hidden');
    const discountErr = document.getElementById('discount_error');
    if (discountErr) discountErr.classList.add('hidden');

    document.getElementById('paymentForm').action = `/pharmacy/invoices/${invoiceId}/payment`;
    document.getElementById('paymentModal').classList.remove('hidden');
    updateInvoicePaymentSubmitState();
}

function getInvoicePaymentValidation() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) {
        return { valid: false, message: 'Invoice data not loaded.' };
    }

    const discountRaw = document.getElementById('discount').value;
    const paidTrim = document.getElementById('amount_paid').value.trim();
    let paidParsed = paidTrim === '' ? null : parseFloat(paidTrim);
    if (paidParsed !== null && !Number.isFinite(paidParsed)) {
        return { valid: false, message: 'Enter a valid payment amount.' };
    }

    const terms = computePharmacyPaymentTerms(
        invoiceData,
        discountRaw,
        paidParsed === null ? 0 : paidParsed
    );

    if (terms.discountExceedsBalance) {
        return {
            valid: false,
            message: 'Discount cannot exceed outstanding balance ($' + invoiceData.balance.toFixed(2) + ').',
        };
    }
    if (terms.totalDiscountsExceedGrand) {
        return {
            valid: false,
            message: 'Total discounts cannot exceed invoice total. Max additional discount: $' + terms.maxAllowedGrandDiscount.toFixed(2) + '.',
        };
    }

    const maxAllowed = terms.maxAllowedThisPayment;

    if (maxAllowed <= 0 || invoiceData.balance <= 0) {
        if (paidParsed !== null && Number.isFinite(paidParsed) && paidParsed !== 0) {
            return {
                valid: false,
                message: 'Invoice is already fully paid or no payment is due. Amount must be $0.00.',
            };
        }
        return { valid: true, message: '' };
    }

    if (paidParsed === null || paidTrim === '') {
        return { valid: false, message: 'Enter the payment amount.' };
    }
    if (paidParsed <= 0) {
        return { valid: false, message: 'Amount paid must be greater than 0.' };
    }
    if (paidParsed > maxAllowed + 1e-9) {
        return {
            valid: false,
            message: 'Amount paid cannot exceed the balance after discount ($' + maxAllowed.toFixed(2) + ').',
        };
    }

    return { valid: true, message: '' };
}

function updateInvoicePaymentSubmitState() {
    const btn = document.getElementById('invoice-payment-submit-btn');
    if (!btn) {
        return;
    }

    const validation = getInvoicePaymentValidation();
    btn.disabled = !validation.valid;
    btn.title = validation.valid ? '' : (validation.message || 'Fix errors before confirming payment');
}

function calculateBalance() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;

    const discountRaw = document.getElementById('discount').value;
    const paidTrim = document.getElementById('amount_paid').value.trim();
    let paidParsed = paidTrim === '' ? null : parseFloat(paidTrim);
    if (paidParsed !== null && !Number.isFinite(paidParsed)) {
        paidParsed = NaN;
    }
    const terms = computePharmacyPaymentTerms(
        invoiceData,
        discountRaw,
        paidParsed === null ? 0 : (Number.isFinite(paidParsed) ? paidParsed : 0)
    );

    const errorDiv = document.getElementById('amount_error');
    const discountErrorEl = document.getElementById('discount_error');
    const discountBlocked = !!(discountErrorEl && (terms.discountExceedsBalance || terms.totalDiscountsExceedGrand));

    if (discountErrorEl) {
        if (terms.discountExceedsBalance) {
            discountErrorEl.textContent = 'Discount cannot exceed outstanding balance ($' + invoiceData.balance.toFixed(2) + ').';
            discountErrorEl.classList.remove('hidden');
        } else if (terms.totalDiscountsExceedGrand) {
            discountErrorEl.textContent = 'Total discounts cannot exceed invoice total. Max additional discount: $' + terms.maxAllowedGrandDiscount.toFixed(2) + '.';
            discountErrorEl.classList.remove('hidden');
        } else {
            discountErrorEl.classList.add('hidden');
        }
    }

    const maxAllowed = terms.maxAllowedThisPayment;

    if (discountBlocked) {
        errorDiv.classList.add('hidden');
    } else if ((maxAllowed <= 0 || invoiceData.balance <= 0) && paidParsed !== null && Number.isFinite(paidParsed) && paidParsed !== 0) {
        errorDiv.textContent = 'Invoice is already fully paid or no payment is due. Amount must be $0.00.';
        errorDiv.classList.remove('hidden');
    } else if (!discountBlocked && invoiceData.balance > 0 && maxAllowed > 0) {
        if (paidParsed !== null && Number.isFinite(paidParsed) && paidParsed <= 0) {
            errorDiv.textContent = 'Amount paid must be greater than 0.';
            errorDiv.classList.remove('hidden');
        } else if (paidParsed !== null && Number.isFinite(paidParsed) && paidParsed > maxAllowed + 1e-9) {
            errorDiv.textContent = 'Amount paid cannot exceed the balance after discount ($' + maxAllowed.toFixed(2) + ').';
            errorDiv.classList.remove('hidden');
        } else {
            errorDiv.classList.add('hidden');
        }
    } else {
        errorDiv.classList.add('hidden');
    }

    document.getElementById('remaining_balance').value = '$' + terms.remainingDisplay.toFixed(2);

    const paidForStatus = Number.isFinite(paidParsed) ? paidParsed : 0;
    const overPay = Number.isFinite(paidParsed) && paidParsed > maxAllowed + 1e-9;
    const invalidDiscount = !!(terms.discountExceedsBalance || terms.totalDiscountsExceedGrand);
    const settledAfterPaid = paidForStatus > 0 && !(overPay || invalidDiscount) &&
        paidForStatus + 1e-9 >= terms.balanceAfterDiscount;

    const statusSelect = document.getElementById('payment_status');
    statusSelect.disabled = false;
    if (settledAfterPaid) {
        statusSelect.value = 'paid';
    } else if (!invalidDiscount && paidForStatus > 0 && paidForStatus <= maxAllowed + 1e-9) {
        statusSelect.value = 'partial';
    } else if (paidTrim === '' || !Number.isFinite(paidParsed) || paidForStatus <= 0) {
        statusSelect.value = 'unpaid';
    }

    if (statusSelect.value === 'paid' && !invalidDiscount && terms.maxAllowedThisPayment > 0.01) {
        const cap = terms.maxAllowedThisPayment;
        const apEl = document.getElementById('amount_paid');
        const pv = parseFloat(apEl.value.trim());
        if (!Number.isFinite(pv) || pv > cap + 1e-9) {
            apEl.value = cap.toFixed(2);
            calculateBalance();
            return;
        }
    }

    updateInvoicePaymentSubmitState();
}

function validateAmountOnBlur() {
    calculateBalance();
}

function updatePaymentStatus() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;

    const statusSelect = document.getElementById('payment_status');
    const amountPaidInput = document.getElementById('amount_paid');
    const errorDiv = document.getElementById('amount_error');

    statusSelect.disabled = false;
    amountPaidInput.removeAttribute('readonly');

    if (statusSelect.value === 'paid') {
        const discountRaw = document.getElementById('discount').value;
        const terms = computePharmacyPaymentTerms(invoiceData, discountRaw, 0);
        const cap = terms.maxAllowedThisPayment;

        if (cap > 0.01) {
            amountPaidInput.value = cap.toFixed(2);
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
    const submitBtn = document.getElementById('invoice-payment-submit-btn');
    if (submitBtn && submitBtn.disabled) {
        event.preventDefault();
        return false;
    }

    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) {
        event.preventDefault();
        alert('Error: Invoice data not loaded. Please try again.');
        return false;
    }

    const discountRaw = document.getElementById('discount').value;
    const amountPaidInput = parseFloat(document.getElementById('amount_paid').value) || 0;
    const terms = computePharmacyPaymentTerms(invoiceData, discountRaw, amountPaidInput);
    const errorDiv = document.getElementById('amount_error');
    const discountErrorEl = document.getElementById('discount_error');

    if (terms.discountExceedsBalance && discountErrorEl) {
        discountErrorEl.textContent = 'Discount cannot exceed outstanding balance ($' + invoiceData.balance.toFixed(2) + ').';
        discountErrorEl.classList.remove('hidden');
        event.preventDefault();
        return false;
    }
    if (terms.totalDiscountsExceedGrand && discountErrorEl) {
        discountErrorEl.textContent = 'Total discounts cannot exceed invoice total. Max additional discount: $' + terms.maxAllowedGrandDiscount.toFixed(2) + '.';
        discountErrorEl.classList.remove('hidden');
        event.preventDefault();
        return false;
    }

    const maxAllowed = terms.maxAllowedThisPayment;

    if (maxAllowed <= 0 || invoiceData.balance <= 0) {
        if (amountPaidInput !== 0) {
            errorDiv.textContent = 'Invoice is already fully paid. Amount must be $0.00.';
            errorDiv.classList.remove('hidden');
            event.preventDefault();
            return false;
        }
        return true;
    }

    if (amountPaidInput <= 0) {
        errorDiv.textContent = 'Amount paid must be greater than 0.';
        errorDiv.classList.remove('hidden');
        event.preventDefault();
        return false;
    }

    if (amountPaidInput > maxAllowed + 1e-9) {
        errorDiv.textContent = 'Amount paid cannot exceed the balance after discount ($' + maxAllowed.toFixed(2) + ').';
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
    const discountErrEl = document.getElementById('discount_error');
    if (discountErrEl) discountErrEl.classList.add('hidden');
    const submitBtn = document.getElementById('invoice-payment-submit-btn');
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.title = '';
    }
    window.currentInvoiceData = null;
}

function confirmDelete(invoiceId) {
    if (confirm('⚠️ Are you sure you want to delete this invoice? This action cannot be undone.')) {
        const form = document.getElementById('deleteForm');
        form.action = `/pharmacist/invoice/${invoiceId}`;
        form.submit();
    }
}

function exportPDF() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = `{{ route('pharmacist.invoice-sale.pdf') }}?${params.toString()}`;
}

// Close modal on outside click
document.getElementById('paymentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePaymentModal();
    }
});

// Return Modal Functions
function openReturnModal(invoiceId, invoiceNumber) {
    document.getElementById('returnInvoiceId').value = invoiceId;
    document.getElementById('returnInvoiceNumber').textContent = invoiceNumber;
    document.getElementById('returnModal').classList.remove('hidden');
    document.getElementById('returnError').classList.add('hidden');
    document.getElementById('returnError').textContent = '';
    
    // Show loading state
    document.getElementById('returnItemsContainer').innerHTML = `
        <div class="text-center py-8 text-gray-500">
            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
            <p>Loading invoice items...</p>
        </div>
    `;
    
    // Load invoice items
    fetch(`/pharmacy/invoice/${invoiceId}/items`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                displayInvoiceItems(data.items);
            } else {
                showReturnError(data.message || 'Failed to load invoice items');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showReturnError('Error loading invoice items: ' + error.message);
        });
}

function showReturnError(message) {
    const errorDiv = document.getElementById('returnError');
    const errorText = document.getElementById('returnErrorText');
    errorText.textContent = message;
    errorDiv.classList.remove('hidden');
    
    const container = document.getElementById('returnItemsContainer');
    container.innerHTML = `
        <div class="text-center py-8 text-red-500">
            <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
            <p>${message}</p>
        </div>
    `;
}

function validateReturnForm(event) {
    console.log('🔍 validateReturnForm called');
    
    // Check if at least one item is selected
    const checkboxes = document.querySelectorAll('input[name*="[selected]"]:checked');
    console.log('✅ Checked boxes found:', checkboxes.length);
    
    if (checkboxes.length === 0) {
        event.preventDefault();
        const errorMsg = '⚠️ Please CHECK the checkbox "Return this item" first!';
        showReturnError(errorMsg);
        alert(errorMsg); // Also show browser alert for visibility
        console.error('❌ No items selected');
        
        // Highlight the checkbox area
        const checkboxInputs = document.querySelectorAll('input[name*="[selected]"]');
        checkboxInputs.forEach(cb => {
            cb.parentElement.style.backgroundColor = '#fee';
            cb.parentElement.style.padding = '8px';
            cb.parentElement.style.borderRadius = '4px';
            setTimeout(() => {
                cb.parentElement.style.backgroundColor = '';
                cb.parentElement.style.padding = '';
            }, 3000);
        });
        
        return false;
    }
    
    // Validate quantities for selected items
    for (let checkbox of checkboxes) {
        const itemId = checkbox.name.match(/\[(\d+)\]/)[1];
        const quantityInput = document.getElementById('quantity_' + itemId);
        const quantity = parseInt(quantityInput.value);
        const max = parseInt(quantityInput.max);
        
        console.log(`Validating item ${itemId}: quantity=${quantity}, max=${max}`);
        
        if (quantity < 1) {
            event.preventDefault();
            const errorMsg = 'Return quantity must be at least 1.';
            showReturnError(errorMsg);
            alert(errorMsg);
            quantityInput.focus();
            console.error('❌ Quantity < 1');
            return false;
        }
        
        if (quantity > max) {
            event.preventDefault();
            const errorMsg = `Return quantity cannot exceed ${max} for this item.`;
            showReturnError(errorMsg);
            alert(errorMsg);
            quantityInput.focus();
            console.error('❌ Quantity > max');
            return false;
        }
    }
    
    // Confirm before processing
    const itemCount = checkboxes.length;
    const totalQty = Array.from(checkboxes).reduce((sum, cb) => {
        const itemId = cb.name.match(/\[(\d+)\]/)[1];
        const qty = parseInt(document.getElementById('quantity_' + itemId).value);
        return sum + qty;
    }, 0);
    
    console.log(`✅ Validation passed. Items: ${itemCount}, Total qty: ${totalQty}`);
    
    const confirmed = confirm(`Process return for ${itemCount} item(s) with total ${totalQty} units?`);
    console.log('User confirmation:', confirmed);
    
    if (!confirmed) {
        event.preventDefault();
        console.log('❌ User cancelled');
        return false;
    }
    
    // Show loading state on submit button
    const submitBtn = event.target.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
        console.log('✅ Submit button disabled, showing loading state');
    }
    
    console.log('✅ Form will submit now');
    
    // FORCE form submission - don't rely on return true
    setTimeout(() => {
        console.log('🚀 Submitting form...');
        event.target.submit();
    }, 100);
    
    return false; // Prevent default, use manual submit instead
}

function displayInvoiceItems(items) {
    const container = document.getElementById('returnItemsContainer');
    container.innerHTML = '';
    
    if (items.length === 0) {
        container.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-info-circle text-2xl mb-2"></i><p>No items available for return. All items may have been fully returned.</p></div>';
        return;
    }
    
    // Add helpful instruction at the top
    const instructionDiv = document.createElement('div');
    instructionDiv.className = 'bg-yellow-50 border-l-4 border-yellow-500 p-3 mb-3';
    instructionDiv.innerHTML = `
        <p class="text-sm text-yellow-800">
            <i class="fas fa-hand-pointer mr-2"></i>
            <strong>Important:</strong> You must CHECK the box "☐ Return this item" to select items for return!
        </p>
    `;
    container.appendChild(instructionDiv);
    
    items.forEach((item, index) => {
        const div = document.createElement('div');
        div.className = 'border-2 border-gray-300 rounded-lg p-4 bg-white hover:border-orange-500 transition';
        div.innerHTML = `
            <div class="flex items-start justify-between mb-3">
                <div class="flex-1">
                    <h4 class="font-semibold text-gray-900 text-lg">${item.medicine_name}</h4>
                    <p class="text-sm text-gray-600 mt-1">
                        <span class="inline-block mr-3">💊 Available: <strong>${item.quantity}</strong> units</span>
                        <span class="inline-block">💵 Price: <strong>$${parseFloat(item.unit_price).toFixed(2)}</strong> per unit</span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold text-gray-900">Total: $${parseFloat(item.total).toFixed(2)}</p>
                    ${item.returned_quantity > 0 ? '<p class="text-xs text-red-600">Previously returned: ' + item.returned_quantity + '</p>' : ''}
                </div>
            </div>
            <div class="flex gap-4 items-center bg-gradient-to-r from-orange-50 to-yellow-50 p-4 rounded-lg border-2 border-orange-300">
                <label class="flex items-center cursor-pointer bg-white px-4 py-3 rounded-lg shadow hover:shadow-md transition border-2 border-orange-400">
                    <input type="checkbox" name="return_items[${item.id}][selected]" value="1" 
                           onchange="toggleReturnQuantity(this, ${item.id}, ${item.quantity})"
                           class="mr-3 h-6 w-6 text-orange-600 rounded focus:ring-orange-500 cursor-pointer">
                    <span class="text-base font-bold text-gray-800">☑ Return this item</span>
                </label>
                <div class="flex items-center gap-2 flex-1">
                    <label for="quantity_${item.id}" class="text-sm font-medium text-gray-700 whitespace-nowrap">
                        Return Quantity:
                    </label>
                    <input type="number" name="return_items[${item.id}][quantity]" 
                           min="1" max="${item.quantity}" value="${item.quantity}"
                           disabled id="quantity_${item.id}"
                           class="flex-1 px-3 py-2 border-2 border-gray-300 rounded-md text-base font-medium disabled:bg-gray-100 disabled:text-gray-500 enabled:border-orange-500 enabled:ring-2 enabled:ring-orange-200 enabled:bg-white">
                    <span class="text-xs text-gray-500 whitespace-nowrap">max: ${item.quantity}</span>
                </div>
                <input type="hidden" name="return_items[${item.id}][sale_id]" value="${item.id}">
            </div>
        `;
        container.appendChild(div);
    });
}

function toggleReturnQuantity(checkbox, itemId, maxQty) {
    const quantityInput = document.getElementById('quantity_' + itemId);
    quantityInput.disabled = !checkbox.checked;
    if (checkbox.checked) {
        quantityInput.focus();
        quantityInput.select();
    } else {
        quantityInput.value = maxQty;
    }
}

function closeReturnModal() {
    document.getElementById('returnModal').classList.add('hidden');
    document.getElementById('returnForm').reset();
    document.getElementById('returnItemsContainer').innerHTML = '';
}

// Close return modal on outside click
document.getElementById('returnModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeReturnModal();
    }
});
</script>

<!-- Return Modal -->
<div id="returnModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">
                <i class="fas fa-undo text-orange-600 mr-2"></i>Process Invoice Return
            </h3>
            <button onclick="closeReturnModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <div class="mb-4 bg-blue-50 border-l-4 border-blue-500 p-4">
            <p class="text-sm text-blue-700">
                <i class="fas fa-info-circle mr-2"></i>
                <strong>Invoice:</strong> <span id="returnInvoiceNumber"></span>
            </p>
            <p class="text-xs text-blue-600 mt-1">
                Returns will update: Inventory (+), Accounts Receivable (-), Revenue (-), Cost of Sales (-)
            </p>
        </div>
        
        <div id="returnError" class="hidden mb-4 bg-red-50 border-l-4 border-red-500 p-4">
            <p class="text-sm text-red-700">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <span id="returnErrorText"></span>
            </p>
        </div>
        
        <form id="returnForm" method="POST" action="{{ route('pharmacist.invoice.return.process') }}" onsubmit="return validateReturnForm(event)">
            @csrf
            <input type="hidden" name="invoice_id" id="returnInvoiceId">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Items to Return:</label>
                <div id="returnItemsContainer" class="space-y-3 max-h-96 overflow-y-auto">
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                        <p>Loading invoice items...</p>
                    </div>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Reason for Return <span class="text-red-500">*</span></label>
                <textarea name="reason" required rows="3" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500"
                          placeholder="e.g., Wrong medication, Damaged product, Customer request..."></textarea>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Additional Notes</label>
                <textarea name="notes" rows="2" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500"
                          placeholder="Optional additional information..."></textarea>
            </div>
            
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeReturnModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-orange-600 text-white rounded hover:bg-orange-700">
                    <i class="fas fa-undo mr-2"></i>Process Return
                </button>
            </div>
        </form>
    </div>
</div>
@endsection





