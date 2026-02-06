@extends('layouts.app')

@section('content')
<div class="py-8">
    @php
        $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
        $isReceptionist = $normalizedRole === 'receptionist';
    @endphp
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Create Transplant Hair Doctor Appointment</h1>
                    <p class="text-sm text-gray-500">Schedule an appointment with a transplant hair doctor.</p>
                </div>
                <a href="{{ route('transplant-appointments.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Appointments
                </a>
            </div>

            <form action="{{ route('transplant-appointments.store') }}" method="POST" class="px-6 py-8 space-y-6">
                @csrf

                <!-- Patient Selection -->
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Patient <span class="text-red-500">*</span>
                    </label>
                    <select name="patient_id" id="patient_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" 
                                    @selected(old('patient_id', $prefillPatientId) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }} 
                                @if($patient->phone) - {{ $patient->phone }} @endif
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Transplant Doctor Selection -->
                <div>
                    <label for="transplant_doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Transplant Hair Doctor <span class="text-red-500">*</span>
                    </label>
                    <select name="transplant_doctor_id" id="transplant_doctor_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Doctor --</option>
                        @foreach($transplantDoctors as $doctor)
                            <option value="{{ $doctor->id }}"
                                    data-fee="{{ (float) ($doctor->consultation_fee ?? 0) }}"
                                    @selected(old('transplant_doctor_id') == $doctor->id)>
                                {{ $doctor->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('transplant_doctor_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Appointment Date & Time -->
                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Appointment Date & Time <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" name="appointment_date" id="appointment_date" required
                           value="{{ old('appointment_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('appointment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Consultation Fee -->
                <div>
                    <label for="consultation_fee" class="block text-sm font-medium text-gray-700 mb-2">
                        Consultation Fee <span class="text-red-500">*</span>
                        @if($isReceptionist)
                            <span class="text-xs text-gray-500">(Set by Admin/HR_Manager)</span>
                        @endif
                    </label>
                    <input type="number" name="consultation_fee" id="consultation_fee" required
                           step="0.01" min="0" value="{{ old('consultation_fee', 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           @if($isReceptionist) readonly @endif>
                    @error('consultation_fee')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Discount -->
                <div>
                    <label for="discount" class="block text-sm font-medium text-gray-700 mb-2">
                        Discount
                        <span class="text-xs text-gray-500">(Optional)</span>
                    </label>
                    <input type="number" name="discount" id="discount"
                           step="0.01" min="0" value="{{ old('discount', 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('discount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Status -->
                <div>
                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Status <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_status" id="payment_status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="Unpaid" @selected(old('payment_status') == 'Unpaid')>Unpaid</option>
                        <option value="Paid" @selected(old('payment_status') == 'Paid')>Paid</option>
                        <option value="Partial" @selected(old('payment_status') == 'Partial')>Partial</option>
                        <option value="Cancelled" @selected(old('payment_status') == 'Cancelled')>Cancelled</option>
                        <option value="Free" @selected(old('payment_status') == 'Free')>Free</option>
                    </select>
                    @error('payment_status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Amount Paid (conditional) -->
                <div id="amount_paid_section" style="display: none;">
                    <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-2">
                        Amount Paid
                    </label>
                    <input type="number" name="amount_paid" id="amount_paid"
                           step="0.01" min="0" value="{{ old('amount_paid', 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('amount_paid')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Financial Account (conditional) -->
                <div id="financial_account_section" style="display: none;">
                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Financial Account <span class="text-red-500">*</span>
                    </label>
                    <select name="financial_account_id" id="financial_account_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('financial_account_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Method (conditional) -->
                <div id="payment_method_section" style="display: none;">
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" id="payment_method"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Method --</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Mobile Money">Mobile Money</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Insurance">Insurance</option>
                        <option value="Check">Check</option>
                        <option value="Online">Online</option>
                        <option value="Other">Other</option>
                    </select>
                    @error('payment_method')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason
                    </label>
                    <textarea name="reason" id="reason" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-4 pt-6 border-t border-gray-100">
                    <a href="{{ route('transplant-appointments.index') }}"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>
                        Create Appointment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Auto-fill consultation fee when transplant doctor changes (HR-managed)
    const currentUserRole = @json($normalizedRole);

    function parseMoney(v) {
        const n = parseFloat(String(v ?? '0').replace(',', '.'));
        return Number.isFinite(n) ? n : 0;
    }

    function syncAmountPaidFromFeeIfPaid() {
        const paymentStatusEl = document.getElementById('payment_status');
        const feeInput = document.getElementById('consultation_fee');
        const discountInput = document.getElementById('discount');
        const amountPaidInput = document.getElementById('amount_paid');
        if (!paymentStatusEl || !feeInput || !amountPaidInput) return;
        if (paymentStatusEl.value === 'Paid') {
            const fee = parseMoney(feeInput.value);
            const discount = parseMoney(discountInput?.value ?? 0);
            const net = Math.max(0, fee - discount);
            amountPaidInput.value = net.toFixed(2);
        }
    }

    function syncTransplantDoctorFee(force = false) {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const feeInput = document.getElementById('consultation_fee');
        if (!doctorSelect || !feeInput) return;

        const paymentStatusEl = document.getElementById('payment_status');
        if (paymentStatusEl && paymentStatusEl.value === 'Free') {
            feeInput.value = '0.00';
            return;
        }

        // Preserve previously entered fee for Admin/HR on initial load (e.g., after validation error)
        if (!force && currentUserRole !== 'receptionist') {
            const currentFee = parseFloat(feeInput.value ?? '0');
            if (Number.isFinite(currentFee) && currentFee > 0) return;
        }

        const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
        const fee = parseFloat(selectedOption?.dataset?.fee ?? '0');
        feeInput.value = Number.isFinite(fee) ? fee.toFixed(2) : '0.00';

        // If payment status is Paid, keep amount_paid in sync with the fee.
        syncAmountPaidFromFeeIfPaid();
    }

    // Show/hide payment fields based on payment status
    document.getElementById('payment_status').addEventListener('change', function() {
        const status = this.value;
        const amountPaidSection = document.getElementById('amount_paid_section');
        const financialAccountSection = document.getElementById('financial_account_section');
        const paymentMethodSection = document.getElementById('payment_method_section');
        const amountPaidInput = document.getElementById('amount_paid');
        const feeInput = document.getElementById('consultation_fee');
        const discountInput = document.getElementById('discount');
        const financialAccountId = document.getElementById('financial_account_id');
        const paymentMethod = document.getElementById('payment_method');

        const isCollecting = (status === 'Paid' || status === 'Partial');
        const isFree = (status === 'Free');

        // Handle Free: force fee to 0 on UI (server also enforces)
        if (isFree && feeInput) {
            feeInput.value = '0.00';
            // keep receptionist readonly behavior; for others, temporarily lock to match Free semantics
            feeInput.readOnly = true;
            if (discountInput) discountInput.value = '0.00';
        } else if (feeInput) {
            feeInput.readOnly = (currentUserRole === 'receptionist');
        }

        if (isCollecting) {
            amountPaidSection.style.display = 'block';
            financialAccountSection.style.display = 'block';
            paymentMethodSection.style.display = 'block';
            if (financialAccountId) financialAccountId.required = true;
            if (paymentMethod) paymentMethod.required = true;

            // Auto-fill Amount Paid when status is Paid
            if (status === 'Paid' && amountPaidInput && feeInput) {
                const fee = parseMoney(feeInput.value);
                const discount = parseMoney(discountInput?.value ?? 0);
                const net = Math.max(0, fee - discount);
                amountPaidInput.value = net.toFixed(2);
                amountPaidInput.readOnly = true;
            } else if (amountPaidInput) {
                amountPaidInput.readOnly = false;
            }
        } else {
            amountPaidSection.style.display = 'none';
            financialAccountSection.style.display = 'none';
            paymentMethodSection.style.display = 'none';
            if (financialAccountId) financialAccountId.required = false;
            if (paymentMethod) paymentMethod.required = false;

            // Keep data consistent
            if (amountPaidInput) {
                amountPaidInput.readOnly = false;
                amountPaidInput.value = '0';
            }
        }
    });

    // Trigger on page load if payment_status has a value
    document.addEventListener('DOMContentLoaded', function() {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        if (doctorSelect) {
            doctorSelect.addEventListener('change', () => syncTransplantDoctorFee(true));
            // Initial fill (handles old input / preselected doctor)
            syncTransplantDoctorFee();
        }

        const paymentStatus = document.getElementById('payment_status');
        if (paymentStatus.value) {
            paymentStatus.dispatchEvent(new Event('change'));
        }

        // If the fee was changed (Admin/HR), keep paid amount synced when status is Paid.
        const feeInput = document.getElementById('consultation_fee');
        const discountInput = document.getElementById('discount');
        if (feeInput) {
            feeInput.addEventListener('input', syncAmountPaidFromFeeIfPaid);
        }
        if (discountInput) {
            discountInput.addEventListener('input', syncAmountPaidFromFeeIfPaid);
        }
    });
</script>
@endsection


