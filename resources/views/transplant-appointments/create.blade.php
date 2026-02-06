@extends('layouts.app')

@section('content')
<div class="py-8">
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
                        @if(auth()->user()->role === 'Receptionist')
                            <span class="text-xs text-gray-500">(Set by Admin/HR_Manager)</span>
                        @endif
                    </label>
                    <input type="number" name="consultation_fee" id="consultation_fee" required
                           step="0.01" min="0" value="{{ old('consultation_fee', 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           @if(auth()->user()->role === 'Receptionist') readonly @endif>
                    @error('consultation_fee')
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
    const currentUserRole = @json(auth()->user()->role);

    function syncTransplantDoctorFee(force = false) {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const feeInput = document.getElementById('consultation_fee');
        if (!doctorSelect || !feeInput) return;

        // Preserve previously entered fee for Admin/HR on initial load (e.g., after validation error)
        if (!force && currentUserRole !== 'Receptionist') {
            const currentFee = parseFloat(feeInput.value ?? '0');
            if (Number.isFinite(currentFee) && currentFee > 0) return;
        }

        const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
        const fee = parseFloat(selectedOption?.dataset?.fee ?? '0');
        feeInput.value = Number.isFinite(fee) ? fee.toFixed(2) : '0.00';
    }

    // Show/hide payment fields based on payment status
    document.getElementById('payment_status').addEventListener('change', function() {
        const status = this.value;
        const amountPaidSection = document.getElementById('amount_paid_section');
        const financialAccountSection = document.getElementById('financial_account_section');
        const paymentMethodSection = document.getElementById('payment_method_section');

        if (status === 'Paid' || status === 'Partial') {
            amountPaidSection.style.display = 'block';
            financialAccountSection.style.display = 'block';
            paymentMethodSection.style.display = 'block';
            document.getElementById('financial_account_id').required = true;
            document.getElementById('payment_method').required = true;
        } else {
            amountPaidSection.style.display = 'none';
            financialAccountSection.style.display = 'none';
            paymentMethodSection.style.display = 'none';
            document.getElementById('financial_account_id').required = false;
            document.getElementById('payment_method').required = false;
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
    });
</script>
@endsection


