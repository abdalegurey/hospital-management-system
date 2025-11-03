@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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
                        <p class="text-xs mt-1 text-purple-100">{{ $monthlyCount}} invoices</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-calendar-alt text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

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
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Pharmacist</th>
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
                                <div class="font-bold text-green-600">${{ number_format($invoice->grand_total, 2) }}</div>
                                @if($invoice->payment_status !== 'unpaid')
                                    <div class="text-xs text-gray-600 mt-1">
                                        Paid: ${{ number_format($invoice->amount_paid, 2) }}
                                    </div>
                                    @if($invoice->balance > 0)
                                        <div class="text-xs text-red-600 font-semibold">
                                            Balance: ${{ number_format($invoice->balance, 2) }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($invoice->payment_status === 'paid')
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-800">
                                        FULLY PAID
                                    </span>
                                @elseif($invoice->payment_status === 'partially_paid')
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-orange-100 text-orange-800">
                                        PARTIALLY PAID
                                    </span>
                                    <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                                        <div class="bg-orange-500 h-2 rounded-full" style="width: {{ $invoice->payment_progress }}%"></div>
                                    </div>
                                @else
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-red-100 text-red-800">
                                        UNPAID
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $invoice->pharmacist->name }}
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
                                    @if($invoice->payment_status !== 'paid')
                                        <button onclick="openPaymentModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', {{ $invoice->grand_total }}, {{ $invoice->amount_paid }}, {{ $invoice->balance }})"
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
                            <td colspan="8" class="px-6 py-12 text-center">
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
            <h3 class="text-2xl font-bold text-gray-900">💰 Make Payment</h3>
            <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>

        <form id="paymentForm" method="POST" action="">
            @csrf
            <input type="hidden" name="invoice_id" id="invoice_id">
            <input type="hidden" id="max_payment" value="0">

            <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <p class="text-sm text-gray-700">Invoice: <span id="modal_invoice_number" class="font-bold"></span></p>
                <p class="text-lg font-bold text-blue-600 mt-2">Total: $<span id="modal_total"></span></p>
                <p class="text-sm text-gray-600 mt-1">Already Paid: $<span id="modal_paid"></span></p>
                <p class="text-xl font-bold text-red-600 mt-2">Balance Due: $<span id="modal_balance"></span></p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount to Pay <span class="text-red-500">*</span></label>
                <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0.01" required
                       oninput="calculateRemaining()"
                       class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                       placeholder="Enter amount">
                <p class="text-xs text-gray-500 mt-1">Maximum: $<span id="max_display"></span></p>
                <p id="remaining_after" class="text-sm font-semibold mt-2"></p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Method --</option>
                    <option value="cash">Cash</option>
                    <option value="card">Credit/Debit Card</option>
                    <option value="mobile">Mobile Payment</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="insurance">Insurance</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Date</label>
                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}"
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
function openPaymentModal(invoiceId, invoiceNumber, total, paid, balance) {
    document.getElementById('invoice_id').value = invoiceId;
    document.getElementById('modal_invoice_number').textContent = invoiceNumber;
    document.getElementById('modal_total').textContent = total.toFixed(2);
    document.getElementById('modal_paid').textContent = paid.toFixed(2);
    document.getElementById('modal_balance').textContent = balance.toFixed(2);
    document.getElementById('max_payment').value = balance;
    document.getElementById('max_display').textContent = balance.toFixed(2);
    document.getElementById('amount_paid').setAttribute('max', balance);
    document.getElementById('amount_paid').value = balance.toFixed(2); // Default to full payment
    calculateRemaining();
    document.getElementById('paymentForm').action = `/pharmacist/invoice/${invoiceId}/pay`;
    document.getElementById('paymentModal').classList.remove('hidden');
}

function calculateRemaining() {
    const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
    const currentBalance = parseFloat(document.getElementById('max_payment').value);
    const remaining = currentBalance - amountPaid;
    
    const remainingEl = document.getElementById('remaining_after');
    if (amountPaid > 0) {
        if (remaining <= 0) {
            remainingEl.textContent = '✅ This will FULLY PAY the invoice!';
            remainingEl.className = 'text-sm font-semibold mt-2 text-green-600';
        } else {
            remainingEl.textContent = `Remaining after payment: $${remaining.toFixed(2)}`;
            remainingEl.className = 'text-sm font-semibold mt-2 text-orange-600';
        }
    } else {
        remainingEl.textContent = '';
    }
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.getElementById('paymentForm').reset();
}

function viewPaymentHistory(invoiceId) {
    fetch(`/pharmacist/invoice/${invoiceId}/payment-history`)
        .then(response => response.json())
        .then(data => {
            let html = `
                <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <p class="text-sm text-gray-700">Invoice: <span class="font-bold">${data.invoice_number}</span></p>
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
                        ${payment.notes ? `<p class="text-xs text-gray-600 mt-2 italic">${payment.notes}</p>` : ''}
                    </div>
                `;
            });
            
            html += '</div>';
            document.getElementById('historyContent').innerHTML = html;
            document.getElementById('historyModal').classList.remove('hidden');
        })
        .catch(error => {
            alert('Error loading payment history');
            console.error(error);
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
