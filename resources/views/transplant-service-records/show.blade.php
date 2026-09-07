@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        @php
            $subtotal = (float)($transplantServiceRecord->subtotal ?? 0);
            $discount = (float)($transplantServiceRecord->discount ?? 0);
            $total = max(0, $subtotal - $discount);
            $paid = (float)($transplantServiceRecord->amount_paid ?? 0);
            $balance = max(0, $total - $paid);
            $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
            $canCollect = in_array($normalizedRole, ['receptionist', 'admin'], true);
            $canSeeMoney = in_array($normalizedRole, ['receptionist', 'admin'], true);
        @endphp

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Service Record #{{ $transplantServiceRecord->id }}</h1>
                <p class="text-sm text-gray-500">Transplant hair services</p>
            </div>
            <div class="flex gap-2">
                @if($canSeeMoney)
                    <a href="{{ route('transplant-service-records.edit', $transplantServiceRecord) }}"
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Edit
                    </a>
                @endif
                @if(auth()->user()->role === 'transplant_hear_doctor')
                    <a href="{{ route('transplant-doctor.service-records') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">Back</a>
                @else
                    <a href="{{ route('transplant-service-records.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">Back</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow rounded-xl p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-500">Patient</p>
                            <p class="font-medium text-gray-900">
                                {{ $transplantServiceRecord->patient->first_name ?? '' }} {{ $transplantServiceRecord->patient->last_name ?? '' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-500">Doctor</p>
                            <p class="font-medium text-gray-900">{{ $transplantServiceRecord->transplantDoctor->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Linked Appointment</p>
                            <p class="font-medium text-gray-900">
                                @if($transplantServiceRecord->transplantAppointment)
                                    <a class="text-blue-600 hover:text-blue-800" href="{{ route('transplant-appointments.show', $transplantServiceRecord->transplantAppointment) }}">
                                        Appointment #{{ $transplantServiceRecord->transplantAppointment->id }}
                                    </a>
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-500">Payment Status</p>
                            <p class="font-medium">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full
                                    {{ ($transplantServiceRecord->payment_status ?? 'Unpaid') === 'Paid' ? 'bg-green-100 text-green-800' :
                                       (($transplantServiceRecord->payment_status ?? 'Unpaid') === 'Partial' ? 'bg-yellow-100 text-yellow-800' :
                                       (($transplantServiceRecord->payment_status ?? 'Unpaid') === 'Cancelled' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800')) }}">
                                    {{ $transplantServiceRecord->payment_status ?? 'Unpaid' }}
                                </span>
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Notes</p>
                            <p class="font-medium text-gray-900 whitespace-pre-line">{{ $transplantServiceRecord->notes ?: '-' }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Services</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Service</th>
                                    @if($canSeeMoney)
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Price</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($transplantServiceRecord->services as $service)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $service->service_name }}</td>
                                        @if($canSeeMoney)
                                            <td class="px-4 py-2 text-sm text-gray-900 text-right">
                                                ${{ number_format((float)($service->pivot->service_price ?? $service->price ?? 0), 2) }}
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            @if($canSeeMoney)
                                <tfoot class="bg-gray-50">
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700 font-semibold">Subtotal</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 text-right font-semibold">${{ number_format((float)($transplantServiceRecord->subtotal ?? 0), 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700 font-semibold">Discount</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 text-right font-semibold">${{ number_format((float)($transplantServiceRecord->discount ?? 0), 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700 font-bold">Total</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 text-right font-bold">${{ number_format($total, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700 font-semibold">Paid</td>
                                        <td class="px-4 py-2 text-sm text-green-700 text-right font-semibold">${{ number_format($paid, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700 font-semibold">Balance</td>
                                        <td class="px-4 py-2 text-sm {{ $balance <= 0.01 ? 'text-green-700' : 'text-red-700' }} text-right font-semibold">${{ number_format($balance, 2) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>

                @if($canCollect && in_array($transplantServiceRecord->payment_status, ['Unpaid', 'Partial'], true) && $balance > 0)
                    <div class="bg-white shadow rounded-xl p-6">
                        <h3 class="text-lg font-semibold text-green-700 mb-4">
                            <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
                        </h3>
                        <p class="text-sm text-gray-600 mb-4">
                            Balance Due: <span id="tsr_balance_due" class="font-bold text-red-600">${{ number_format($balance, 2) }}</span>
                        </p>
                        <form action="{{ route('transplant-service-records.process-payment', $transplantServiceRecord) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Discount</label>
                                <input type="number" id="tsr_discount_input" name="discount" step="0.01" min="0"
                                       value="{{ old('discount', (float)($transplantServiceRecord->discount ?? 0)) }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                @error('discount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Amount</label>
                                <input type="number" id="tsr_amount_to_pay" name="amount_paid" step="0.01" min="0.01" max="{{ $balance }}"
                                       value="{{ old('amount_paid', $balance) }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500" required>
                                @error('amount_paid') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Financial Account</label>
                                <select name="financial_account_id" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                    <option value="">-- Select Account --</option>
                                    @foreach($accounts as $account)
                                        <option value="{{ $account->id }}" @selected(old('financial_account_id') == $account->id)>
                                            {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('financial_account_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-4 flex justify-end">
                                <button type="submit" class="px-5 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                    Save Payment
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            @if($canSeeMoney)
                <div class="space-y-6">
                    <div class="bg-white shadow rounded-xl p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Summary</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Total</span>
                                <span class="font-semibold">${{ number_format($total, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Paid</span>
                                <span class="font-semibold text-green-700">${{ number_format($paid, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t pt-3">
                                <span class="text-gray-500">Balance</span>
                                <span class="font-semibold {{ $balance <= 0.01 ? 'text-green-700' : 'text-red-700' }}">${{ number_format($balance, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@if($canCollect)
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const discountEl = document.getElementById('tsr_discount_input');
            const amountEl = document.getElementById('tsr_amount_to_pay');
            const balanceEl = document.getElementById('tsr_balance_due');
            if (!discountEl || !amountEl || !balanceEl) return;

            const subtotal = Number(@json((float)($transplantServiceRecord->subtotal ?? 0)));
            const alreadyPaid = Number(@json((float)($transplantServiceRecord->amount_paid ?? 0)));

            function parseMoney(v) {
                const n = parseFloat(String(v ?? '0').replace(',', '.'));
                return Number.isFinite(n) ? n : 0;
            }

            function formatMoney(n) {
                const x = Number.isFinite(n) ? n : 0;
                return x.toFixed(2);
            }

            function recalc() {
                const discount = Math.max(0, parseMoney(discountEl.value));
                const netTotal = Math.max(0, subtotal - discount);
                const remaining = Math.max(0, netTotal - alreadyPaid);

                balanceEl.textContent = '$' + formatMoney(remaining);
                amountEl.max = formatMoney(remaining);

                const cur = parseMoney(amountEl.value);
                if (!Number.isFinite(cur) || cur <= 0 || cur > remaining + 0.01) {
                    amountEl.value = formatMoney(remaining);
                }
            }

            discountEl.addEventListener('input', recalc);
            recalc();
        });
    </script>
@endif

@endsection


