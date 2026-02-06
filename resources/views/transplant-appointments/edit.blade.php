@extends('layouts.app')

@section('content')
<div class="py-8">
    @php
        $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
    @endphp
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Edit Transplant Appointment</h1>
                    <p class="text-sm text-gray-500">Update appointment details.</p>
                </div>
                <a href="{{ route('transplant-appointments.show', $transplantAppointment) }}" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Details
                </a>
            </div>

            <form action="{{ route('transplant-appointments.update', $transplantAppointment) }}" method="POST" class="px-6 py-8 space-y-6">
                @csrf
                @method('PUT')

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
                                    @selected(old('patient_id', $transplantAppointment->patient_id) == $patient->id)>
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
                                    @selected(old('transplant_doctor_id', $transplantAppointment->transplant_doctor_id) == $doctor->id)>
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
                           value="{{ old('appointment_date', optional($transplantAppointment->appointment_date)->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('appointment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Consultation Fee -->
                <div>
                    <label for="consultation_fee" class="block text-sm font-medium text-gray-700 mb-2">
                        Consultation Fee <span class="text-red-500">*</span>
                        <span class="text-xs text-gray-500">(Auto from doctor, editable by Admin/HR)</span>
                    </label>
                    <input type="number" name="consultation_fee" id="consultation_fee" required
                           step="0.01" min="0" value="{{ old('consultation_fee', $transplantAppointment->consultation_fee ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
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
                           step="0.01" min="0"
                           value="{{ old('discount', $transplantAppointment->discount ?? 0) }}"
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
                        @php $pay = old('payment_status', $transplantAppointment->payment_status ?? 'Unpaid'); @endphp
                        <option value="Unpaid" @selected($pay === 'Unpaid')>Unpaid</option>
                        <option value="Paid" @selected($pay === 'Paid')>Paid</option>
                        <option value="Partial" @selected($pay === 'Partial')>Partial</option>
                        <option value="Cancelled" @selected($pay === 'Cancelled')>Cancelled</option>
                        <option value="Free" @selected($pay === 'Free')>Free</option>
                    </select>
                    @error('payment_status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Amount Paid (conditional) -->
                <div id="amount_paid_section" style="display:none;">
                    <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-2">
                        Amount Paid
                    </label>
                    <input type="number" name="amount_paid" id="amount_paid"
                           step="0.01" min="0"
                           value="{{ old('amount_paid', $transplantAppointment->amount_paid ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('amount_paid')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">
                        Note: decreasing paid amount is not supported (refund flow not implemented).
                    </p>
                </div>

                <!-- Financial Account (conditional) -->
                <div id="financial_account_section" style="display:none;">
                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Financial Account <span class="text-red-500">*</span>
                    </label>
                    <select name="financial_account_id" id="financial_account_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('financial_account_id', $transplantAppointment->financial_account_id) == $account->id)>
                                {{ $account->account_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('financial_account_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Method (conditional) -->
                <div id="payment_method_section" style="display:none;">
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" id="payment_method"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Method --</option>
                        @php $pm = old('payment_method', $transplantAppointment->payment_method); @endphp
                        <option value="Cash" @selected($pm === 'Cash')>Cash</option>
                        <option value="Card" @selected($pm === 'Card')>Card</option>
                        <option value="Mobile Money" @selected($pm === 'Mobile Money')>Mobile Money</option>
                        <option value="Bank Transfer" @selected($pm === 'Bank Transfer')>Bank Transfer</option>
                        <option value="Insurance" @selected($pm === 'Insurance')>Insurance</option>
                        <option value="Check" @selected($pm === 'Check')>Check</option>
                        <option value="Online" @selected($pm === 'Online')>Online</option>
                        <option value="Other" @selected($pm === 'Other')>Other</option>
                    </select>
                    @error('payment_method')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        @foreach(\App\Models\TransplantAppointment::STATUS_OPTIONS as $status)
                            <option value="{{ $status }}" @selected(old('status', $transplantAppointment->status) == $status)>
                                {{ str_replace('_', ' ', ucfirst($status)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason
                    </label>
                    <textarea name="reason" id="reason" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('reason', $transplantAppointment->reason) }}</textarea>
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
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('notes', $transplantAppointment->notes) }}</textarea>
                    @error('notes')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-4 pt-6 border-t border-gray-100">
                    <a href="{{ route('transplant-appointments.show', $transplantAppointment) }}"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Convenience: when doctor changes, default fee if current fee is empty/0
    const currentUserRole = @json($normalizedRole);

    function syncFeeOnEdit() {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const feeInput = document.getElementById('consultation_fee');
        if (!doctorSelect || !feeInput) return;

        const paymentStatus = document.getElementById('payment_status');
        if (paymentStatus && paymentStatus.value === 'Free') {
            feeInput.value = '0.00';
            feeInput.readOnly = true;
            return;
        }

        const currentFee = parseFloat(feeInput.value ?? '0');
        if (Number.isFinite(currentFee) && currentFee > 0) return;

        const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
        const fee = parseFloat(selectedOption?.dataset?.fee ?? '0');
        feeInput.value = Number.isFinite(fee) ? fee.toFixed(2) : '0.00';

        // If payment status is Paid, keep amount_paid synced to fee.
        const paymentStatus = document.getElementById('payment_status');
        const amountPaid = document.getElementById('amount_paid');
        if (paymentStatus && amountPaid && paymentStatus.value === 'Paid') {
            const discountEl = document.getElementById('discount');
            const feeVal = parseFloat(feeInput.value || '0');
            const discountVal = parseFloat(discountEl?.value || '0');
            const net = Math.max(0, (Number.isFinite(feeVal) ? feeVal : 0) - (Number.isFinite(discountVal) ? discountVal : 0));
            amountPaid.value = net.toFixed(2);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const feeInput = document.getElementById('consultation_fee');
        const discountInput = document.getElementById('discount');
        const paymentStatus = document.getElementById('payment_status');
        const amountPaidSection = document.getElementById('amount_paid_section');
        const financialAccountSection = document.getElementById('financial_account_section');
        const paymentMethodSection = document.getElementById('payment_method_section');
        const amountPaidInput = document.getElementById('amount_paid');
        const financialAccountId = document.getElementById('financial_account_id');
        const paymentMethod = document.getElementById('payment_method');

        function parseMoney(v) {
            const n = parseFloat(String(v ?? '0').replace(',', '.'));
            return Number.isFinite(n) ? n : 0;
        }

        // Receptionist cannot change fee
        if (currentUserRole === 'receptionist' && feeInput) {
            feeInput.readOnly = true;
        }

        if (doctorSelect) {
            doctorSelect.addEventListener('change', syncFeeOnEdit);
        }

        function updatePaymentFields() {
            if (!paymentStatus) return;
            const status = paymentStatus.value;
            const show = (status === 'Paid' || status === 'Partial');
            const isFree = (status === 'Free');
            if (amountPaidSection) amountPaidSection.style.display = show ? 'block' : 'none';
            if (financialAccountSection) financialAccountSection.style.display = show ? 'block' : 'none';
            if (paymentMethodSection) paymentMethodSection.style.display = show ? 'block' : 'none';

            if (financialAccountId) financialAccountId.required = show;
            if (paymentMethod) paymentMethod.required = show;

            // Fee behavior for Free
            if (isFree && feeInput) {
                feeInput.value = '0.00';
                feeInput.readOnly = true;
                if (discountInput) discountInput.value = '0.00';
            } else if (feeInput) {
                feeInput.readOnly = (currentUserRole === 'receptionist');
            }

            if (status === 'Paid' && amountPaidInput && feeInput) {
                const fee = parseMoney(feeInput.value);
                const discount = parseMoney(discountInput?.value ?? 0);
                const net = Math.max(0, fee - discount);
                amountPaidInput.value = net.toFixed(2);
                amountPaidInput.readOnly = true;
            } else if (amountPaidInput) {
                amountPaidInput.readOnly = false;
            }

            if (!show && amountPaidInput) {
                amountPaidInput.value = '0';
            }
        }

        if (paymentStatus) {
            paymentStatus.addEventListener('change', updatePaymentFields);
            updatePaymentFields();
        }

        if (feeInput) {
            feeInput.addEventListener('input', () => {
                if (paymentStatus && paymentStatus.value === 'Paid') {
                    updatePaymentFields();
                }
            });
        }
        if (discountInput) {
            discountInput.addEventListener('input', () => {
                if (paymentStatus && paymentStatus.value === 'Paid') {
                    updatePaymentFields();
                }
            });
        }
    });
</script>
@endsection


