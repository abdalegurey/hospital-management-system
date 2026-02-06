@extends('layouts.app')

@section('content')
<div class="py-8">
    @php
        $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
        $canSeeMoney = in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager'], true);
        $canEditTxAppointment = in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager'], true);
        $canDownloadPdf = in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager', 'transplant_hear_doctor'], true);
        $canCollectPayment = in_array($normalizedRole, ['receptionist', 'admin'], true);
    @endphp
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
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

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Transplant Appointment Details</h1>
                <p class="text-sm text-gray-500">Appointment #{{ $transplantAppointment->id }}</p>
            </div>
            <div class="flex gap-2">
                @if($canDownloadPdf)
                    <a href="{{ route('transplant-appointments.pdf', $transplantAppointment) }}"
                       class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Download PDF
                    </a>
                @endif
                @if($canEditTxAppointment)
                    <a href="{{ route('transplant-appointments.edit', $transplantAppointment) }}"
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Edit
                    </a>
                @endif
                <a href="{{ route('transplant-appointments.index') }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Back
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow rounded-xl p-6">
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-900">
                                {{ $transplantAppointment->patient->first_name ?? '' }} {{ $transplantAppointment->patient->last_name ?? '' }}
                            </h2>
                            <p class="text-sm text-gray-500">Patient</p>
                        </div>
                        <div class="flex flex-wrap gap-2 justify-end">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                {{ ($transplantAppointment->payment_status ?? 'Unpaid') === 'Paid' ? 'bg-green-100 text-green-800' :
                                   (($transplantAppointment->payment_status ?? 'Unpaid') === 'Partial' ? 'bg-yellow-100 text-yellow-800' :
                                   (($transplantAppointment->payment_status ?? 'Unpaid') === 'Cancelled' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800')) }}">
                                {{ $transplantAppointment->payment_status ?? 'Unpaid' }}
                            </span>

                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                {{ $transplantAppointment->status === 'scheduled' ? 'bg-blue-100 text-blue-800' :
                                   ($transplantAppointment->status === 'in_progress' ? 'bg-yellow-100 text-yellow-800' :
                                   ($transplantAppointment->status === 'completed' ? 'bg-green-100 text-green-800' :
                                   ($transplantAppointment->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'))) }}">
                                {{ str_replace('_', ' ', ucfirst($transplantAppointment->status ?? 'scheduled')) }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-500">Transplant Hair Doctor</p>
                            <p class="font-medium text-gray-900">{{ $transplantAppointment->transplantDoctor->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Daily Appointment No</p>
                            <p class="font-semibold text-indigo-700">
                                @if(!empty($transplantAppointment->daily_number))
                                    Daily No: {{ $transplantAppointment->daily_number }}
                                @else
                                    —
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-500">Appointment Date & Time</p>
                            <p class="font-medium text-gray-900">
                                @if($transplantAppointment->appointment_date)
                                    {{ $transplantAppointment->appointment_date->format('M d, Y H:i') }}
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-500">Consultation Fee</p>
                            @if($canSeeMoney)
                                <p class="font-semibold text-blue-700">${{ number_format((float)($transplantAppointment->consultation_fee ?? 0), 2) }}</p>
                            @else
                                <p class="text-xs text-gray-500">—</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-gray-500">Amount Paid</p>
                            @if($canSeeMoney)
                                <p class="font-semibold text-green-700">${{ number_format((float)($transplantAppointment->amount_paid ?? 0), 2) }}</p>
                            @else
                                <p class="text-xs text-gray-500">—</p>
                            @endif
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Reason</p>
                            <p class="font-medium text-gray-900 whitespace-pre-line">{{ $transplantAppointment->reason ?: '-' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Notes</p>
                            <p class="font-medium text-gray-900 whitespace-pre-line">{{ $transplantAppointment->notes ?: '-' }}</p>
                        </div>
                    </div>
                </div>

                @php
                    $fee = (float)($transplantAppointment->consultation_fee ?? 0);
                    $discount = (float)($transplantAppointment->discount ?? 0);
                    $netFee = max(0, $fee - $discount);
                    $amountPaid = (float)($transplantAppointment->amount_paid ?? 0);
                    $balanceDue = max(0, $netFee - $amountPaid);
                    $accounts = \App\Models\FinancialAccount::where('status', 'active')
                        ->where('account_type', 'Bank and Cash')
                        ->orderBy('account_name')
                        ->get();
                    $isUnpaidOrPartial = in_array($transplantAppointment->payment_status, ['Unpaid', 'Partial']);
                    $paymentMethods = [
                        'Cash' => 'Cash',
                        'Card' => 'Card',
                        'Mobile Money' => 'Mobile Money',
                        'Bank Transfer' => 'Bank Transfer',
                        'Insurance' => 'Insurance',
                        'Check' => 'Check',
                        'Online' => 'Online',
                        'Other' => 'Other',
                    ];
                @endphp

                @if($canCollectPayment)
                    @if(($transplantAppointment->payment_status ?? 'Unpaid') === 'Paid')
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                            <p class="text-green-800 font-semibold">
                                <i class="fas fa-check-circle mr-2"></i>This appointment is fully paid.
                            </p>
                            @if($transplantAppointment->paymentReceivedBy)
                                <p class="text-xs text-green-700 mt-1">
                                    <i class="fas fa-user mr-1"></i>Collected by: {{ $transplantAppointment->paymentReceivedBy->name }}
                                    @if($transplantAppointment->payment_date)
                                        on {{ $transplantAppointment->payment_date->format('M d, Y h:i A') }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    @elseif($isUnpaidOrPartial)
                        <div class="bg-white shadow rounded-xl p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-green-700">
                                        <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
                                    </h3>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Balance Due: <span id="tx_balance_due" class="font-bold text-red-600">${{ number_format($balanceDue, 2) }}</span>
                                    </p>
                                </div>
                                <button type="button" onclick="togglePaymentForm(true)"
                                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                    Collect
                                </button>
                            </div>

                            <form id="payment-form" action="{{ route('transplant-appointments.process-payment', $transplantAppointment) }}"
                                  method="POST" class="mt-5 space-y-4" style="display:none;">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Discount</label>
                                        <input type="number" id="tx_discount_input" name="discount" step="0.01" min="0"
                                               value="{{ old('discount', (float)($transplantAppointment->discount ?? 0)) }}"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        <p class="text-xs text-gray-500 mt-1">This reduces the net fee before collecting payment.</p>
                                        @error('discount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount to Pay <span class="text-red-500">*</span></label>
                                        <input type="number" id="tx_amount_to_pay" name="amount_paid" required step="0.01" min="0.01" max="{{ $balanceDue }}"
                                               value="{{ old('amount_paid', $balanceDue) }}"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        @error('amount_paid') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                                        <select name="payment_method" required
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                            <option value="">-- Select Method --</option>
                                            @foreach($paymentMethods as $value => $label)
                                                <option value="{{ $value }}" @selected(old('payment_method') == $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('payment_method') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Financial Account <span class="text-red-500">*</span></label>
                                        <select name="financial_account_id" required
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                            <option value="">-- Select Account --</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}" @selected(old('financial_account_id') == $account->id)>
                                                    {{ $account->account_name }}
                                                    @if($account->account_number)(#{{ $account->account_number }})@endif
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('financial_account_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="flex gap-3">
                                    <button type="button" onclick="togglePaymentForm(false)"
                                            class="px-5 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                        Cancel
                                    </button>
                                    <button type="submit"
                                            class="px-5 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                        Save Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                @endif

                @if(auth()->user()->role === 'transplant_hear_doctor' && $transplantAppointment->transplant_doctor_id === auth()->id())
                    <div class="bg-white shadow rounded-xl p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Consultation Actions</h3>
                        <p class="text-sm text-gray-500 mb-4">Create services exactly like the normal doctor consultation flow.</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <a href="{{ route('prescriptions.create', ['patient_id' => $transplantAppointment->patient_id, 'doctor_id' => optional(auth()->user()->doctor)->id]) }}"
                               class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 font-semibold text-gray-800">
                                <i class="fas fa-prescription mr-2 text-blue-600"></i>Create Prescription
                            </a>

                            <a href="{{ route('lab-requests.create', ['patient_id' => $transplantAppointment->patient_id, 'doctor_id' => optional(auth()->user()->doctor)->id, 'transplant_appointment_id' => $transplantAppointment->id]) }}"
                               class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 font-semibold text-gray-800">
                                <i class="fas fa-flask mr-2 text-purple-600"></i>Create Lab Request
                            </a>

                            <a href="{{ route('radiology.requests.create', ['patient_id' => $transplantAppointment->patient_id, 'doctor_id' => optional(auth()->user()->doctor)->id, 'transplant_appointment_id' => $transplantAppointment->id]) }}"
                               class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 font-semibold text-gray-800">
                                <i class="fas fa-x-ray mr-2 text-indigo-600"></i>Create Radiology Request
                            </a>

                            <a href="{{ route('transplant-service-records.create', ['patient_id' => $transplantAppointment->patient_id, 'transplant_appointment_id' => $transplantAppointment->id]) }}"
                               class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 font-semibold text-gray-800">
                                <i class="fas fa-procedures mr-2 text-green-700"></i>Add Transplant Hair Services
                            </a>
                        </div>
                    </div>

                    @php
                        $current = $transplantAppointment->status ?? 'scheduled';
                        $statusOptions = [];
                        if ($current === 'scheduled') $statusOptions = ['in_progress' => 'In Progress', 'cancelled' => 'Cancelled'];
                        if ($current === 'in_progress') $statusOptions = ['completed' => 'Completed', 'cancelled' => 'Cancelled'];
                    @endphp

                    @if(!empty($statusOptions))
                        <div class="bg-white shadow rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Update Status</h3>
                            <form action="{{ route('transplant-appointments.status', $transplantAppointment) }}" method="POST" class="flex flex-col md:flex-row gap-3 md:items-end">
                                @csrf
                                <div class="flex-1">
                                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">New Status</label>
                                    <select name="status" id="status" required
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <option value="">-- Select --</option>
                                        @foreach($statusOptions as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                    Update
                                </button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>

            <div class="space-y-6">
                <div class="bg-white shadow rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Summary</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Fee</span>
                            @if($canSeeMoney)
                                <span class="font-semibold">${{ number_format((float)($transplantAppointment->consultation_fee ?? 0), 2) }}</span>
                            @else
                                <span class="text-xs text-gray-500">—</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Discount</span>
                            @if($canSeeMoney)
                                <span class="font-semibold text-gray-900">${{ number_format((float)($transplantAppointment->discount ?? 0), 2) }}</span>
                            @else
                                <span class="text-xs text-gray-500">—</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Net Fee</span>
                            @if($canSeeMoney)
                                <span class="font-semibold text-blue-800">${{ number_format($netFee, 2) }}</span>
                            @else
                                <span class="text-xs text-gray-500">—</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Paid</span>
                            @if($canSeeMoney)
                                <span class="font-semibold text-green-700">${{ number_format((float)($transplantAppointment->amount_paid ?? 0), 2) }}</span>
                            @else
                                <span class="text-xs text-gray-500">—</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between border-t pt-3">
                            <span class="text-gray-500">Balance</span>
                            @if($canSeeMoney)
                                <span class="font-semibold text-red-700">${{ number_format($balanceDue, 2) }}</span>
                            @else
                                <span class="text-xs text-gray-500">—</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePaymentForm(show) {
        const form = document.getElementById('payment-form');
        if (!form) return;
        form.style.display = show ? 'block' : 'none';
        if (show) {
            // Keep "amount to pay" synced to remaining balance when opening the form.
            try {
                const amountEl = document.getElementById('tx_amount_to_pay');
                if (amountEl && amountEl.max) {
                    amountEl.value = amountEl.max;
                }
            } catch (e) {}
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const discountEl = document.getElementById('tx_discount_input');
        const amountEl = document.getElementById('tx_amount_to_pay');
        const balanceEl = document.getElementById('tx_balance_due');
        if (!discountEl || !amountEl || !balanceEl) return;

        const fee = Number(@json((float)($transplantAppointment->consultation_fee ?? 0)));
        const alreadyPaid = Number(@json((float)($transplantAppointment->amount_paid ?? 0)));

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
            const netFee = Math.max(0, fee - discount);
            const remaining = Math.max(0, netFee - alreadyPaid);

            balanceEl.textContent = '$' + formatMoney(remaining);

            // Update max + default value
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
@endsection


