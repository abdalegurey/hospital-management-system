@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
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

        <h1 class="text-2xl font-bold mb-6">Edit Appointment</h1>
        
        <form action="{{ route('appointments.update', $appointment) }}" method="POST" class="bg-white shadow rounded-lg p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                    <select name="patient_id" id="patient_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" {{ (old('patient_id', $appointment->patient_id) == $patient->id) ? 'selected' : '' }}>
                                {{ $patient->first_name }} {{ $patient->last_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department <span class="text-red-500">*</span></label>
                    <select name="department_id" id="department_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ (old('department_id', $appointment->department_id ?? null) == $department->id) ? 'selected' : '' }}>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-1">Doctor <span class="text-red-500">*</span></label>
                    <select name="doctor_id" id="doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">Select Doctor</option>
                    </select>
                    @error('doctor_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="consultation_fee_display" class="block text-sm font-medium text-gray-700 mb-1">Consultation Fee</label>
                    <div class="relative">
                        <input type="text" id="consultation_fee_display"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 text-gray-700"
                               value="{{ (old('payment_status', $appointment->payment_status) === 'Free') ? 'FREE' : '$' . number_format(old('consultation_fee', $appointment->consultation_fee ?? 0), 2) }}" readonly>
                        <input type="hidden" name="consultation_fee" id="consultation_fee" value="{{ old('consultation_fee', $appointment->consultation_fee ?? 0) }}">
                        <span class="absolute inset-y-0 right-3 flex items-center text-gray-400 text-sm" id="fee_label">
                            {{ (old('payment_status', $appointment->payment_status) === 'Free') ? 'FREE' : 'Auto' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Managed by HR, automatically applied when a doctor is selected.</p>
                </div>

                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-1">Date & Time <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="appointment_date" id="appointment_date"
                           value="{{ old('appointment_date', optional($appointment->appointment_date)->format('Y-m-d\TH:i')) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('appointment_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
                    <input type="text" name="reason" id="reason" value="{{ old('reason', $appointment->reason) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes', $appointment->notes) }}</textarea>
                </div>

                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_emergency" id="is_emergency" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                               {{ old('is_emergency', $appointment->is_emergency) ? 'checked' : '' }}>
                        <span class="ml-2 text-sm">Emergency Appointment</span>
                    </label>
                </div>

                <div>
                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status <span class="text-red-500">*</span></label>
                    <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="Paid" @selected(old('payment_status', $appointment->payment_status ?? 'Paid') === 'Paid')>Paid</option>
                        <option value="Unpaid" @selected(old('payment_status', $appointment->payment_status) === 'Unpaid')>Unpaid</option>
                        <option value="Partial" @selected(old('payment_status', $appointment->payment_status) === 'Partial')>Partial</option>
                        <option value="Free" @selected(old('payment_status', $appointment->payment_status) === 'Free')>Free</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Select the payment status for this appointment.</p>
                    @error('payment_status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div id="amount_paid_section" style="display: {{ (old('payment_status', $appointment->payment_status) === 'Partial') ? 'block' : 'none' }};">
                    <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-1">Amount Paid</label>
                    <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0" 
                           value="{{ old('amount_paid', $appointment->amount_paid ?? 0) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-gray-500 mt-1">Enter the amount paid (for partial payments).</p>
                    @error('amount_paid') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Financial Account Selection (Required for Paid/Partial payments) -->
                <div id="financial_account_section" style="display: {{ in_array(old('payment_status', $appointment->payment_status), ['Paid', 'Partial']) ? 'block' : 'none' }};">
                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Financial Account 
                        <span class="text-red-500" id="account_required">*</span>
                    </label>
                    <select name="financial_account_id" id="financial_account_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">-- Select Account --</option>
                        @if(isset($accounts) && $accounts->count() > 0)
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" 
                                        {{ old('financial_account_id', $appointment->financial_account_id) == $account->id ? 'selected' : '' }}
                                        data-balance="{{ $account->current_balance }}">
                                    {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                                </option>
                            @endforeach
                        @else
                            <option value="" disabled>No active accounts available</option>
                        @endif
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Select the account where payment will be deposited.</p>
                    @error('financial_account_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                <a href="{{ route('appointments.index') }}" class="px-4 py-2 border border-gray-300 rounded-md">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const departments = @json($departmentsData ?? $departments);
    const departmentsList = Array.isArray(departments) ? departments : Object.values(departments || {});
    const doctorsByDepartmentUrlTemplate = @json(route('appointments.department-doctors', ['department' => '__DEPARTMENT__']));
    const doctorSelect = document.getElementById('doctor_id');
    const departmentSelect = document.getElementById('department_id');
    const consultationFeeDisplay = document.getElementById('consultation_fee_display');
    const consultationFeeInput = document.getElementById('consultation_fee');
    const paymentStatusSelect = document.getElementById('payment_status');
    const amountPaidSection = document.getElementById('amount_paid_section');
    const amountPaidInput = document.getElementById('amount_paid');
    const financialAccountSection = document.getElementById('financial_account_section');
    const financialAccountSelect = document.getElementById('financial_account_id');
    const accountRequired = document.getElementById('account_required');
    let selectedDoctorId = @json(old('doctor_id', $appointment->doctor_id));
    const currentPaymentStatus = @json(old('payment_status', $appointment->payment_status ?? 'Paid'));

    function updateFeeDisplay(value, isFree = false) {
        const fee = isFree ? 0 : (parseFloat(value ?? 0) || 0);
        consultationFeeDisplay.value = fee === 0 && isFree ? 'FREE' : '$' + fee.toFixed(2);
        consultationFeeInput.value = fee.toFixed(2);
        
        const feeLabel = document.getElementById('fee_label');
        if (feeLabel) {
            feeLabel.textContent = isFree ? 'FREE' : 'Auto';
        }
    }

    function handlePaymentStatusChange() {
        const paymentStatus = paymentStatusSelect.value;
        
        if (paymentStatus === 'Free') {
            updateFeeDisplay(0, true);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            // Hide financial account for Free
            if (financialAccountSection) financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
            if (accountRequired) accountRequired.style.display = 'none';
        } else if (paymentStatus === 'Unpaid') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : parseFloat(consultationFeeInput.value) || 0;
            updateFeeDisplay(doctorFee, false);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            // Hide financial account for Unpaid
            if (financialAccountSection) financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
            if (accountRequired) accountRequired.style.display = 'none';
        } else if (paymentStatus === 'Partial') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : parseFloat(consultationFeeInput.value) || 0;
            updateFeeDisplay(doctorFee, false);
            amountPaidSection.style.display = 'block';
            if (!amountPaidInput.value || amountPaidInput.value == 0) {
                amountPaidInput.value = (doctorFee / 2).toFixed(2);
            }
            // Show financial account for Partial (required)
            if (financialAccountSection) financialAccountSection.style.display = 'block';
            if (financialAccountSelect) financialAccountSelect.setAttribute('required', 'required');
            if (accountRequired) accountRequired.style.display = 'inline';
        } else { // Paid
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : parseFloat(consultationFeeInput.value) || 0;
            updateFeeDisplay(doctorFee, false);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = doctorFee.toFixed(2);
            // Show financial account for Paid (required)
            if (financialAccountSection) financialAccountSection.style.display = 'block';
            if (financialAccountSelect) financialAccountSelect.setAttribute('required', 'required');
            if (accountRequired) accountRequired.style.display = 'inline';
        }
    }

    if (paymentStatusSelect) {
        paymentStatusSelect.addEventListener('change', handlePaymentStatusChange);
    }

    // Initialize payment status on page load
    if (paymentStatusSelect && financialAccountSection) {
        handlePaymentStatusChange();
    }

    async function populateDoctors(preferredDoctorId = null) {
        const departmentId = departmentSelect.value;
        doctorSelect.innerHTML = '<option value="">Select Doctor</option>';
        doctorSelect.disabled = false;

        if (!departmentId) {
            doctorSelect.disabled = true;
            return;
        }

        let departmentDoctors = [];

        // Prefer preloaded data from controller to avoid AJAX/network/cache issues.
        const selectedDept = departmentsList.find(dept => Number(dept.id) === Number(departmentId));
        const preloadedDoctors = selectedDept?.doctors ?? [];
        departmentDoctors = Array.isArray(preloadedDoctors) ? preloadedDoctors : Object.values(preloadedDoctors || {});

        // Fallback to AJAX only when preloaded department doctors are empty.
        if (!departmentDoctors.length) {
            try {
                const url = doctorsByDepartmentUrlTemplate.replace('__DEPARTMENT__', encodeURIComponent(departmentId));
                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) {
                    throw new Error('Failed to load doctors. HTTP ' + response.status);
                }
                const payload = await response.json();
                const rawDoctors = Array.isArray(payload) ? payload : (payload?.doctors ?? []);
                departmentDoctors = Array.isArray(rawDoctors) ? rawDoctors : Object.values(rawDoctors || {});
            } catch (error) {
                console.error('Failed loading doctors from server:', error);
            }
        }

        if (!departmentDoctors.length) {
            doctorSelect.disabled = true;
            return;
        }

        let hasSelectedDoctor = false;
        const preferredId = preferredDoctorId !== null ? preferredDoctorId : selectedDoctorId;

        departmentDoctors.forEach(doctor => {
            const option = document.createElement('option');
            option.value = doctor.id;
            option.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name + ' — $' + parseFloat(doctor.consultation_fee ?? 0).toFixed(2);
            option.dataset.fee = doctor.consultation_fee ?? 0;
            if (preferredId !== null && Number(doctor.id) === Number(preferredId)) {
                option.selected = true;
                hasSelectedDoctor = true;
                const paymentStatus = paymentStatusSelect ? paymentStatusSelect.value : currentPaymentStatus;
                if (paymentStatus !== 'Free') {
                    updateFeeDisplay(option.dataset.fee, false);
                }
            }
            doctorSelect.appendChild(option);
        });

        // If no preferred doctor exists in the selected department, auto-select the first doctor.
        if (!hasSelectedDoctor && doctorSelect.options.length > 1) {
            doctorSelect.selectedIndex = 1;
            selectedDoctorId = doctorSelect.value;
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const paymentStatus = paymentStatusSelect ? paymentStatusSelect.value : currentPaymentStatus;
            if (paymentStatus !== 'Free' && selectedOption) {
                updateFeeDisplay(selectedOption.dataset.fee ?? 0, false);
            }
        }
        
        // Initialize payment status handler after doctors are loaded
        if (paymentStatusSelect) {
            handlePaymentStatusChange();
        }
    }

    departmentSelect.addEventListener('change', () => {
        // Reset sticky doctor selection so department change really updates doctor field.
        selectedDoctorId = null;
        populateDoctors(null);
    });
    doctorSelect.addEventListener('change', event => {
        selectedDoctorId = event.target.value || null;
        const paymentStatus = paymentStatusSelect ? paymentStatusSelect.value : 'Paid';
        if (paymentStatus !== 'Free') {
            const fee = event.target.options[event.target.selectedIndex]?.dataset.fee ?? (parseFloat(consultationFeeInput.value) || 0);
            updateFeeDisplay(fee, false);
            if (paymentStatus === 'Paid') {
                amountPaidInput.value = fee.toFixed(2);
            } else if (paymentStatus === 'Partial' && (!amountPaidInput.value || amountPaidInput.value == 0)) {
                amountPaidInput.value = (fee / 2).toFixed(2);
            }
        }
    });

    // Initialize doctors on page load
    // First, try to get department from select value
    let departmentIdToUse = departmentSelect.value;
    
    // If no value, try to get from appointment data
    if (!departmentIdToUse) {
        const appointmentDepartmentId = @json($appointment->department_id);
        if (appointmentDepartmentId) {
            departmentIdToUse = appointmentDepartmentId;
            departmentSelect.value = appointmentDepartmentId;
        }
    }
    
    // Populate doctors immediately if we have a department
    if (departmentIdToUse) {
        populateDoctors(selectedDoctorId);
    }
    
    // Also try after a short delay as fallback
    setTimeout(() => {
        if (departmentSelect.value && doctorSelect.options.length <= 1) {
            populateDoctors(selectedDoctorId);
        }
    }, 100);
});
</script>
@endsection


