@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Collect Manual Journal Payment</h1>
                <p class="text-gray-600 mt-1">Payment for journal entry {{ $invoice['reference_id'] ?? $journalEntry->entry_number }}</p>
            </div>
            <a href="{{ route(app(\App\Services\ManualJournalInvoiceService::class)->indexRouteForServiceType($returnRoute ?? ($invoice['service_type'] ?? ''))) }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-amber-900 mb-4">Invoice Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-600">Patient</label>
                    <p class="font-bold text-lg">{{ $invoice['patient_name'] ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Service / Income Account</label>
                    <p class="font-bold text-lg">{{ $invoice['service_label'] ?? ($invoice['service_type'] ?? 'Journal Entry') }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Journal #</label>
                    <p class="font-mono font-semibold text-indigo-700">{{ $invoice['reference_id'] ?? $journalEntry->entry_number }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Invoice Date</label>
                    @php
                        $date = $invoice['date'] ?? $journalEntry->accounting_date;
                        $dateLabel = $date instanceof \Carbon\CarbonInterface
                            ? $date->format('M d, Y')
                            : ($date ? \Carbon\Carbon::parse($date)->format('M d, Y') : '—');
                    @endphp
                    <p class="font-semibold">{{ $dateLabel }}</p>
                </div>
            </div>
        </div>

        @php
            $totalAmount = (float) ($invoice['total_amount'] ?? 0);
            $paidAmount = (float) ($invoice['paid_amount'] ?? 0);
            $balanceDue = (float) ($invoice['balance'] ?? 0);
            $existingDiscount = old('discount', 0);
            $calculatedFinalDue = max(0, $balanceDue - (float) $existingDiscount);
            $amountPaidValue = old('amount_paid', $calculatedFinalDue > 0 ? $calculatedFinalDue : $balanceDue);
        @endphp

        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="text-sm text-gray-500">Total</div>
                    <div class="text-2xl font-bold">${{ number_format($totalAmount, 2) }}</div>
                </div>
                <div class="bg-green-50 rounded-lg p-4">
                    <div class="text-sm text-gray-500">Paid</div>
                    <div class="text-2xl font-bold text-green-700">${{ number_format($paidAmount, 2) }}</div>
                </div>
                <div class="bg-red-50 rounded-lg p-4">
                    <div class="text-sm text-gray-500">Balance Due</div>
                    <div class="text-2xl font-bold text-red-600">$<span id="headerBalanceDue">{{ number_format($balanceDue, 2) }}</span></div>
                </div>
            </div>
        </div>

        <form action="{{ route('manual-journal-invoices.process', $journalEntry) }}" method="POST" class="bg-white rounded-lg shadow p-6" id="paymentForm">
            @csrf
            <input type="hidden" name="return" value="{{ $returnRoute ?? ($invoice['service_type'] ?? '') }}">

            <h2 class="text-xl font-bold mb-4 text-green-700">Payment Information</h2>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Discount Amount ($) <span class="text-gray-500">(Optional)</span></label>
                <div class="relative max-w-md">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">$</span>
                    <input type="number" name="discount" id="discount" step="0.01" min="0" max="{{ $balanceDue }}"
                           value="{{ $existingDiscount }}"
                           class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 @error('discount') border-red-500 @enderror"
                           oninput="calculateFinalAmount()">
                </div>
                <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($balanceDue, 2) }}</p>
                @error('discount')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6 bg-gray-50 p-4 rounded-lg max-w-md">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-700">Balance Due:</span>
                    <span class="font-bold">${{ number_format($balanceDue, 2) }}</span>
                </div>
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-700">Discount:</span>
                    <span class="font-bold text-red-600">-$<span id="discountAmount">{{ number_format((float) $existingDiscount, 2) }}</span></span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                    <span class="text-sm font-bold text-gray-900">Amount Due After Discount:</span>
                    <span class="text-lg font-bold text-green-600">$<span id="finalAmountDue">{{ number_format($calculatedFinalDue, 2) }}</span></span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount to Pay <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">$</span>
                        <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0.01"
                               value="{{ $amountPaidValue }}"
                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 @error('amount_paid') border-red-500 @enderror"
                               oninput="validateAmount()"
                               required>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Maximum after discount: $<span id="maxPayLabel">{{ number_format($calculatedFinalDue, 2) }}</span></p>
                    @error('amount_paid')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <div id="amountError" class="text-red-600 text-sm mt-1 hidden"></div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Financial Account <span class="text-red-500">*</span></label>
                    <select name="financial_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        <option value="">Select cash/bank account...</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }}
                                @if($account->account_number) (#{{ $account->account_number }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                    <select name="payment_method" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        @foreach(['cash' => 'Cash', 'card' => 'Card', 'mobile' => 'Mobile Money', 'bank_transfer' => 'Bank Transfer', 'insurance' => 'Insurance', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <input type="text" name="payment_notes" value="{{ old('payment_notes') }}"
                           maxlength="500" placeholder="Optional payment notes..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit"
                        class="px-6 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 shadow">
                    <i class="fas fa-check-circle mr-2"></i>Collect Payment
                </button>
                <a href="{{ route(app(\App\Services\ManualJournalInvoiceService::class)->indexRouteForServiceType($returnRoute ?? ($invoice['service_type'] ?? ''))) }}"
                   class="px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-lg hover:bg-gray-300">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    const balanceDue = {{ $balanceDue }};

    window.addEventListener('DOMContentLoaded', function () {
        calculateFinalAmount();
    });

    function calculateFinalAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalDue = Math.max(0, balanceDue - discount);

        document.getElementById('discountAmount').textContent = discount.toFixed(2);
        document.getElementById('finalAmountDue').textContent = finalDue.toFixed(2);
        document.getElementById('maxPayLabel').textContent = finalDue.toFixed(2);

        const amountInput = document.getElementById('amount_paid');
        const amountPaid = parseFloat(amountInput.value) || 0;
        if (amountPaid > finalDue && finalDue > 0) {
            amountInput.value = finalDue.toFixed(2);
        }

        validateAmount();
    }

    function validateAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalDue = Math.max(0, balanceDue - discount);
        const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const errorDiv = document.getElementById('amountError');

        if (amountPaid > finalDue + 0.009) {
            errorDiv.textContent = `Amount to pay cannot exceed $${finalDue.toFixed(2)} after discount.`;
            errorDiv.classList.remove('hidden');
            return false;
        }

        if (amountPaid <= 0) {
            errorDiv.textContent = 'Payment amount must be greater than zero.';
            errorDiv.classList.remove('hidden');
            return false;
        }

        errorDiv.classList.add('hidden');
        return true;
    }

    document.getElementById('paymentForm').addEventListener('submit', function (e) {
        if (!validateAmount()) {
            e.preventDefault();
        }
    });
</script>
@endsection
