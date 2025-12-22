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

        <h1 class="text-2xl font-bold mb-6">Schedule Appointment</h1>
        
        <!-- Follow-Up Status Banner -->
        <div id="follow-up-status-banner" class="mb-6" style="display: none;"></div>
        
        <form action="{{ route('appointments.store') }}" method="POST" class="bg-white shadow rounded-lg p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                    <select name="patient_id" id="patient_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">Select Patient</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $prefillPatientId ?? null) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department <span class="text-red-500">*</span></label>
                    <select name="department_id" id="department_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">Select Department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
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
                               value="${{ number_format(old('consultation_fee', 0), 2) }}" readonly>
                        <input type="hidden" name="consultation_fee" id="consultation_fee" value="{{ old('consultation_fee', 0) }}">
                        <span class="absolute inset-y-0 right-3 flex items-center text-gray-400 text-sm" id="fee_label">Auto</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Managed by HR, automatically applied when a doctor is selected.</p>
                </div>

                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-1">Date & Time <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="appointment_date" id="appointment_date" value="{{ old('appointment_date') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('appointment_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
                    <input type="text" name="reason" id="reason" value="{{ old('reason') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="notes" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes') }}</textarea>
                </div>

                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_emergency" id="is_emergency" value="1" 
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm">Emergency Appointment</span>
                    </label>
                </div>

                <div>
                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status <span class="text-red-500">*</span></label>
                    <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="Paid" @selected(old('payment_status', 'Paid') === 'Paid')>Paid</option>
                        <option value="Unpaid" @selected(old('payment_status') === 'Unpaid')>Unpaid</option>
                        <option value="Partial" @selected(old('payment_status') === 'Partial')>Partial</option>
                        <option value="Free" @selected(old('payment_status') === 'Free')>Free</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Select the payment status for this appointment.</p>
                    @error('payment_status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div id="amount_paid_section" style="display: none;">
                    <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-1">Amount Paid</label>
                    <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0" 
                           value="{{ old('amount_paid', 0) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-gray-500 mt-1">Enter the amount paid (for partial payments).</p>
                    @error('amount_paid') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div id="financial_account_section" style="display: none;">
                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Select Account <span class="text-red-500">*</span>
                    </label>
                    <select name="financial_account_id" 
                            id="financial_account_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md @error('financial_account_id') border-red-500 @enderror">
                        <option value="">-- Select Account --</option>
                        @foreach(\App\Models\FinancialAccount::where('status', 'active')->orderBy('account_name')->get() as $account)
                            <option value="{{ $account->id }}" 
                                    @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }} ({{ $account->account_type }}) - Balance: ${{ number_format($account->current_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited.</p>
                    @error('financial_account_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                <a href="{{ route('appointments.index') }}" class="px-4 py-2 border border-gray-300 rounded-md">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Schedule</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const departments = @json($departments);
    const doctorSelect = document.getElementById('doctor_id');
    const departmentSelect = document.getElementById('department_id');
    const consultationFeeDisplay = document.getElementById('consultation_fee_display');
    const consultationFeeInput = document.getElementById('consultation_fee');
    const preselectedDoctor = @json(old('doctor_id'));

    function renderDoctorOptions(departmentId) {
        doctorSelect.innerHTML = '<option value="">Select Doctor</option>';

        if (!departmentId) {
            updateFeeValue(0);
            return;
        }

        const selectedDepartment = departments.find(d => d.id == departmentId);
        if (!selectedDepartment || !selectedDepartment.doctors) {
            updateFeeValue(0);
            return;
        }

        selectedDepartment.doctors.forEach(doctor => {
            const option = document.createElement('option');
            option.value = doctor.id;
            option.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name + ' — $' + parseFloat(doctor.consultation_fee ?? 0).toFixed(2);
            option.dataset.fee = doctor.consultation_fee ?? 0;
            doctorSelect.appendChild(option);
        });

        if (preselectedDoctor) {
            doctorSelect.value = preselectedDoctor;
            const selected = doctorSelect.options[doctorSelect.selectedIndex];
            if (selected) {
                updateFeeValue(selected.dataset.fee);
            }
        }
    }

    function updateFeeValue(value, isFree = false) {
        const fee = isFree ? 0 : (parseFloat(value ?? 0) || 0);
        consultationFeeDisplay.value = fee === 0 && isFree ? 'FREE' : '$' + fee.toFixed(2);
        consultationFeeInput.value = fee.toFixed(2);
        
        const feeLabel = document.getElementById('fee_label');
        if (feeLabel) {
            feeLabel.textContent = isFree ? 'FREE' : 'Auto';
        }
    }

    const paymentStatusSelect = document.getElementById('payment_status');
    const amountPaidSection = document.getElementById('amount_paid_section');
    const amountPaidInput = document.getElementById('amount_paid');

    const financialAccountSection = document.getElementById('financial_account_section');
    const financialAccountSelect = document.getElementById('financial_account_id');

    function handlePaymentStatusChange() {
        const paymentStatus = paymentStatusSelect.value;
        
        if (paymentStatus === 'Free') {
            updateFeeValue(0, true);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
        } else if (paymentStatus === 'Unpaid') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
        } else if (paymentStatus === 'Partial') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            amountPaidSection.style.display = 'block';
            financialAccountSection.style.display = 'block';
            if (financialAccountSelect) financialAccountSelect.setAttribute('required', 'required');
            if (!amountPaidInput.value || amountPaidInput.value == 0) {
                amountPaidInput.value = (doctorFee / 2).toFixed(2);
            }
        } else { // Paid
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            amountPaidSection.style.display = 'none';
            financialAccountSection.style.display = 'block';
            if (financialAccountSelect) financialAccountSelect.setAttribute('required', 'required');
            amountPaidInput.value = doctorFee.toFixed(2);
        }
    }

    if (paymentStatusSelect) {
        paymentStatusSelect.addEventListener('change', handlePaymentStatusChange);
    }

    departmentSelect.addEventListener('change', (event) => {
        renderDoctorOptions(event.target.value);
        if (paymentStatusSelect) {
            handlePaymentStatusChange();
        }
    });

    doctorSelect.addEventListener('change', (event) => {
        const paymentStatus = paymentStatusSelect ? paymentStatusSelect.value : 'Paid';
        if (paymentStatus !== 'Free') {
            const selectedOption = event.target.options[event.target.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            if (paymentStatus === 'Paid') {
                amountPaidInput.value = doctorFee.toFixed(2);
            } else if (paymentStatus === 'Partial' && (!amountPaidInput.value || amountPaidInput.value == 0)) {
                amountPaidInput.value = (doctorFee / 2).toFixed(2);
            }
        }
        
        // Check follow-up status when both patient and doctor are selected
        checkFollowUpStatus();
    });
    
    // Also check when patient changes
    const patientSelect = document.getElementById('patient_id');
    if (patientSelect) {
        patientSelect.addEventListener('change', checkFollowUpStatus);
    }
    
    // Function to check follow-up status
    function checkFollowUpStatus() {
        const patientId = patientSelect ? patientSelect.value : null;
        const doctorId = doctorSelect ? doctorSelect.value : null;
        const banner = document.getElementById('follow-up-status-banner');
        
        if (!patientId || !doctorId) {
            banner.style.display = 'none';
            return;
        }
        
        fetch(`/api/check-follow-up-status?patient_id=${patientId}&doctor_id=${doctorId}`)
            .then(response => response.json())
            .then(data => {
                if (data.is_valid) {
                    // Valid follow-up - Show success banner
                    banner.innerHTML = `
                        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-lg">
                            <div class="flex items-start">
                                <i class="fas fa-check-circle text-2xl mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg mb-1">✅ Valid Follow-Up Detected</h3>
                                    <p class="text-sm mb-2">This patient has a valid follow-up period. <strong>NO CONSULTATION FEE REQUIRED.</strong></p>
                                    <div class="text-xs space-y-1 bg-green-50 p-3 rounded">
                                        <div><strong>Last Visit:</strong> ${formatDate(data.appointment.appointment_date)}</div>
                                        <div><strong>Instructions:</strong> ${data.appointment.follow_up_instructions || 'Follow-up visit'}</div>
                                        <div><strong>Valid Until:</strong> ${formatDate(data.appointment.follow_up_date)}</div>
                                        <div><strong>Days Remaining:</strong> ${data.days_remaining} days</div>
                                    </div>
                                    <p class="text-xs mt-2 italic">The system will automatically mark this as a FREE follow-up appointment.</p>
                                </div>
                            </div>
                        </div>
                    `;
                    banner.style.display = 'block';
                    
                    // Auto-set payment status to Free
                    if (paymentStatusSelect) {
                        paymentStatusSelect.value = 'Free';
                        handlePaymentStatusChange();
                    }
                } else if (data.is_expired) {
                    // Expired follow-up - Show warning banner
                    banner.innerHTML = `
                        <div class="bg-amber-100 border-l-4 border-amber-500 text-amber-800 p-4 rounded shadow-lg">
                            <div class="flex items-start">
                                <i class="fas fa-exclamation-triangle text-2xl mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg mb-1">⚠️ Follow-Up Period Expired</h3>
                                    <p class="text-sm mb-2">This patient's follow-up period has expired. <strong>NORMAL CONSULTATION FEE APPLIES.</strong></p>
                                    <div class="text-xs space-y-1 bg-amber-50 p-3 rounded">
                                        <div><strong>Last Visit:</strong> ${formatDate(data.appointment.appointment_date)}</div>
                                        <div><strong>Instructions:</strong> ${data.appointment.follow_up_instructions || 'N/A'}</div>
                                        <div><strong>Expired On:</strong> ${formatDate(data.appointment.follow_up_date)}</div>
                                        <div class="text-red-600"><strong>Status:</strong> Expired (${Math.abs(data.days_remaining)} days ago)</div>
                                    </div>
                                    <p class="text-xs mt-2 italic">This will be treated as a new appointment with regular fees.</p>
                                </div>
                            </div>
                        </div>
                    `;
                    banner.style.display = 'block';
                } else {
                    // No follow-up - hide banner
                    banner.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error checking follow-up status:', error);
                banner.style.display = 'none';
            });
    }
    
    // Helper function to format dates
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    // Initialize on load
    if (departmentSelect.value) {
        renderDoctorOptions(departmentSelect.value);
    } else {
        updateFeeValue(0);
    }
    
    // Initialize payment status handler
    if (paymentStatusSelect) {
        handlePaymentStatusChange();
    }
});
</script>
@endsection
