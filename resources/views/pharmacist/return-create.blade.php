@extends('layouts.app')

@section('content')
@php
    $currency = '$';
@endphp
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🔄 Process Return/Refund</h1>
                <p class="text-gray-600 mt-1">Return medicine and refund customer</p>
            </div>
            <a href="{{ route('pharmacist.walk-in-sale') }}"
               class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-arrow-left mr-2"></i>
                Back
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        There were {{ $errors->count() }} error(s) with your submission
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(!empty($isWalkInBatch) && isset($walkInBatchLines))
        @php
            $leader = $leaderSale ?? $sale;
            $defaultAccountId = old('financial_account_id', $leader->financial_account_id);
        @endphp
        <!-- Walk-in batch: all lines -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                Original walk-in batch
            </h2>
            <p class="text-sm text-gray-600 mb-4">
                Enter return quantities per medicine. One <strong>total refund</strong> is deducted from the refund account you select (same pattern as the original batch payment).
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Sale date</label>
                    <p class="text-gray-900 font-semibold">{{ optional($leader->sold_at)->format('M d, Y h:i A') }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Original payment account</label>
                    <p class="text-gray-900 font-semibold">
                        @if($leader->financialAccount)
                            {{ $leader->financialAccount->account_name }}
                            <span class="text-xs text-gray-500">({{ $currency }}{{ number_format($leader->financialAccount->current_balance, 2) }})</span>
                        @else
                            <span class="text-red-600">No account on file</span>
                        @endif
                    </p>
                </div>
            </div>

            @if(!$leader->financial_account_id)
                <div class="bg-red-50 border-l-4 border-red-500 p-4">
                    <p class="text-sm text-red-800">This batch has no payment account recorded; returns cannot be processed.</p>
                </div>
            @endif
        </div>

        @if($leader->financial_account_id)
            <div class="bg-white rounded-lg shadow-lg p-6">
                <form action="{{ route('pharmacist.sales.return.process', $sale->id) }}" method="POST" id="walkin-return-form">
                    @csrf

                    <div class="overflow-x-auto border border-gray-200 rounded-lg mb-6">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-700">Medicine</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700">Unit price</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700">Sold</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700">Already returned</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700">Left / value</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700 w-28">Return qty</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($walkInBatchLines as $index => $row)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-gray-900">{{ $row['medicine_name'] }}</td>
                                        <td class="px-3 py-2 text-right">{{ $currency }}{{ number_format($row['unit_price'], 2) }}</td>
                                        <td class="px-3 py-2 text-right">{{ $row['original_qty'] }}</td>
                                        <td class="px-3 py-2 text-right">{{ $row['already_returned_qty'] }}</td>
                                        <td class="px-3 py-2 text-right text-gray-700">
                                            {{ $row['remaining_qty'] }} · {{ $currency }}{{ number_format($row['remaining_value'], 2) }}
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <input type="hidden" name="items[{{ $index }}][sale_id]" value="{{ $row['sale_id'] }}">
                                            <input type="number"
                                                   name="items[{{ $index }}][quantity]"
                                                   class="batch-return-qty w-full px-2 py-1.5 border border-gray-300 rounded-md text-right"
                                                   min="0"
                                                   max="{{ $row['remaining_qty'] }}"
                                                   value="{{ old('items.'.$index.'.quantity', 0) }}"
                                                   data-remaining-qty="{{ $row['remaining_qty'] }}"
                                                   data-remaining-value="{{ number_format($row['remaining_value'], 2, '.', '') }}"
                                                   data-medicine-name="{{ $row['medicine_name'] }}"
                                                   {{ $row['remaining_qty'] < 1 ? 'readonly' : '' }}>
                                            <p class="batch-qty-error hidden text-xs text-red-600 mt-1 text-right"></p>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Refund account <span class="text-red-500">*</span>
                            </label>
                            <select name="financial_account_id" id="financial_account_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                                <option value="">-- Select Account --</option>
                                @foreach($financialAccounts as $account)
                                    <option value="{{ $account->id }}"
                                            {{ (int) $defaultAccountId === (int) $account->id ? 'selected' : '' }}
                                            data-balance="{{ $account->current_balance }}">
                                        {{ $account->account_name }}
                                        @if($account->account_number)
                                            ({{ $account->account_number }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                The <strong>sum</strong> of all line refunds is deducted once from this account.
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Total refund</label>
                            <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                                <p class="text-2xl font-bold text-orange-600" id="refund_amount">{{ $currency }}0.00</p>
                                <p class="text-xs text-gray-600 mt-1">Sum of per-line refunds from the quantities above</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Return reason <span class="text-red-500">*</span>
                            </label>
                            <textarea name="reason" id="reason" rows="3" required
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                      placeholder="e.g., Customer requested return, Defective product...">{{ old('reason') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Additional notes (optional)</label>
                            <textarea name="notes" id="notes" rows="2"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                      placeholder="Any additional information...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                            <p class="text-sm text-yellow-800">
                                <strong>Note:</strong> Stock is restored per line. Accounting uses one refund transaction for the batch total.
                            </p>
                        </div>

                        <div id="batch-qty-warning" class="hidden bg-red-50 border-l-4 border-red-500 p-4 rounded">
                            <p class="text-sm font-medium text-red-800">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                Return quantity cannot be more than the quantity left on the sale. Fix the highlighted rows to continue.
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-4 mt-8 pt-6 border-t border-gray-200">
                        <a href="{{ route('pharmacist.walk-in-sale') }}"
                           class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                            Cancel
                        </a>
                        <button type="submit"
                                id="walkin-return-submit"
                                class="bg-orange-600 hover:bg-orange-700 text-white px-8 py-2 rounded-lg shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-orange-600">
                            <i class="fas fa-undo mr-2"></i>
                            Process return &amp; refund
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <script>
        function validateBatchReturnQtys() {
            let hasOver = false;
            let hasValidLine = false;

            document.querySelectorAll('.batch-return-qty').forEach(function (input) {
                const rq = parseInt(input.dataset.remainingQty, 10) || 0;
                const q = parseInt(input.value, 10) || 0;
                const over = rq >= 0 && q > rq;
                const errEl = input.parentElement.querySelector('.batch-qty-error');

                input.classList.toggle('border-red-500', over);
                input.classList.toggle('bg-red-50', over);
                input.classList.toggle('ring-1', over);
                input.classList.toggle('ring-red-400', over);

                if (errEl) {
                    if (over) {
                        errEl.textContent = 'Max ' + rq + ' available';
                        errEl.classList.remove('hidden');
                    } else {
                        errEl.textContent = '';
                        errEl.classList.add('hidden');
                    }
                }

                if (over) {
                    hasOver = true;
                } else if (q > 0 && rq > 0) {
                    hasValidLine = true;
                }
            });

            const warning = document.getElementById('batch-qty-warning');
            const submit = document.getElementById('walkin-return-submit');
            if (warning) {
                warning.classList.toggle('hidden', !hasOver);
            }
            if (submit) {
                submit.disabled = hasOver || !hasValidLine;
            }

            return !hasOver && hasValidLine;
        }

        function calculateBatchRefund() {
            let total = 0;
            document.querySelectorAll('.batch-return-qty').forEach(function (input) {
                const rq = parseInt(input.dataset.remainingQty, 10) || 0;
                const rv = parseFloat(input.dataset.remainingValue) || 0;
                const q = parseInt(input.value, 10) || 0;
                if (rq > 0 && q > 0 && q <= rq) {
                    total += (q / rq) * rv;
                }
            });
            const el = document.getElementById('refund_amount');
            if (!el) return;
            el.textContent = '{{ $currency }}' + total.toFixed(2);

            const accountSelect = document.getElementById('financial_account_id');
            if (accountSelect && accountSelect.selectedIndex >= 0) {
                const opt = accountSelect.options[accountSelect.selectedIndex];
                const bal = parseFloat(opt.dataset.balance) || 0;
                if (opt.value && total > bal) {
                    el.classList.add('text-red-600');
                    el.classList.remove('text-orange-600');
                } else {
                    el.classList.remove('text-red-600');
                    el.classList.add('text-orange-600');
                }
            }

            validateBatchReturnQtys();
        }
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.batch-return-qty').forEach(function (input) {
                input.addEventListener('input', calculateBatchRefund);
            });
            const fac = document.getElementById('financial_account_id');
            if (fac) fac.addEventListener('change', calculateBatchRefund);
            const form = document.getElementById('walkin-return-form');
            if (form) {
                form.addEventListener('submit', function (e) {
                    if (!validateBatchReturnQtys()) {
                        e.preventDefault();
                    }
                });
            }
            calculateBatchRefund();
        });
        </script>
    @else
    <!-- Single sale (non–walk-in batch) -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">
            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
            Original Sale Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Sale Date</label>
                <p class="text-gray-900 font-semibold">{{ $sale->sold_at->format('M d, Y h:i A') }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Medicine</label>
                <p class="text-gray-900 font-semibold">{{ $sale->medicine_name }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Original Quantity</label>
                <p class="text-gray-900 font-semibold">{{ $sale->quantity }} units</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Unit Price</label>
                <p class="text-gray-900 font-semibold">{{ $currency }}{{ number_format($sale->unit_price, 2) }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Total Amount</label>
                <p class="text-gray-900 font-semibold text-lg">{{ $currency }}{{ number_format($sale->total_amount, 2) }}</p>
            </div>
            @if(($discountAmount ?? 0) > 0)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Discount</label>
                <p class="text-red-600 font-semibold">-{{ $currency }}{{ number_format($discountAmount, 2) }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Net Amount</label>
                <p class="text-green-700 font-semibold">{{ $currency }}{{ number_format($netAmount ?? 0, 2) }}</p>
            </div>
            @endif
            @if(isset($alreadyReturnedQty) && $alreadyReturnedQty > 0)
            <div class="md:col-span-2 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3">
                <p class="text-sm font-semibold text-amber-900">Earlier returns on this sale line</p>
                <p class="text-sm text-amber-800 mt-1">
                    {{ $alreadyReturnedQty }} unit(s) already returned · {{ $currency }}{{ number_format($alreadyReturnedAmt ?? 0, 2) }} credited back.<br>
                    Still on sale: <strong>{{ $remainingQty }}</strong> unit(s) · up to <strong>{{ $currency }}{{ number_format($remainingLineValue ?? 0, 2) }}</strong> refundable if you return all remaining.
                </p>
            </div>
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Payment Account</label>
                <p class="text-gray-900 font-semibold">
                    @if($sale->financialAccount)
                        {{ $sale->financialAccount->account_name }}
                        <span class="text-xs text-gray-500">(Balance: {{ $currency }}{{ number_format($sale->financialAccount->current_balance, 2) }})</span>
                    @else
                        <span class="text-red-600">⚠️ No account recorded - Cannot process return</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if(!$sale->financial_account_id)
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Cannot Process Return</h3>
                    <p class="text-sm text-red-700 mt-1">
                        This sale does not have a financial account recorded. Returns can only be processed for sales with a recorded payment account.
                    </p>
                </div>
            </div>
        </div>
    @else
        <!-- Return Form -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <form action="{{ route('pharmacist.sales.return.process', $sale->id) }}" method="POST">
                @csrf

                <div class="space-y-6">
                    <!-- Return Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Return Quantity <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="quantity" id="return_quantity"
                               value="{{ old('quantity', 1) }}"
                               min="1" max="{{ $remainingQty ?? $sale->quantity }}" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                               oninput="calculateRefund()">
                        <p class="text-xs text-gray-500 mt-1">
                            Maximum available now: {{ $remainingQty ?? $sale->quantity }} units
                        </p>
                        <p id="single-qty-error" class="hidden text-xs text-red-600 mt-1 font-medium"></p>
                    </div>

                    <!-- Financial Account (Pre-filled, but can be changed) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Refund Account <span class="text-red-500">*</span>
                        </label>
                        <select name="financial_account_id" id="financial_account_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                            <option value="">-- Select Account --</option>
                            @foreach($financialAccounts as $account)
                                <option value="{{ $account->id }}"
                                        {{ old('financial_account_id', $sale->financial_account_id) == $account->id ? 'selected' : '' }}
                                        data-balance="{{ $account->current_balance }}">
                                    {{ $account->account_name }}
                                    @if($account->account_number)
                                        ({{ $account->account_number }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Refund will be deducted from the selected account. Default: Original payment account.
                        </p>
                    </div>

                    <!-- Refund Amount (Auto-calculated) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Refund Amount
                        </label>
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                            <p class="text-2xl font-bold text-orange-600" id="refund_amount">{{ $currency }}0.00</p>
                            <p class="text-xs text-gray-600 mt-1">Calculated based on return quantity</p>
                        </div>
                    </div>

                    <!-- Return Reason -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Return Reason <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" id="reason" rows="3" required
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                  placeholder="e.g., Customer requested return, Defective product, Wrong medicine dispensed...">{{ old('reason') }}</textarea>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Additional Notes (Optional)
                        </label>
                        <textarea name="notes" id="notes" rows="2"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                  placeholder="Any additional information...">{{ old('notes') }}</textarea>
                    </div>

                    <!-- Warning -->
                    <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-800">Important</h3>
                                <p class="text-sm text-yellow-700 mt-1">
                                    Processing this return will:
                                    <ul class="list-disc list-inside mt-2 space-y-1">
                                        <li>Deduct the refund amount from the selected account</li>
                                        <li>Restore medicine stock (if medicine is in inventory)</li>
                                        <li>Create a return transaction record</li>
                                    </ul>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex justify-end gap-4 mt-8 pt-6 border-t border-gray-200">
                    <a href="{{ route('pharmacist.walk-in-sale') }}"
                       class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            id="single-return-submit"
                            class="bg-orange-600 hover:bg-orange-700 text-white px-8 py-2 rounded-lg shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-orange-600">
                        <i class="fas fa-undo mr-2"></i>
                        Process Return & Refund
                    </button>
                </div>
            </form>
        </div>
    @endif

    <script>
    function calculateRefund() {
        const returnQuantity = parseFloat(document.getElementById('return_quantity').value) || 0;
        const remainingQty = {{ (int) ($remainingQty ?? $sale->quantity) }};
        const remainingLineValue = {{ number_format((float) ($remainingLineValue ?? ($netAmount ?? $sale->total_amount ?? 0)), 2, '.', '') }};
        const qtyInput = document.getElementById('return_quantity');
        const qtyError = document.getElementById('single-qty-error');
        const submitBtn = document.getElementById('single-return-submit');
        const overQty = returnQuantity > remainingQty;

        if (qtyInput) {
            qtyInput.classList.toggle('border-red-500', overQty);
            qtyInput.classList.toggle('bg-red-50', overQty);
        }
        if (qtyError) {
            if (overQty) {
                qtyError.textContent = 'Cannot return more than ' + remainingQty + ' unit(s).';
                qtyError.classList.remove('hidden');
            } else {
                qtyError.textContent = '';
                qtyError.classList.add('hidden');
            }
        }
        if (submitBtn) {
            submitBtn.disabled = overQty || returnQuantity < 1;
        }

        const effectiveQty = overQty ? 0 : returnQuantity;
        const refundAmount = remainingQty > 0 ? (effectiveQty / remainingQty) * remainingLineValue : 0;

        document.getElementById('refund_amount').textContent = '{{ $currency }}' + refundAmount.toFixed(2);

        const accountSelect = document.getElementById('financial_account_id');
        const selectedOption = accountSelect.options[accountSelect.selectedIndex];
        if (selectedOption.value) {
            const accountBalance = parseFloat(selectedOption.dataset.balance) || 0;
            if (refundAmount > accountBalance) {
                document.getElementById('refund_amount').classList.add('text-red-600');
                document.getElementById('refund_amount').classList.remove('text-orange-600');
            } else {
                document.getElementById('refund_amount').classList.remove('text-red-600');
                document.getElementById('refund_amount').classList.add('text-orange-600');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        calculateRefund();
        document.getElementById('financial_account_id').addEventListener('change', calculateRefund);
        const singleForm = document.querySelector('form[action*="return"]');
        if (singleForm && document.getElementById('return_quantity')) {
            singleForm.addEventListener('submit', function (e) {
                const returnQuantity = parseFloat(document.getElementById('return_quantity').value) || 0;
                const remainingQty = {{ (int) ($remainingQty ?? $sale->quantity) }};
                if (returnQuantity > remainingQty || returnQuantity < 1) {
                    e.preventDefault();
                }
            });
        }
    });
    </script>
    @endif
</div>
@endsection
