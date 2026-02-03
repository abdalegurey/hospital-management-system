@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Admit Patient</h1>
            <p class="text-gray-600 mt-2">Register a patient for hospital admission</p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow">
            <form method="POST" action="{{ route('admissions.store') }}" class="p-6">
                @csrf

                @if(!empty($prefill['returned_lab_result_id']))
                    <input type="hidden" name="returned_lab_result_id" value="{{ $prefill['returned_lab_result_id'] }}">
                @endif
                @if(!empty($prefill['returned_radiology_result_id']))
                    <input type="hidden" name="returned_radiology_result_id" value="{{ $prefill['returned_radiology_result_id'] }}">
                @endif
                
                {{-- Ensure appointment_id is always submitted if present in URL or prefill --}}
                @php
                    $urlAppointmentId = request()->get('appointment_id');
                    $prefillAppointmentId = $prefill['appointment_id'] ?? null;
                    $appointmentIdValue = old('appointment_id', $prefillAppointmentId ?? $urlAppointmentId);
                @endphp
                @if(!empty($appointmentIdValue))
                    <input type="hidden" name="appointment_id" id="appointment_id_hidden" value="{{ $appointmentIdValue }}">
                @endif

                <!-- Appointment Selection (Optional) -->
                <div class="mb-6">
                    <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Link to Appointment (Optional)
                    </label>
                    <select name="appointment_id" id="appointment_id" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">-- No Appointment --</option>
                        @foreach($appointments ?? [] as $appointment)
                            <option value="{{ $appointment->id }}" 
                                    data-patient-id="{{ $appointment->patient_id }}"
                                    data-doctor-id="{{ $appointment->doctor_id }}"
                                    @selected(old('appointment_id', $prefill['appointment_id'] ?? request()->get('appointment_id')) == $appointment->id)>
                                {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} - 
                                Dr. {{ $appointment->doctor?->first_name ?? '' }} {{ $appointment->doctor?->last_name ?? '' }} - 
                                {{ $appointment->appointment_date->format('M d, Y H:i') }}
                                @if($appointment->global_appointment_code)
                                    ({{ $appointment->global_appointment_code }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Selecting an appointment will auto-fill patient and doctor</p>
                </div>

                <!-- Patient Selection -->
                <div class="mb-6">
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Patient <span class="text-red-500">*</span>
                    </label>
                    <select name="patient_id" id="patient_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('patient_id') border-red-500 @enderror">
                        <option value="">-- Select a Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $prefill['patient_id'] ?? request('patient_id')) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->patient_id ?? $patient->id }})
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Doctor Selection -->
                <div class="mb-6">
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Attending Doctor <span class="text-red-500">*</span>
                    </label>
                    <select name="doctor_id" id="doctor_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('doctor_id') border-red-500 @enderror">
                        <option value="">-- Select Doctor --</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(old('doctor_id', $prefill['doctor_id'] ?? request('doctor_id')) == $doctor->id)>
                                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} - {{ $doctor->specialization ?? 'General' }}
                            </option>
                        @endforeach
                    </select>
                    @error('doctor_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Ward Selection -->
                <div class="mb-6">
                    <label for="ward_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Ward <span class="text-red-500">*</span>
                    </label>
                    <select name="ward_id" id="ward_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('ward_id') border-red-500 @enderror">
                        <option value="">-- Select Ward --</option>
                        @foreach($wards as $ward)
                            @php
                                $wardText = $ward->name . ' (Capacity: ' . $ward->capacity . ', Available: ' . $ward->available_beds;
                                if(in_array(auth()->user()->role, ['Receptionist', 'Admin'])) {
                                    $wardText .= ', Price: $' . number_format($ward->price_per_day ?? 5.00, 2) . '/day';
                                }
                                $wardText .= ')';
                                if(!$ward->hasAvailableBeds()) {
                                    $wardText .= ' - FULL';
                                }
                            @endphp
                            <option value="{{ $ward->id }}" @selected(old('ward_id') == $ward->id) {{ !$ward->hasAvailableBeds() ? 'disabled' : '' }} data-price="{{ $ward->price_per_day ?? 5.00 }}">
                                {{ $wardText }}
                            </option>
                        @endforeach
                    </select>
                    @error('ward_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bed Number -->
                <div class="mb-6">
                    <label for="bed_number" class="block text-sm font-medium text-gray-700 mb-2">
                        Bed Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="bed_number" id="bed_number" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('bed_number') border-red-500 @enderror"
                           placeholder="e.g., A-101"
                           value="{{ old('bed_number') }}">
                    @error('bed_number')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Admission Reason -->
                <div class="mb-6">
                    <label for="reason_for_admission" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Admission <span class="text-red-500">*</span>
                    </label>
                    <textarea name="reason_for_admission" id="reason_for_admission" rows="4" required
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('reason_for_admission') border-red-500 @enderror"
                              placeholder="Enter the clinical reason for admission...">{{ old('reason_for_admission') }}</textarea>
                    @error('reason_for_admission')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Doctor Notes -->
                <div class="mb-6">
                    <label for="doctor_notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Doctor Notes
                    </label>
                    <textarea name="doctor_notes" id="doctor_notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="Additional medical notes...">{{ old('doctor_notes') }}</textarea>
                </div>

                <!-- Admission Date (Doctor MUST enter, MUST NOT enter discharge date) -->
                <div class="mb-6">
                    <label for="admission_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Admission Date @if(auth()->user()->role === 'Doctor')<span class="text-red-500">*</span>@endif
                    </label>
                    <input type="datetime-local" name="admission_date" id="admission_date"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('admission_date') border-red-500 @enderror"
                           value="{{ old('admission_date', now()->format('Y-m-d\TH:i')) }}"
                           @if(auth()->user()->role === 'Doctor') required @endif>
                    <p class="mt-1 text-xs text-gray-500">
                        @if(auth()->user()->role === 'Doctor')
                            <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                            <strong>Note:</strong> Only admission date is required. Discharge will be handled by Receptionist.
                        @else
                            Date when patient starts staying in the ward.
                        @endif
                    </p>
                    @error('admission_date')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Expected Discharge Date (Optional - for reference only) -->
                @if(auth()->user()->role !== 'Doctor')
                <div class="mb-6">
                    <label for="expected_discharge_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Expected Discharge Date (Optional)
                    </label>
                    <input type="datetime-local" name="expected_discharge_date" id="expected_discharge_date"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('expected_discharge_date') border-red-500 @enderror"
                           value="{{ old('expected_discharge_date') }}">
                    <p class="mt-1 text-xs text-gray-500">Estimated discharge date (for reference only). Actual discharge will be handled by Receptionist.</p>
                    @error('expected_discharge_date')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                <!-- Total Days Display (Auto-calculated) -->
                <div class="mb-6 bg-blue-50 rounded-lg p-4 border border-blue-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-sm font-medium text-gray-700">Total Admission Duration:</span>
                            <span id="display-total-days" class="ml-2 text-lg font-bold text-blue-700">0 days</span>
                        </div>
                        <p class="text-xs text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Automatically calculated from admission and discharge dates
                        </p>
                    </div>
                </div>

                <!-- Equipment Usage (optional) -->
                @php
                    $canSeeEquipment = in_array(auth()->user()->role, ['Admin', 'Doctor', 'Receptionist']);
                    $canSeeCosts = in_array(auth()->user()->role, ['Receptionist', 'Admin']);
                @endphp
                @if($canSeeEquipment)
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-2">Equipment Usage</h2>
                    <p class="text-xs text-gray-500 mb-3">
                        @if($canSeeCosts)
                            Select hospital equipment used for this admission. Prices are fixed and cannot be edited here.
                        @else
                            Select hospital equipment used for this admission.
                        @endif
                    </p>

                    <div id="equipment-rows" class="space-y-3">
                        <!-- Rows will be added by JS -->
                    </div>

                    <button type="button" id="add-equipment-row"
                            class="mt-3 inline-flex items-center px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700">
                        <i class="fas fa-plus mr-1"></i>Add Equipment
                    </button>

                    @if($canSeeCosts)
                    <div class="mt-4 text-sm">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">Total Equipment Cost:</span>
                            <span id="display-equipment-total" class="font-bold text-gray-900">$0.00</span>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Auto-calculated Cost Display (Hidden from Doctors - Only Receptionist and Admin) -->
                @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                <div class="mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200" id="cost-calculation" style="display: none;">
                    <h4 class="text-sm font-semibold text-gray-700 mb-3">Estimated Admission Cost (Auto-calculated)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white rounded p-3 shadow-sm">
                            <div class="text-xs text-gray-500 mb-1">Price Per Day</div>
                            <div class="text-lg font-bold text-green-700" id="display-price-per-day">$0.00</div>
                        </div>
                        <div class="bg-white rounded p-3 shadow-sm">
                            <div class="text-xs text-gray-500 mb-1">Number of Days</div>
                            <div class="text-lg font-bold text-gray-800" id="display-days">0 days</div>
                        </div>
                        <div class="bg-white rounded p-3 shadow-sm border-2 border-green-300">
                            <div class="text-xs text-gray-500 mb-1">Total Cost</div>
                            <div class="text-2xl font-bold text-green-700" id="display-total-cost">$0.00</div>
                        </div>
                    </div>
                    <div class="mt-3 border-t border-blue-100 pt-3 text-xs text-gray-700 space-y-1">
                        <div class="flex justify-between">
                            <span>Ward Cost:</span>
                            <span id="display-ward-total">$0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Equipment Cost:</span>
                            <span id="display-equipment-total-inline">$0.00</span>
                        </div>
                        <div class="flex justify-between font-semibold">
                            <span>Grand Total:</span>
                            <span id="display-grand-total">$0.00</span>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        Cost is automatically calculated based on selected ward's price per day, admission duration, and any equipment used.
                    </p>
                </div>
                @endif

                <!-- Room Preference -->
                <div class="mb-6">
                    <label for="room_type" class="block text-sm font-medium text-gray-700 mb-2">
                        Room Type Preference
                    </label>
                    <select name="room_type" id="room_type" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="General" @selected(old('room_type') == 'General' || !old('room_type'))>General Ward</option>
                        <option value="Semi-Private" @selected(old('room_type') == 'Semi-Private')>Semi-Private</option>
                        <option value="Private" @selected(old('room_type') == 'Private')>Private Room</option>
                        <option value="ICU" @selected(old('room_type') == 'ICU')>ICU</option>
                    </select>
                </div>

                <!-- Follow-Up Section (OPTIONAL) -->
                @include('components.follow-up-form', [
                    'showByDefault' => true,
                    'helpText' => 'Set a follow-up date for post-discharge checkup. Patient receives free consultation if they return within the specified period.'
                ])

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('admissions.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-hospital-user mr-2"></i>Admit Patient
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-fill patient and doctor when appointment is selected
    const appointmentSelect = document.getElementById('appointment_id');
    const patientSelect = document.getElementById('patient_id');
    const doctorSelect = document.getElementById('doctor_id');
    const appointmentIdHidden = document.getElementById('appointment_id_hidden');
    
    if (appointmentSelect) {
        appointmentSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const patientId = selectedOption.getAttribute('data-patient-id');
                const doctorId = selectedOption.getAttribute('data-doctor-id');
                
                // Auto-fill patient
                if (patientId && patientSelect) {
                    patientSelect.value = patientId;
                    // Trigger change event to update any dependent fields
                    patientSelect.dispatchEvent(new Event('change'));
                }
                
                // Auto-fill doctor
                if (doctorId && doctorSelect) {
                    doctorSelect.value = doctorId;
                    // Trigger change event to update any dependent fields
                    doctorSelect.dispatchEvent(new Event('change'));
                }
                
                // Sync hidden field
                if (appointmentIdHidden) {
                    appointmentIdHidden.value = selectedOption.value;
                }
            } else {
                // Clear hidden field if no appointment selected
                if (appointmentIdHidden) {
                    appointmentIdHidden.value = '';
                }
            }
        });
        
        // Trigger change on page load if appointment is pre-selected
        if (appointmentSelect.value) {
            appointmentSelect.dispatchEvent(new Event('change'));
        }
    }
    
    // Ensure appointment_id dropdown is set from URL/prefill on page load (duplicate check removed)
    const appointmentSelectCheck = document.getElementById('appointment_id');
    const appointmentIdHiddenCheck = document.getElementById('appointment_id_hidden');
    if (appointmentSelectCheck && appointmentIdHiddenCheck && appointmentIdHiddenCheck.value && !appointmentSelectCheck.value) {
        // If hidden field has value but dropdown doesn't, set dropdown value
        appointmentSelectCheck.value = appointmentIdHiddenCheck.value;
        // Trigger change to auto-fill patient and doctor
        appointmentSelectCheck.dispatchEvent(new Event('change'));
    }
    
    const wardSelect = document.getElementById('ward_id');
    const admissionDateInput = document.getElementById('admission_date');
    const expectedDischargeDateInput = document.getElementById('expected_discharge_date'); // May be null for Doctor role
    const costCalculationDiv = document.getElementById('cost-calculation');
    const displayPricePerDay = document.getElementById('display-price-per-day');
    const displayDays = document.getElementById('display-days');
    const displayTotalCost = document.getElementById('display-total-cost');
    const displayWardTotal = document.getElementById('display-ward-total');
    const displayEquipmentTotalInline = document.getElementById('display-equipment-total-inline');
    const displayGrandTotal = document.getElementById('display-grand-total');

    const equipmentContainer = document.getElementById('equipment-rows');
    const addEquipmentRowBtn = document.getElementById('add-equipment-row');
    const displayEquipmentTotal = document.getElementById('display-equipment-total');
    const displayTotalDays = document.getElementById('display-total-days');
    
    // Check if user can see costs (Receptionist or Admin)
    const canSeeCosts = @json($canSeeCosts ?? false);
    
    // Check if expected_discharge_date exists (not available for Doctor role)
    const hasExpectedDischargeDate = expectedDischargeDateInput !== null;

    // Ward prices (from backend)
    const wardPrices = {
        @foreach($wards as $ward)
        {{ $ward->id }}: {{ $ward->price_per_day ?? 5.00 }},
        @endforeach
    };

    const equipmentData = {
        @isset($equipmentList)
            @foreach($equipmentList as $equipment)
                {{ $equipment->id }}: {
                    id: {{ $equipment->id }},
                    name: @json($equipment->name),
                    price: {{ $equipment->rental_price ?? 0 }},
                },
            @endforeach
        @endisset
    };
    
    // Ensure equipmentData is not empty
    if (Object.keys(equipmentData).length === 0) {
        console.warn('No equipment available. Equipment selection will be empty.');
    }

    let wardTotal = 0;
    let equipmentTotal = 0;

    function getCalculatedDays() {
        const admissionDate = admissionDateInput ? admissionDateInput.value : null;
        
        // For Doctor role, expected_discharge_date doesn't exist, so return 0 or default to 1
        if (!hasExpectedDischargeDate) {
            // Doctor role - can't calculate days without discharge date, return 1 as default
            return admissionDate ? 1 : 0;
        }
        
        const expectedDischargeDate = expectedDischargeDateInput.value;

        if (!admissionDate || !expectedDischargeDate) {
            return 0;
        }

        const startDate = new Date(admissionDate);
        const endDate = new Date(expectedDischargeDate);
        const days = Math.max(1, Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)));

        return days;
    }

    function getCalculatedHours() {
        // Derive hours strictly from whole days to avoid timezone/time-of-day drift
        const days = getCalculatedDays();
        if (!days) {
            return 0;
        }
        return days * 24;
    }

    function calculateTotalDays() {
        const days = getCalculatedDays();
        if (displayTotalDays) {
            displayTotalDays.textContent = days + (days === 1 ? ' day' : ' days');
        }
        return days;
    }

    function updateEquipmentQuantities() {
        if (!equipmentContainer) return;

        equipmentContainer.querySelectorAll('.equipment-row').forEach(row => {
            const usageTypeSelect = row.querySelector('select[name*="[usage_type]"]');
            const quantityInput = row.querySelector('.equipment-quantity');

            if (!usageTypeSelect || !quantityInput) return;

            const usageType = usageTypeSelect.value;
            let calculatedQuantity = 0;

            if (usageType === 'per_day') {
                calculatedQuantity = getCalculatedDays();
            } else if (usageType === 'per_hour') {
                calculatedQuantity = getCalculatedHours();
            }

            if (calculatedQuantity > 0) {
                quantityInput.value = calculatedQuantity;
                recalcEquipmentTotals();
            }
        });
    }

    function calculateCost() {
        const wardId = wardSelect.value;
        const admissionDate = admissionDateInput ? admissionDateInput.value : null;
        const expectedDischargeDate = hasExpectedDischargeDate ? expectedDischargeDateInput.value : null;

        // For Doctor role, don't show cost calculation (no discharge date)
        if (!wardId || !admissionDate || (hasExpectedDischargeDate && !expectedDischargeDate)) {
            if (costCalculationDiv) {
                costCalculationDiv.style.display = 'none';
            }
            return;
        }

        const pricePerDay = wardPrices[wardId] || 5.00;
        const startDate = new Date(admissionDate);
        const endDate = new Date(expectedDischargeDate);
        const days = Math.max(1, Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)));
        const totalCost = days * pricePerDay;

        if (displayPricePerDay) {
            displayPricePerDay.textContent = '$' + pricePerDay.toFixed(2);
        }
        if (displayDays) {
            displayDays.textContent = days + (days === 1 ? ' day' : ' days');
        }
        if (displayTotalCost) {
            displayTotalCost.textContent = '$' + totalCost.toFixed(2);
        }
        wardTotal = totalCost;
        updateGrandTotal();
        if (costCalculationDiv) {
            costCalculationDiv.style.display = 'block';
        }
    }

    function recalcEquipmentTotals() {
        let total = 0;
        if (!equipmentContainer) {
            equipmentTotal = 0;
            updateGrandTotal();
            return;
        }

        equipmentContainer.querySelectorAll('.equipment-row').forEach(row => {
            const equipmentSelect = row.querySelector('.equipment-select');
            const quantityInput = row.querySelector('.equipment-quantity');
            const unitPriceEl = row.querySelector('.equipment-unit-price');
            const lineTotalEl = row.querySelector('.equipment-line-total');

            const equipmentId = equipmentSelect.value;
            const quantity = parseInt(quantityInput.value || '0', 10);

            if (!equipmentId || quantity < 1 || !equipmentData[equipmentId]) {
                if (canSeeCosts && unitPriceEl) {
                    unitPriceEl.textContent = '$0.00';
                }
                if (canSeeCosts && lineTotalEl) {
                    lineTotalEl.textContent = '$0.00';
                }
                return;
            }

            const unitPrice = parseFloat(equipmentData[equipmentId].price || 0);
            const lineTotal = unitPrice * quantity;

            if (canSeeCosts) {
                if (unitPriceEl) {
                    unitPriceEl.textContent = '$' + unitPrice.toFixed(2);
                }
                if (lineTotalEl) {
                    lineTotalEl.textContent = '$' + lineTotal.toFixed(2);
                }
            }

            total += lineTotal;
        });

        equipmentTotal = total;
        if (canSeeCosts && displayEquipmentTotal) {
            displayEquipmentTotal.textContent = '$' + equipmentTotal.toFixed(2);
        }
        updateGrandTotal();
    }

    function updateGrandTotal() {
        const grand = wardTotal + equipmentTotal;
        if (displayWardTotal) {
            displayWardTotal.textContent = '$' + wardTotal.toFixed(2);
        }
        if (displayEquipmentTotalInline) {
            displayEquipmentTotalInline.textContent = '$' + equipmentTotal.toFixed(2);
        }
        if (displayGrandTotal) {
            displayGrandTotal.textContent = '$' + grand.toFixed(2);
        }
    }

    function addEquipmentRow() {
        if (!equipmentContainer) {
            console.error('Equipment container (#equipment-rows) not found');
            alert('Equipment container not found. Please refresh the page.');
            return;
        }

        const timestamp = Date.now();
        const costColumn = canSeeCosts ? `
            <div>
                <label class="block text-xs font-medium text-gray-700">Cost</label>
                <div class="mt-1 text-sm">
                    <span class="equipment-unit-price text-gray-500">$0.00</span>
                    <span class="mx-1">×</span>
                    <span class="equipment-line-total font-semibold text-gray-900">$0.00</span>
                </div>
            </div>
        ` : '';

        // Calculate initial quantity based on dates
        const initialDays = getCalculatedDays();
        const initialHours = getCalculatedHours();
        const initialQuantity = initialDays > 0 ? initialDays : 1; // Default to days, or 1 if dates not set

        const row = document.createElement('div');
        const gridCols = canSeeCosts ? '4' : '3';
        row.className = `equipment-row grid grid-cols-1 md:grid-cols-${gridCols} gap-3 items-end mb-3`;
        
        // Build equipment options HTML safely
        let equipmentOptions = '<option value="">-- Select Equipment --</option>';
        if (equipmentData && typeof equipmentData === 'object' && Object.keys(equipmentData).length > 0) {
            try {
                equipmentOptions += Object.values(equipmentData).map(e => {
                    if (e && e.id && e.name) {
                        return `<option value="${e.id}">${e.name}</option>`;
                    }
                    return '';
                }).filter(opt => opt !== '').join('');
            } catch (err) {
                console.error('Error building equipment options:', err);
                equipmentOptions += '<option value="" disabled>Error loading equipment</option>';
            }
        } else {
            equipmentOptions += '<option value="" disabled>No equipment available</option>';
        }
        
        row.innerHTML = `
            <div>
                <label class="block text-xs font-medium text-gray-700">Equipment</label>
                <select name="equipment[${timestamp}][equipment_id]" class="equipment-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    ${equipmentOptions}
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700">Usage Type</label>
                <select name="equipment[${timestamp}][usage_type]" class="equipment-usage-type mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="per_day">Per Day</option>
                    <option value="per_hour">Per Hour</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700">Quantity (days / hours)</label>
                <input type="number" min="1" value="${initialQuantity}" name="equipment[${timestamp}][quantity]" class="equipment-quantity mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <p class="mt-1 text-xs text-gray-500">${hasExpectedDischargeDate ? 'Auto-calculated from admission dates (can be edited)' : 'Enter quantity manually'}</p>
            </div>
            ${costColumn}
            <div class="flex items-end">
                <button type="button" class="remove-equipment-row text-red-600 hover:text-red-800 px-2 py-1 text-sm" title="Remove this equipment">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;

        equipmentContainer.appendChild(row);
        
        // Add remove button functionality
        const removeBtn = row.querySelector('.remove-equipment-row');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                row.remove();
                recalcEquipmentTotals();
            });
        }

        const equipmentSelect = row.querySelector('.equipment-select');
        const usageTypeSelect = row.querySelector('.equipment-usage-type');
        const quantityInput = row.querySelector('.equipment-quantity');

        // Update quantity when usage type changes
        usageTypeSelect.addEventListener('change', function() {
            const usageType = this.value;
            let calculatedQuantity = 0;

            if (usageType === 'per_day') {
                calculatedQuantity = getCalculatedDays();
            } else if (usageType === 'per_hour') {
                calculatedQuantity = getCalculatedHours();
            }

            if (calculatedQuantity > 0) {
                quantityInput.value = calculatedQuantity;
            } else {
                quantityInput.value = 1;
            }
            recalcEquipmentTotals();
        });

        equipmentSelect.addEventListener('change', recalcEquipmentTotals);
        quantityInput.addEventListener('input', recalcEquipmentTotals);

        recalcEquipmentTotals();
    }

    // Calculate total days and update equipment quantities whenever dates change
    if (admissionDateInput) {
        admissionDateInput.addEventListener('change', function() {
            calculateTotalDays();
            calculateCost();
            updateEquipmentQuantities();
        });
    }
    
    if (hasExpectedDischargeDate && expectedDischargeDateInput) {
        expectedDischargeDateInput.addEventListener('change', function() {
            calculateTotalDays();
            calculateCost();
            updateEquipmentQuantities();
        });
    }

    wardSelect.addEventListener('change', calculateCost);

    // Calculate on page load if values are pre-filled
    calculateTotalDays();
    calculateCost();

    // Add equipment row button event listener
    if (addEquipmentRowBtn) {
        addEquipmentRowBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            try {
                if (!equipmentContainer) {
                    console.error('Equipment container not found');
                    alert('Equipment container not found. Please refresh the page.');
                    return;
                }
                addEquipmentRow();
            } catch (error) {
                console.error('Error adding equipment row:', error);
                alert('Error adding equipment: ' + error.message);
            }
        });
    } else {
        console.error('Add Equipment button not found. Button ID: add-equipment-row');
    }
});
</script>
@endsection


