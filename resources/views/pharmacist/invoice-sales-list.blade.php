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
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Days Unpaid</th>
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
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <span class="font-bold text-red-600">${{ number_format($invoice->grand_total, 2) }}</span>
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
                            <td class="px-6 py-4 whitespace-nowrap text-center">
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
                                                       <button onclick="openPaymentModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', {{ $invoice->grand_total }}, {{ $invoice->amount_paid ?? 0 }}, {{ $invoice->balance ?? $invoice->grand_total }})"
                           class="text-purple-600 hover:text-purple-900" title="Make Payment">
                       <i class="fas fa-money-bill-wave"></i>
                   </button>
                                    <button onclick="confirmDelete({{ $invoice->id }})"
                                            class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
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

<!-- Delete Form -->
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
    amountPaidInput.value = '';
    
    // Always allow editing - remove readonly if it exists
    amountPaidInput.removeAttribute('readonly');
    
    // Remove max attribute to allow users to type freely
    // Validation will be done on blur and form submission instead
    amountPaidInput.removeAttribute('max');
    
    // Set min based on balance
    if (balance > 0) {
        amountPaidInput.min = '0.01';
        amountPaidInput.placeholder = 'Enter amount (Max: $' + balance.toFixed(2) + ')';
    } else {
        // Balance is 0 or negative - allow 0.00 only
        amountPaidInput.min = '0';
        amountPaidInput.value = '0.00';
        amountPaidInput.placeholder = '0.00 (Invoice fully paid)';
    }
    
    document.getElementById('remaining_balance').value = '$' + Math.max(0, balance).toFixed(2);
    
    // Set payment status based on current balance
    const statusSelect = document.getElementById('payment_status');
    if (balance <= 0) {
        statusSelect.value = 'paid';
        statusSelect.disabled = false; // Allow changing status
    } else if (amountPaid > 0) {
        statusSelect.value = 'partial';
        statusSelect.disabled = false;
    } else {
        statusSelect.value = 'unpaid';
        statusSelect.disabled = false;
    }
    
    // Hide error message
    document.getElementById('amount_error').classList.add('hidden');
    
    document.getElementById('paymentForm').action = `/pharmacy/invoices/${invoiceId}/payment`;
    document.getElementById('paymentModal').classList.remove('hidden');
}

function calculateBalance() {
    const invoiceData = window.currentInvoiceData;
    if (!invoiceData) return;
    
    const amountPaidInput = parseFloat(document.getElementById('amount_paid').value) || 0;                                                                      
    const maxAllowed = invoiceData.balance;
    const errorDiv = document.getElementById('amount_error');

    // During typing, only show errors but don't auto-correct values
    // This allows users to type freely without interruption
    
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
            errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowed.toFixed(2) + ').';
            errorDiv.classList.remove('hidden');
        } else {
            // Additional check: ensure total paid (existing + new) doesn't exceed total amount
            const newTotalPaid = invoiceData.amountPaid + amountPaidInput;
            if (newTotalPaid > invoiceData.totalAmount) {
                const maxAllowedPayment = invoiceData.totalAmount - invoiceData.amountPaid;
                errorDiv.textContent = 'Amount paid cannot exceed the total amount due ($' + maxAllowedPayment.toFixed(2) + ').';
                errorDiv.classList.remove('hidden');
            } else {
                // Clear error if valid
                errorDiv.classList.add('hidden');
            }
        }
    }

    // Always update the display (remaining balance and payment status)
    // This provides real-time feedback without blocking input
    const newAmountPaid = invoiceData.amountPaid + Math.max(0, amountPaidInput);
    const currentBalance = Math.max(0, invoiceData.totalAmount - newAmountPaid);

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
    // This function is called when the user finishes typing (on blur)
    // It will auto-correct the value if it exceeds the maximum allowed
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

    // Always allow editing - remove readonly if it exists
    amountPaidInput.removeAttribute('readonly');

    if (statusSelect.value === 'paid') {
        // Set amount paid to full balance
        const fullBalance = invoiceData.balance;
        if (fullBalance > 0.01) {
            amountPaidInput.value = fullBalance.toFixed(2);
            // Remove max restriction to allow typing freely
            amountPaidInput.removeAttribute('max');
            amountPaidInput.min = '0.01';
            errorDiv.classList.add('hidden');
            calculateBalance();
        } else {
            // Balance is 0 or less
            amountPaidInput.value = '0.00';
            amountPaidInput.removeAttribute('max');
            amountPaidInput.min = '0';
            errorDiv.classList.add('hidden');
            calculateBalance();
        }
    } else if (statusSelect.value === 'unpaid') {
        // Reset to empty
        amountPaidInput.value = '';
        // Remove max restriction to allow typing freely
        amountPaidInput.removeAttribute('max');
        amountPaidInput.min = '0.01';
        errorDiv.classList.add('hidden');
        calculateBalance();
    } else if (statusSelect.value === 'partial') {
        // Allow user to enter partial amount
        if (amountPaidInput.value === '' || amountPaidInput.value === '0.00') { 
            amountPaidInput.value = '';
        }
        // Remove max restriction to allow typing freely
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

function confirmDelete(invoiceId) {
    if (confirm('⚠️ Are you sure you want to delete this invoice? This action cannot be undone.')) {
        const form = document.getElementById('deleteForm');
        form.action = `/pharmacist/invoice/${invoiceId}`;
        form.submit();
    }
}

function exportPDF() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = `/pharmacist/invoice-sale/pdf?${params.toString()}`;
}

// Close modal on outside click
document.getElementById('paymentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePaymentModal();
    }
});
</script>
@endsection





