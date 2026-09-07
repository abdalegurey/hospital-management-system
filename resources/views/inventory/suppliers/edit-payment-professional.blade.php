@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <div class="flex flex-wrap items-center gap-2 mb-2 text-sm">
                <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id]) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Payment history
                </a>
                <span class="text-gray-300">|</span>
                <a href="{{ route('inventory.suppliers.payment.edit', $root) }}" class="text-gray-600 hover:text-gray-800">Single-line edit</a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">Professional batch payment</h1>
            <p class="text-gray-600 mt-1">{{ $supplier->name }} · linked cash/bank ledger · allocations per inventory item</p>
        </div>

        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-lg shadow p-5 mb-6 border border-gray-100">
            <h2 class="font-semibold text-gray-900 mb-2">What this updates</h2>
            <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                <li><strong>Bank / cash:</strong> debits from the chosen liquid account via the expense transaction tied to payment #{{ $root->id }}.</li>
                <li><strong>Supplier payables:</strong> totals use only ledger (header) rows—allocation breakdown lines stay out of the supplier running balance total.</li>
                <li><strong>Item payables:</strong> check each medicine that receives part of this payment and enter its allocated amount.</li>
            </ul>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('inventory.suppliers.payment.update-professional', $root) }}" id="batch-payment-form">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batch total paid <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" step="0.01" min="0.01" name="amount" id="batch_total"
                                   value="{{ old('amount', number_format((float) $root->amount, 2, '.', '')) }}"
                                   required
                                   class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Must match the sum of <strong>checked</strong> allocation amounts below.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pay from account <span class="text-red-500">*</span></label>
                        <select name="financial_account_id" required class="w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-indigo-500">
                            <option value="">— Select —</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('financial_account_id', $root->financial_account_id) == $account->id)>
                                    @php
                                        $displayBalance = $account->display_balance ?? $account->current_balance;
                                    @endphp
                                    {{ $account->account_name }} (Balance: ${{ number_format((float) $displayBalance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment method <span class="text-red-500">*</span></label>
                        <input type="text" name="payment_method" required value="{{ old('payment_method', $root->payment_method) }}" class="w-full border border-gray-300 rounded-lg py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment date</label>
                        <input type="date" name="payment_date"
                               value="{{ old('payment_date', $root->payment_date?->format('Y-m-d')) }}"
                               class="w-full border border-gray-300 rounded-lg py-2 px-3">
                    </div>
                </div>

                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (header)</label>
                <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg py-2 px-3 mb-8">{{ old('notes', $root->notes) }}</textarea>

                <div class="border-t pt-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Allocate to inventory lines</h3>
                    <p class="text-sm text-gray-600 mb-4">Check each item that receives payment, then enter amounts. Unchecked items drop out of this batch (allocation rows removed).</p>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase w-12">Use</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Inventory item</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase w-44">Allocated amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($supplierMedicines as $m)
                                    @php
                                        $existing = $allocationByMedicine->get($m->id);
                                        $repopulating = isset($errors) && $errors->any();
                                        $hasOld = $repopulating ? (old('allocation.'.$m->id.'.on') === '1' || old('allocation.'.$m->id.'.on') === 1 || old('allocation.'.$m->id.'.on') === true) : (bool) $existing;
                                        $amtOld = $repopulating
                                            ? (string) old('allocation.'.$m->id.'.amount', '')
                                            : ($existing ? number_format((float) $existing->amount, 2, '.', '') : '');
                                    @endphp
                                    <tr class="bg-white data-med-row">
                                        <td class="px-4 py-3 align-top">
                                            <input type="checkbox"
                                                   name="allocation[{{ $m->id }}][on]"
                                                   value="1"
                                                   class="alloc-cb mt-2 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                   data-mid="{{ $m->id }}"
                                                   @checked($hasOld)>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="font-medium text-gray-900">{{ $m->name }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="relative">
                                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">$</span>
                                                <input type="number" step="0.01" min="0.01"
                                                       name="allocation[{{ $m->id }}][amount]"
                                                       value="{{ $amtOld }}"
                                                       class="alloc-amount w-full pl-7 pr-2 py-2 border border-gray-300 rounded-md text-right text-sm"
                                                       data-mid="{{ $m->id }}"
                                                       placeholder="0.00">
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex flex-wrap justify-between items-center gap-3">
                        <p class="text-sm text-gray-600">Checked lines sum: <strong class="text-gray-900">$<span id="lines-sum">0.00</span></strong></p>
                        <p id="sum-warning" class="hidden text-sm text-amber-700 font-medium"></p>
                    </div>
                </div>

                <div class="flex gap-3 mt-8 pt-4 border-t">
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 font-semibold">
                        Save batch &amp; sync ledgers
                    </button>
                    <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id]) }}" class="px-6 py-2.5 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 font-semibold">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const totalInput = document.getElementById('batch_total');
    const sumEl = document.getElementById('lines-sum');
    const warnEl = document.getElementById('sum-warning');

    function fmt(n) {
        return (Math.round(n * 100) / 100).toFixed(2);
    }

    function syncRowState() {
        document.querySelectorAll('.data-med-row').forEach(function (row) {
            const cb = row.querySelector('.alloc-cb');
            const inp = row.querySelector('.alloc-amount');
            if (!cb || !inp) return;
            inp.disabled = !cb.checked;
            if (!cb.checked) {
                inp.removeAttribute('required');
            } else {
                inp.setAttribute('required', 'required');
            }
        });
    }

    function refresh() {
        let s = 0;
        document.querySelectorAll('.alloc-cb:checked').forEach(function (cb) {
            const row = cb.closest('.data-med-row');
            const inp = row.querySelector('.alloc-amount');
            if (inp) s += parseFloat(inp.value) || 0;
        });
        sumEl.textContent = fmt(s);
        const t = parseFloat(totalInput.value) || 0;
        if (Math.abs(s - t) > 0.02) {
            warnEl.textContent = 'Checked lines must sum to batch total ($' + fmt(t) + ').';
            warnEl.classList.remove('hidden');
        } else {
            warnEl.textContent = '';
            warnEl.classList.add('hidden');
        }
    }

    document.querySelectorAll('.alloc-cb').forEach(function (cb) {
        cb.addEventListener('change', function () {
            syncRowState();
            refresh();
        });
    });
    document.querySelectorAll('.alloc-amount').forEach(function (el) {
        el.addEventListener('input', refresh);
    });
    totalInput.addEventListener('input', refresh);
    syncRowState();
    refresh();

    document.getElementById('batch-payment-form').addEventListener('submit', function (e) {
        let any = false;
        let s = 0;
        document.querySelectorAll('.alloc-cb:checked').forEach(function (cb) {
            any = true;
            const row = cb.closest('.data-med-row');
            const inp = row.querySelector('.alloc-amount');
            if (inp) s += parseFloat(inp.value) || 0;
        });
        if (!any) {
            e.preventDefault();
            alert('Select at least one inventory item and enter amounts.');
            return;
        }
        const t = parseFloat(totalInput.value) || 0;
        if (Math.abs(s - t) > 0.02) {
            e.preventDefault();
            alert('Checked line amounts must equal the batch total.');
        }
    });
})();
</script>
@endsection
