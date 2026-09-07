@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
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
            $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
            $isTransplantDoctor = ($normalizedRole === 'transplant_hear_doctor');
            $canSeeMoney = !$isTransplantDoctor; // Hide money from transplant doctors
            
            $subtotal = (float)($transplantServiceRecord->subtotal ?? 0);
            $discount = (float)($transplantServiceRecord->discount ?? 0);
            $total = max(0, $subtotal - $discount);
            $paid = (float)($transplantServiceRecord->amount_paid ?? 0);
            $balance = max(0, $total - $paid);
            $hasPayment = $paid > 0.01;
            $paymentStatus = strtolower(trim($transplantServiceRecord->payment_status ?? 'unpaid'));
            $isCancelled = ($paymentStatus === 'cancelled');
            $canEditServices = in_array($paymentStatus, ['unpaid', 'cancelled'], true);
            $currentServiceIds = $transplantServiceRecord->services->pluck('id')->toArray();
            // If cancelled, ensure totals are 0 for display
            if ($isCancelled) {
                $total = 0;
                $balance = 0;
            }
        @endphp

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Edit Service Record #{{ $transplantServiceRecord->id }}</h1>
                <p class="text-sm text-gray-500">
                    @if($isTransplantDoctor)
                        Edit services and notes.
                    @else
                        Adjust discount, notes, and/or financial account.
                    @endif
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('transplant-service-records.show', $transplantServiceRecord) }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Back
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white shadow rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Summary</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Patient</span>
                            <span class="font-medium text-gray-900">
                                {{ $transplantServiceRecord->patient->first_name ?? '' }} {{ $transplantServiceRecord->patient->last_name ?? '' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Doctor</span>
                            <span class="font-medium text-gray-900">{{ $transplantServiceRecord->transplantDoctor->name ?? '-' }}</span>
                        </div>
                        @if($canSeeMoney)
                            <div class="flex justify-between">
                                <span class="text-gray-500">Subtotal</span>
                                <span class="font-mono" id="summary_subtotal">${{ number_format($subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Discount</span>
                                <span class="font-mono text-red-700" id="summary_discount">-${{ number_format($discount, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Total</span>
                                <span class="font-mono text-green-700" id="summary_total">${{ number_format($total, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Paid</span>
                                <span class="font-mono text-green-700" id="summary_paid">${{ number_format($paid, 2) }}</span>
                            </div>
                            <div id="overpaid_notice" class="hidden text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3 mt-2">
                                Discount exceeds the net due. Collected amount will be reduced by
                                <strong id="overpaid_amount">$0.00</strong> to match the new total.
                            </div>
                            <div class="flex justify-between border-t pt-2">
                                <span class="text-gray-500">Balance</span>
                                <span id="summary_balance" class="font-mono {{ $isCancelled ? 'text-gray-700' : ($balance <= 0.01 ? 'text-green-700' : 'text-red-700') }}">${{ number_format($balance, 2) }}</span>
                            </div>
                        @endif
                        @if($isCancelled)
                            <div class="flex justify-between border-t pt-2 mt-2">
                                <span class="text-gray-500">Status</span>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Cancelled</span>
                            </div>
                        @endif
                    </div>
                    @if($hasPayment && $canSeeMoney)
                        <div class="mt-4 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            Changing the <strong>Financial Account</strong> will automatically transfer the already collected amount
                            between accounts (old → new) to keep balances correct.
                        </div>
                    @endif
                </div>

                <div class="bg-white shadow rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Linked Appointment</h3>
                    @if($transplantServiceRecord->transplantAppointment)
                        <a class="text-blue-600 hover:text-blue-800"
                           href="{{ route('transplant-appointments.show', $transplantServiceRecord->transplantAppointment) }}">
                            Appointment #{{ $transplantServiceRecord->transplantAppointment->id }}
                        </a>
                    @else
                        <p class="text-sm text-gray-500">—</p>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow rounded-xl p-6">
                    <form method="POST" action="{{ route('transplant-service-records.update', $transplantServiceRecord) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        @if($canEditServices)
                            <div class="mb-6">
                                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-4">
                                    <div>
                                        <h2 class="text-sm font-semibold text-gray-900">Services</h2>
                                        <p class="text-xs text-gray-500">Add or remove services (allowed when status is Unpaid or Cancelled)</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                                <i class="fas fa-search"></i>
                                            </span>
                                            <input id="service_search" type="text"
                                                   class="w-64 max-w-[65vw] pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                   placeholder="Search services...">
                                        </div>
                                        <span class="text-xs text-gray-500">
                                            Selected: <span id="selected_count" class="font-semibold text-gray-900">{{ count($currentServiceIds) }}</span>
                                        </span>
                                    </div>
                                </div>
                                <div class="p-6">
                                    @error('services')
                                        <p class="text-red-500 text-xs mb-3">{{ $message }}</p>
                                    @enderror

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3" id="services_grid">
                                        @foreach($services as $service)
                                            <label class="service-item group flex items-start gap-3 p-4 border border-gray-200 rounded-xl hover:bg-blue-50/40 hover:border-blue-200 transition cursor-pointer"
                                                   data-name="{{ strtolower($service->service_name ?? '') }}">
                                                <input type="checkbox" name="services[]" value="{{ $service->id }}"
                                                       data-price="{{ (float)($service->price ?? 0) }}"
                                                       class="service-checkbox mt-1 h-5 w-5 text-blue-600 rounded focus:ring-blue-500"
                                                       @checked(in_array($service->id, old('services', $currentServiceIds)))>
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-3">
                                                        <span class="font-medium text-gray-900 truncate">{{ $service->service_name }}</span>
                                                        <span class="hidden group-has-[:checked]:inline-flex text-xs px-2 py-1 rounded-full bg-blue-600 text-white">
                                                            Selected
                                                        </span>
                                                    </div>
                                                    @if($canSeeMoney)
                                                        <p class="text-xs text-gray-500 mt-1">
                                                            ${{ number_format((float)($service->price ?? 0), 2) }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    <div id="no_services" class="hidden text-sm text-gray-500 text-center py-10">
                                        No services match your search.
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mb-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Current Services</h3>
                                <div class="space-y-2">
                                    @forelse($transplantServiceRecord->services as $service)
                                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                            <span class="text-sm font-medium text-gray-900">{{ $service->service_name }}</span>
                                            @if($canSeeMoney)
                                                <span class="text-sm text-gray-600">${{ number_format((float)($service->pivot->price ?? $service->price ?? 0), 2) }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-sm text-gray-500">No services assigned.</p>
                                    @endforelse
                                </div>
                                <div class="mt-4 text-xs {{ $isCancelled ? 'text-gray-700 bg-gray-50 border-gray-200' : 'text-amber-700 bg-amber-50 border-amber-200' }} border rounded-lg p-3">
                                    @if($isCancelled)
                                        Services can be edited because this record is cancelled. Status: <strong>Cancelled</strong>
                                    @else
                                        Services cannot be edited because payment has already been collected. Status: <strong>{{ $transplantServiceRecord->payment_status ?? 'N/A' }}</strong>.
                                        <span class="font-semibold">Discount is still editable below.</span>
                                    @endif
                                </div>
                            </div>
                        @endif


                        @if(!$hasPayment)
                            <div class="mb-4">
                                <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-2">
                                    Payment Status
                                </label>
                                <select name="payment_status" id="payment_status" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="Unpaid" @selected(strtolower(trim(old('payment_status', $transplantServiceRecord->payment_status ?? 'Unpaid'))) === 'unpaid')>Unpaid</option>
                                    <option value="Cancelled" @selected(strtolower(trim(old('payment_status', $transplantServiceRecord->payment_status ?? 'Unpaid'))) === 'cancelled')>Cancelled</option>
                                </select>
                                @error('payment_status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                <p class="text-xs text-gray-500 mt-1">You can cancel this record if no payment has been collected.</p>
                            </div>
                        @endif

                        @if($canSeeMoney)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="discount" class="block text-sm font-medium text-gray-700 mb-2">
                                        Discount
                                    </label>
                                    <input type="number" name="discount" id="discount" step="0.01" min="0"
                                           value="{{ old('discount', (float)($transplantServiceRecord->discount ?? 0)) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    @error('discount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    <p class="text-xs text-gray-500 mt-1">Total = Subtotal − Discount</p>
                                </div>

                                <div>
                                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                                        Financial Account @if($hasPayment)<span class="text-red-500">*</span>@endif
                                    </label>
                                    <select name="financial_account_id" id="financial_account_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                            @if($hasPayment) required @endif>
                                        <option value="">-- Select Account --</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}"
                                                    @selected(old('financial_account_id', $transplantServiceRecord->financial_account_id) == $account->id)>
                                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('financial_account_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    @if(!$hasPayment)
                                        <p class="text-xs text-gray-500 mt-1">Optional until payment is collected.</p>
                                    @endif
                                </div>
                            </div>
                        @else
                            {{-- Hidden fields for transplant doctors (required for form submission) --}}
                            <input type="hidden" name="discount" value="{{ old('discount', (float)($transplantServiceRecord->discount ?? 0)) }}">
                            <input type="hidden" name="financial_account_id" value="{{ old('financial_account_id', $transplantServiceRecord->financial_account_id) }}">
                        @endif

                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                            <textarea name="notes" id="notes" rows="5"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                      placeholder="Optional notes...">{{ old('notes', $transplantServiceRecord->notes) }}</textarea>
                            @error('notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <a href="{{ route('transplant-service-records.show', $transplantServiceRecord) }}"
                               class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                Cancel
                            </a>
                            <button type="submit"
                                    class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canEditServices)
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const serviceSearch = document.getElementById('service_search');
        const serviceItems = Array.from(document.querySelectorAll('.service-item'));
        const checkboxes = Array.from(document.querySelectorAll('.service-checkbox'));
        const selectedCountEl = document.getElementById('selected_count');
        const noServicesEl = document.getElementById('no_services');

        const parseMoney = (v) => {
            const n = parseFloat(String(v ?? '0').replace(',', '.'));
            return Number.isFinite(n) ? n : 0;
        };

        const updateSelectedCount = () => {
            if (!selectedCountEl) return;
            const count = checkboxes.filter(cb => cb.checked).length;
            selectedCountEl.textContent = String(count);

            // Recalculate subtotal
            let newSubtotal = 0;
            checkboxes.forEach(cb => {
                if (cb.checked) {
                    newSubtotal += parseMoney(cb.dataset.price);
                }
            });
            
            // Update subtotal display if it exists
            const subtotalEl = document.querySelector('[data-subtotal]');
            if (subtotalEl) {
                subtotalEl.textContent = '$' + newSubtotal.toFixed(2);
            }
        };

        const filterServices = () => {
            if (!serviceSearch) return;
            const term = (serviceSearch.value || '').toLowerCase().trim();
            let visible = 0;
            serviceItems.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const show = !term || name.includes(term);
                item.classList.toggle('hidden', !show);
                if (show) visible++;
            });
            if (noServicesEl) {
                noServicesEl.classList.toggle('hidden', visible !== 0);
            }
        };

        checkboxes.forEach(cb => cb.addEventListener('change', updateSelectedCount));
        updateSelectedCount(); // Initial count

        if (serviceSearch) {
            serviceSearch.addEventListener('input', filterServices);
            filterServices(); // Initial filter
        }
    });
</script>
@endif

@if($canSeeMoney)
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const discountInput = document.getElementById('discount');
        const subtotalEl = document.getElementById('summary_subtotal');
        const discountEl = document.getElementById('summary_discount');
        const totalEl = document.getElementById('summary_total');
        const balanceEl = document.getElementById('summary_balance');
        const paidEl = document.getElementById('summary_paid');
        const overpaidNotice = document.getElementById('overpaid_notice');
        const overpaidAmountEl = document.getElementById('overpaid_amount');
        if (!discountInput || !subtotalEl || !discountEl || !totalEl || !balanceEl) return;

        const parseMoney = (v) => {
            const n = parseFloat(String(v ?? '0').replace(/[^0-9.-]/g, ''));
            return Number.isFinite(n) ? n : 0;
        };

        const paidAmount = {{ (float) ($paid ?? 0) }};

        // Explicitly keep discount editable even when status is Paid.
        discountInput.disabled = false;
        discountInput.readOnly = false;

        const recalcSummary = () => {
            const subtotal = parseMoney(subtotalEl.textContent);
            const rawDiscount = parseMoney(discountInput.value);
            const discount = Math.max(0, Math.min(rawDiscount, subtotal));
            const total = Math.max(0, subtotal - discount);
            const overpaid = Math.max(0, paidAmount - total);
            const effectivePaid = Math.max(0, paidAmount - overpaid);
            const balance = Math.max(0, total - effectivePaid);

            discountEl.textContent = '-$' + discount.toFixed(2);
            totalEl.textContent = '$' + total.toFixed(2);
            balanceEl.textContent = '$' + balance.toFixed(2);
            balanceEl.classList.toggle('text-green-700', balance <= 0.01);
            balanceEl.classList.toggle('text-red-700', balance > 0.01);
            if (paidEl) {
                paidEl.textContent = '$' + effectivePaid.toFixed(2);
            }
            if (overpaidNotice && overpaidAmountEl) {
                overpaidNotice.classList.toggle('hidden', overpaid <= 0.01);
                overpaidAmountEl.textContent = '$' + overpaid.toFixed(2);
            }
        };

        discountInput.addEventListener('input', recalcSummary);
        discountInput.addEventListener('blur', () => {
            const subtotal = parseMoney(subtotalEl.textContent);
            const normalized = Math.max(0, Math.min(parseMoney(discountInput.value), subtotal));
            discountInput.value = normalized.toFixed(2);
            recalcSummary();
        });
        recalcSummary();
    });
</script>
@endif
@endsection


