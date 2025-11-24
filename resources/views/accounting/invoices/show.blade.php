@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📄 Invoice Details</h1>
                <p class="text-gray-600 mt-1">Invoice #{{ $invoice->invoice_number ?? 'INV-' . $invoice->id }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.invoices.pdf', $invoice) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Download PDF
                </a>
                <a href="{{ route('accounting.invoices.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Invoices
                </a>
            </div>
        </div>

        @if(isset($validationErrors) && count($validationErrors) > 0)
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-yellow-700">
                        <strong>Warning:</strong> The following validation issues were found:
                    </p>
                    <ul class="list-disc list-inside text-sm text-yellow-700 mt-2">
                        @foreach($validationErrors as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <!-- Invoice Information -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <!-- Patient Information -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Patient Information</h2>
                <div class="space-y-2">
                    <div>
                        <span class="text-sm font-medium text-gray-500">Name:</span>
                        <span class="ml-2 font-semibold">{{ $invoice->patient->first_name ?? 'N/A' }} {{ $invoice->patient->last_name ?? '' }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Phone:</span>
                        <span class="ml-2">{{ $invoice->patient->phone ?? 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Email:</span>
                        <span class="ml-2">{{ $invoice->patient->email ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <!-- Invoice Status -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Invoice Status</h2>
                <div class="space-y-3">
                    <div>
                        <span class="text-sm font-medium text-gray-500">Status:</span>
                        @php
                            $statusColors = [
                                'Paid' => 'bg-green-100 text-green-800',
                                'Unpaid' => 'bg-red-100 text-red-800',
                                'Partially Paid' => 'bg-yellow-100 text-yellow-800',
                                'Cancelled' => 'bg-gray-100 text-gray-800',
                            ];
                        @endphp
                        <span class="ml-2 px-3 py-1 rounded text-sm font-bold {{ $statusColors[$invoice->status] ?? 'bg-gray-100' }}">
                            {{ $invoice->status }}
                        </span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Invoice Date:</span>
                        <span class="ml-2">{{ $invoice->issued_at ? $invoice->issued_at->format('M d, Y') : $invoice->created_at->format('M d, Y') }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Due Date:</span>
                        <span class="ml-2">{{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Financial Summary</h2>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-sm font-medium text-gray-500">Total Amount:</span>
                        <span class="font-bold">${{ number_format($invoice->total_amount ?? $invoice->final_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-green-600">
                        <span class="text-sm font-medium">Amount Paid:</span>
                        <span class="font-bold">${{ number_format($invoice->amount_paid ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-red-600 border-t pt-2">
                        <span class="text-sm font-bold">Remaining Balance:</span>
                        <span class="font-bold">${{ number_format($invoice->remaining_balance ?? ($invoice->total_amount ?? $invoice->final_amount ?? 0) - ($invoice->amount_paid ?? 0), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Invoice Items</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoice->items ?? [] as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">{{ $item->description ?? $item->item_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-right">{{ $item->quantity ?? 1 }}</td>
                            <td class="px-6 py-4 text-right">${{ number_format($item->unit_price ?? $item->price ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-semibold">${{ number_format($item->total ?? ($item->unit_price ?? $item->price ?? 0) * ($item->quantity ?? 1), 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No items found</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right font-bold">Total:</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($invoice->total_amount ?? $invoice->final_amount ?? 0, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Payment History -->
        @if($invoice->payments && $invoice->payments->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Payment History</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Receipt #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Method</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Processed By</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($invoice->payments as $payment)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">{{ $payment->payment_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-sm font-medium">{{ $payment->receipt_number ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm">{{ $payment->payment_method }}</td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-green-600">${{ number_format($payment->amount, 2) }}</td>
                            <td class="px-6 py-4 text-sm">{{ $payment->processedBy->name ?? 'System' }}</td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('accounting.receipts.pdf', $payment) }}" class="text-red-600 hover:text-red-800" title="Download Receipt">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Add Payment Form (if unpaid or partially paid) -->
        @if(in_array($invoice->status, ['Unpaid', 'Partially Paid']))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Add Payment</h2>
            <form method="POST" action="{{ route('accounting.invoices.add-payment', $invoice) }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Amount *</label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $invoice->remaining_balance ?? $invoice->total_amount ?? 0 }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <p class="text-xs text-gray-500 mt-1">Max: ${{ number_format($invoice->remaining_balance ?? $invoice->total_amount ?? 0, 2) }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method *</label>
                        <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Cash">Cash</option>
                            <option value="Card">Card</option>
                            <option value="Insurance">Insurance</option>
                            <option value="Check">Check</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Reference Number</label>
                        <input type="text" name="reference_number" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <input type="text" name="notes" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-money-bill mr-2"></i>Record Payment
                    </button>
                </div>
            </form>
        </div>
        @endif

        <!-- Update Status Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Update Invoice Status</h2>
            <form method="POST" action="{{ route('accounting.invoices.update-status', $invoice) }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Unpaid" @selected($invoice->status === 'Unpaid')>Unpaid</option>
                            <option value="Partially Paid" @selected($invoice->status === 'Partially Paid')>Partially Paid</option>
                            <option value="Paid" @selected($invoice->status === 'Paid')>Paid</option>
                            <option value="Cancelled" @selected($invoice->status === 'Cancelled')>Cancelled</option>
                        </select>
                    </div>
                    <div id="cancellation_reason_div" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cancellation Reason *</label>
                        <input type="text" name="cancellation_reason" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Update Status
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusSelect = document.querySelector('select[name="status"]');
    const reasonDiv = document.getElementById('cancellation_reason_div');
    
    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            if (this.value === 'Cancelled') {
                reasonDiv.style.display = 'block';
                reasonDiv.querySelector('input').required = true;
            } else {
                reasonDiv.style.display = 'none';
                reasonDiv.querySelector('input').required = false;
            }
        });
    }
});
</script>
@endsection




