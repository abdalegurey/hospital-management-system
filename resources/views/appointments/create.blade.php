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

                <div id="payment_method_section" style="display: none;">
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" 
                            id="payment_method"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md @error('payment_method') border-red-500 @enderror">
                        <option value="">-- Select Payment Method --</option>
                        <option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option>
                        <option value="Card" @selected(old('payment_method') === 'Card')>Card</option>
                        <option value="Mobile Money" @selected(old('payment_method') === 'Mobile Money')>Mobile Money</option>
                        <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
                        <option value="Insurance" @selected(old('payment_method') === 'Insurance')>Insurance</option>
                        <option value="Check" @selected(old('payment_method') === 'Check')>Check</option>
                        <option value="Online" @selected(old('payment_method') === 'Online')>Online</option>
                        <option value="Other" @selected(old('payment_method') === 'Other')>Other</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Select how the patient is paying.</p>
                    @error('payment_method')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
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
                        @foreach(\App\Models\FinancialAccount::where('status', 'active')->where('account_type', 'Bank and Cash')->orderBy('account_name')->get() as $account)
                            <option value="{{ $account->id }}" 
                                    @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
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
    // Use the clean departmentsData structure from backend
    const departments = @json($departmentsData ?? $departments);
    const doctorSelect = document.getElementById('doctor_id');
    const departmentSelect = document.getElementById('department_id');
    const consultationFeeDisplay = document.getElementById('consultation_fee_display');
    const consultationFeeInput = document.getElementById('consultation_fee');
    const preselectedDoctor = @json(old('doctor_id'));

    // Debug: Log departments data to console
    console.log('=== ALL DEPARTMENTS DATA ===');
    console.log('Departments:', departments);
    departments.forEach(dept => {
        console.log(`Department: ${dept.name} (ID: ${dept.id})`);
        console.log(`  Doctors count: ${dept.doctors ? dept.doctors.length : 0}`);
        if (dept.doctors) {
            dept.doctors.forEach(doctor => {
                console.log(`    - ${doctor.first_name} ${doctor.last_name} (Dept ID: ${doctor.department_id}, Fee: $${doctor.consultation_fee})`);
            });
        }
    });

    function renderDoctorOptions(departmentId) {
        doctorSelect.innerHTML = '<option value="">Select Doctor</option>';

        if (!departmentId || departmentId === '') {
            updateFeeValue(0);
            return;
        }

        // Convert departmentId to number for comparison (handle both string and number)
        const departmentIdNum = parseInt(departmentId, 10);
        
        if (isNaN(departmentIdNum)) {
            console.error('Invalid department ID:', departmentId);
            updateFeeValue(0);
            return;
        }
        
        // Find the selected department - try multiple comparison methods to handle type mismatches
        let selectedDepartment = departments.find(d => {
            // Try multiple comparison methods
            const deptIdInt = parseInt(d.id, 10);
            const deptIdStr = String(d.id);
            const inputIdStr = String(departmentId);
            const inputIdInt = parseInt(departmentId, 10);
            
            // Check all possible matches
            return deptIdInt === departmentIdNum || 
                   deptIdInt === inputIdInt ||
                   deptIdStr === inputIdStr ||
                   d.id == departmentId ||
                   d.id == departmentIdNum;
        });
        
        // Debug: Log selected department
        console.log('=== DEPARTMENT SELECTION DEBUG ===');
        console.log('Input Department ID (raw):', departmentId, typeof departmentId);
        console.log('Input Department ID (parsed):', departmentIdNum, typeof departmentIdNum);
        console.log('All Departments:', departments);
        console.log('Selected Department:', selectedDepartment);
        
        if (!selectedDepartment) {
            console.error('❌ Department not found for ID:', departmentIdNum);
            console.log('Available department IDs:', departments.map(d => ({ id: d.id, name: d.name, type: typeof d.id })));
            updateFeeValue(0);
            return;
        }
        
        console.log('✅ Department found:', selectedDepartment.name);
        console.log('Doctors in department:', selectedDepartment.doctors ? selectedDepartment.doctors.length : 0);
        console.log('Doctors data:', selectedDepartment.doctors);
        
        if (!selectedDepartment.doctors || selectedDepartment.doctors.length === 0) {
            console.warn('⚠️ No doctors found for department:', selectedDepartment.name);
            updateFeeValue(0);
            return;
        }

        // CRITICAL: Use the doctors array directly - backend already filtered correctly
        // But double-check to be absolutely sure
        const departmentDoctors = selectedDepartment.doctors.filter(doctor => {
            const doctorDeptId = parseInt(doctor.department_id, 10);
            const expectedDeptId = parseInt(departmentIdNum, 10);
            const matches = doctorDeptId === expectedDeptId;
            
            if (!matches) {
                console.error('❌ Doctor filtered out - department mismatch:', {
                    name: doctor.first_name + ' ' + doctor.last_name,
                    doctorDeptId: doctorDeptId,
                    expectedDeptId: expectedDeptId,
                    doctorRawDeptId: doctor.department_id
                });
            } else {
                console.log('✅ Doctor included:', doctor.first_name + ' ' + doctor.last_name, 'Fee: $' + doctor.consultation_fee);
            }
            
            return matches;
        });
        
        console.log('=== FILTER RESULTS ===');
        console.log('Total doctors in department array:', selectedDepartment.doctors.length);
        console.log('Filtered doctors count:', departmentDoctors.length);
        console.log('Filtered doctors:', departmentDoctors);

        // Debug: Log filtered doctors
        console.log('Filtered Doctors for Department', departmentIdNum, ':', departmentDoctors);

        // Deduplicate by user_id - if same user has multiple records in same department, keep only one
        const uniqueDoctors = [];
        const seenUserIds = new Set();
        
        departmentDoctors.forEach(doctor => {
            const doctorDeptId = parseInt(doctor.department_id);
            // Double-check: Only add if department matches AND we haven't seen this user_id
            if (doctorDeptId === departmentIdNum) {
                if (doctor.user_id) {
                    if (!seenUserIds.has(doctor.user_id)) {
                        seenUserIds.add(doctor.user_id);
                        uniqueDoctors.push(doctor);
                    } else {
                        console.warn('Duplicate user_id filtered:', doctor.user_id, doctor.first_name, doctor.last_name);
                    }
                } else {
                    // If no user_id, add it (edge case - shouldn't happen)
                    uniqueDoctors.push(doctor);
                }
            }
        });
        
        // Debug: Log final unique doctors
        console.log('Final Unique Doctors:', uniqueDoctors);

        // Sort by name for consistency
        uniqueDoctors.sort((a, b) => {
            const nameA = (a.first_name + ' ' + a.last_name).toLowerCase();
            const nameB = (b.first_name + ' ' + b.last_name).toLowerCase();
            return nameA.localeCompare(nameB);
        });

        uniqueDoctors.forEach(doctor => {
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
    const paymentMethodSection = document.getElementById('payment_method_section');
    const paymentMethodSelect = document.getElementById('payment_method');

    const financialAccountSection = document.getElementById('financial_account_section');
    const financialAccountSelect = document.getElementById('financial_account_id');

    function handlePaymentStatusChange() {
        const paymentStatus = paymentStatusSelect.value;
        
        if (paymentStatus === 'Free') {
            updateFeeValue(0, true);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            paymentMethodSection.style.display = 'none';
            if (paymentMethodSelect) paymentMethodSelect.removeAttribute('required');
            financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
        } else if (paymentStatus === 'Unpaid') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            amountPaidSection.style.display = 'none';
            amountPaidInput.value = 0;
            paymentMethodSection.style.display = 'none';
            if (paymentMethodSelect) paymentMethodSelect.removeAttribute('required');
            financialAccountSection.style.display = 'none';
            if (financialAccountSelect) financialAccountSelect.removeAttribute('required');
        } else if (paymentStatus === 'Partial') {
            const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
            const doctorFee = selectedOption ? parseFloat(selectedOption.dataset.fee) : 0;
            updateFeeValue(doctorFee, false);
            amountPaidSection.style.display = 'block';
            paymentMethodSection.style.display = 'block';
            if (paymentMethodSelect) paymentMethodSelect.setAttribute('required', 'required');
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
            paymentMethodSection.style.display = 'block';
            if (paymentMethodSelect) paymentMethodSelect.setAttribute('required', 'required');
            financialAccountSection.style.display = 'block';
            if (financialAccountSelect) financialAccountSelect.setAttribute('required', 'required');
            amountPaidInput.value = doctorFee.toFixed(2);
        }
    }

    if (paymentStatusSelect) {
        paymentStatusSelect.addEventListener('change', handlePaymentStatusChange);
        // Call on page load to set initial state
        handlePaymentStatusChange();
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
