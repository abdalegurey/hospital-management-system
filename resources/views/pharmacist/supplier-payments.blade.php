@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">💳 Supplier Payments</h2>
                <p class="text-gray  -600 mt-1">Manage payments to suppliers and view outstanding balances.</p>
            </div>
            <a href="{{ route('pharmacist.suppliers') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Suppliers
            </a>
        </div>

        <!-- Supplier Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <p class="text-gray-500 text-xs uppercase">Supplier</p>
                    <p class="font-bold text-lg text-gray-900">{{ $supplier->name }}</p>
                    @if($supplier->company_name)
                        <p class="text-xs text-gray-600">{{ $supplier->company_name }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-gray-500 text-xs uppercase">Total Purchases</p>
                    <p class="font-semibold text-gray-900">₹{{ number_format($supplier->total_payable, 2) }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs uppercase">Total Paid</p>
                    <p class="font-semibold text-green-700">₹{{ number_format($supplier->total_paid, 2) }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs uppercase">Balance</p>
                    <p class="font-semibold {{ $supplier->balance > 0 ? 'text-red-600' : 'text-green-700' }}">
                        ₹{{ number_format($supplier->balance, 2) }}
                    </p>
                    <p class="text-xs mt-1">
                        Status:
                        @if($supplier->payment_status === 'paid')
                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-semibold">Paid</span>
                        @elseif($supplier->payment_status === 'partial')
                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs font-semibold">Partial</span>
                        @elseif($supplier->payment_status === 'unpaid')
                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-semibold">Unpaid</span>
                        @else
                            <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs font-semibold">No Purchases</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- Payment Form (Admin & Accountant only) -->
        @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-xl font-semibold mb-4">Record Payment</h3>
            <form method="POST" action="{{ route('pharmacist.suppliers.pay', $supplier) }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Amount (₹) <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $supplier->balance }}"
                               value="{{ old('amount', $supplier->balance) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded">
                        <p class="text-xs text-gray-500 mt-1">Max: ₹{{ number_format($supplier   ->balance, 2) }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pay From Account <span class="text-red-500">*</span></label>
                        <select name="financial_account_id" class="w-full px-3 py-2 border border-gray-300 rounded" required>
                            <option value="">-- Select Account --</option>
                            @foreach($financialAccounts as $account)
                                <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? ' selected' : '' }}>
                                    {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }}) - ₹{{ number_format($account->current_balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date <span class=\"text-red-500\">*</span></label>
                        <input type=\"date\" name=\"payment_date\" value=\"{{ old('payment_date', now()->toDateString()) }}\"
                               class=\"w-full px-3 py-2 border border-gray-300 rounded\" required>
                    </div>
                </div>
                <div class=\"mt-4\">
                    <label class=\"block text-sm font-medium text-gray-700 mb-1\">Payment Method</label>
                    <select name=\"payment_method\" class=\"w-full md:w-1/3 px-3 py-2 border border-gray-300 rounded\">
                        <option value=\"cash\">Cash</option>
                        <option value=\"bank_transfer\">Bank Transfer</option>
                        <option value=\"cheque\">Cheque</option>
                        <option value=\"online\">Online</option>
                    </select>
                </div>
                <div class=\"mt-4\">
                    <label class=\"block text-sm font-medium text-gray-700 mb-1\">Notes (Optional)</label>
                    <textarea name=\"notes\" rows=\"2\" class=\"w-full px-3 py-2 border border-gray-300 rounded\" placeholder=\"Reference, invoice number, etc.\">{{ old('notes') }}</textarea>
                </div>
                <div class=\"mt-4 flex justify-end\">
                    <button type=\"submit\" class=\"px-5 py-2 bg-green-600 text-white rounded hover:bg-green-700\">
                        <i class=\"fas fa-check mr-2\"></i>Save Payment
                    </button>
                </div>
            </form>
        </div>
        @endif

        <!-- Payment History -->
        <div class=\"bg-white rounded-lg shadow p-6\">
            <h3 class=\"text-xl font-semibold mb-4\">Payment History</h3>
            @if($payments->count())
                <div class=\"overflow-x-auto\">
                    <table class=\"min-w-full divide-y divide-gray-200 text-sm\">
                        <thead class=\"bg-gray-50\">
                            <tr>
                                <th class=\"px-4 py-2 text-left font-semibold text-gray-700\">Date</th>
                                <th class=\"px-4 py-2 text-right font-semibold text-gray-700\">Amount (₹)</th>
                                <th class=\"px-4 py-2 text-left font-semibold text-gray-700\">Account</th>
                                <th class=\"px-4 py-2 text-left font-semibold text-gray-700\">Method</th>
                                <th class=\"px-4 py-2 text-right font-semibold text-gray-700\">Account Balance</th>
                                <th class=\"px-4 py-2 text-left font-semibold text-gray-700\">Notes</th>
                                <th class=\"px-4 py-2 text-left font-semibold text-gray-700\">Recorded By</th>\n                            </tr>
                        </thead>
                        <tbody class=\"bg-white divide-y divide-gray-200\">
                            @foreach($payments as $payment)
                                <tr>
                                    <td class=\"px-4 py-2\">{{ $payment->payment_date?->format('M d, Y H:i') ?? $payment->created_at->format('M d, Y H:i') }}</td>
                                    <td class=\"px-4 py-2 text-right text-green-700 font-semibold\">₹{{ number_format($payment->amount, 2) }}</td>
                                    <td class=\"px-4 py-2\">
                                        {{ $payment->financialAccount?->account_name ?? 'N/A' }}
                                    </td>
                                    <td class=\"px-4 py-2\">{{ ucfirst(str_replace('_', ' ', $payment->payment_method ?? 'n/a')) }}</td>
                                    <td class=\"px-4 py-2 text-right text-gray-700\">
                                        ₹{{ number_format($payment->new_balance, 2) }}
                                    </td>
                                    <td class=\"px-4 py-2\">{{ $payment->notes }}</td>
                                    <td class=\"px-4 py-2\">{{ $payment->creator?->name ?? 'System' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class=\"text-sm text-gray-500\">No payments recorded for this supplier yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection


