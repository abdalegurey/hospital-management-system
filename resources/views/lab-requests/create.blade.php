@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">🔬 Create Lab Request</h1>
            <p class="text-gray-600 mt-2">Select tests and submit lab request for patient</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-3 text-green-500 text-xl"></i>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            </div>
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
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('lab-requests.store') }}" id="lab-request-form">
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

                $urlTransplantAppointmentId = request()->get('transplant_appointment_id');
                $prefillTransplantAppointmentId = $prefill['transplant_appointment_id'] ?? null;
                $transplantAppointmentIdValue = old('transplant_appointment_id', $prefillTransplantAppointmentId ?? $urlTransplantAppointmentId);
            @endphp
            @if(!empty($appointmentIdValue))
                <input type="hidden" name="appointment_id" id="appointment_id_hidden" value="{{ $appointmentIdValue }}">
            @endif
            @if(!empty($transplantAppointmentIdValue))
                <input type="hidden" name="transplant_appointment_id" id="transplant_appointment_id_hidden" value="{{ $transplantAppointmentIdValue }}">
            @endif
            
            <!-- Patient Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-blue-600">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if($userRole !== 'Receptionist')
                        <div>
                            @if($userRole === 'transplant_hear_doctor')
                                <label class="block text-sm font-bold text-gray-700 mb-2">Select Transplant Appointment (Optional)</label>
                                <select name="transplant_appointment_id" id="transplant_appointment_id"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- No Appointment --</option>
                                    @foreach($transplantAppointments ?? [] as $appointment)
                                        <option value="{{ $appointment->id }}"
                                                data-patient-id="{{ $appointment->patient_id }}"
                                                @selected(old('transplant_appointment_id', $transplantAppointmentIdValue ?? $prefill['transplant_appointment_id'] ?? request()->get('transplant_appointment_id')) == $appointment->id)>
                                            Appointment #{{ $appointment->id }} —
                                            {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} —
                                            {{ optional($appointment->appointment_date)->format('M d, Y H:i') }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <label class="block text-sm font-bold text-gray-700 mb-2">Select Appointment (Optional)</label>
                                <select name="appointment_id" id="appointment_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- No Appointment --</option>
                                    @foreach($appointments ?? [] as $appointment)
                                        <option value="{{ $appointment->id }}"
                                                data-patient-id="{{ $appointment->patient_id }}"
                                                data-doctor-id="{{ $appointment->doctor_id }}"
                                                @selected(old('appointment_id', $appointmentIdValue ?? $prefill['appointment_id'] ?? request()->get('appointment_id')) == $appointment->id)>
                                            {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} -
                                            Dr. {{ $appointment->doctor?->first_name ?? '' }} {{ $appointment->doctor?->last_name ?? '' }} -
                                            {{ $appointment->appointment_date->format('M d, Y H:i') }}
                                            @if($appointment->global_appointment_code)
                                                ({{ $appointment->global_appointment_code }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                            <p class="text-xs text-gray-500 mt-1">Selecting an appointment will auto-fill patient and link the lab request</p>
                        </div>
                    @else
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-800 font-semibold">
                            <i class="fas fa-info-circle mr-2"></i>Walk-in Request
                        </p>
                        <p class="text-xs text-blue-600 mt-1">This is a walk-in lab request (no appointment required)</p>
                        <input type="hidden" name="appointment_id" value="">
                    </div>
                    @endif
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Select Patient <span class="text-red-500">*</span></label>
                        <select name="patient_id" id="patient_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $prefill['patient_id'] ?? null) == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Test Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-blue-600">Select Laboratory Tests <span class="text-red-500">*</span></h2>
                    <div class="relative">
                        <input type="text" 
                               id="test-search" 
                               placeholder="Search tests..." 
                               class="px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-64">
                        <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mb-4">Choose one or more predefined tests, <strong>or</strong> provide a custom test below. Selecting predefined tests will automatically calculate the fee.</p>
                
                <div id="no-results" class="hidden text-center py-8 text-gray-500">
                    <i class="fas fa-search text-4xl mb-2"></i>
                    <p class="font-medium">No tests found matching your search</p>
                </div>
                
                @foreach($tests as $category => $categoryTests)
                    <div class="mb-6 border-2 border-gray-200 rounded-lg p-4">
                        <h3 class="font-bold text-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white px-4 py-2 rounded mb-3">
                            {{ $category }}
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($categoryTests as $test)
                                <label class="flex items-center p-3 border-2 border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-500 cursor-pointer transition">
                                    <input type="checkbox" name="selected_tests[]" value="{{ $test->id }}" 
                                           data-price="{{ $test->price }}"
                                           data-name="{{ $test->test_name }}"
                                           class="h-5 w-5 text-blue-600 test-checkbox rounded focus:ring-2 focus:ring-blue-500"
                                           @checked(in_array($test->id, old('selected_tests', [])))>
                                    <span class="ml-3 flex-1">
                                        <span class="font-medium text-gray-900 block">{{ $test->test_name }}</span>
                                        <!-- <span class="text-green-600 font-bold text-lg">${{ number_format($test->price, 2) }}</span> -->
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @error('selected_tests')
                    <p class="text-red-500 text-sm mt-2">{{ $message }}</p>
                @enderror

                <div class="border-t border-dashed border-gray-300 my-6"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if($userRole === 'Receptionist')
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Custom Test Name (Optional)</label>
                        <input type="text" name="custom_test_name" id="custom_test_name"
                               value="{{ old('custom_test_name') }}"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="e.g., Special walk-in test">
                        @error('custom_test_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        <p class="text-xs text-gray-500 mt-1">Leave empty if you selected predefined tests above.</p>
                    </div>
                    @endif
                    <div>
                         
                    </div>
                </div>
            </div>

            @if($userRole === 'Receptionist')
            <!-- Payment Details -->
            <!-- <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-green-600 flex items-center">
                    <i class="fas fa-receipt mr-2"></i>Payment Details
                </h2>
                <div class="flex items-center mb-4">
                    <input type="checkbox" id="mark_paid" name="mark_paid" value="1" class="h-5 w-5 text-green-600 rounded focus:ring-green-500"
                        @checked(old('mark_paid', false))>
                    <label for="mark_paid" class="ml-3 text-sm font-semibold text-gray-700">Mark as Paid</label>
                </div>
                <div id="payment-fields" class="grid grid-cols-1 md:grid-cols-3 gap-4 {{ old('mark_paid') ? '' : 'hidden' }}">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Amount Paid</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3 flex items-center text-gray-400 text-sm">₹</span>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="paid_amount"
                                   value="{{ old('paid_amount', 0) }}"
                                   class="w-full pl-8 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        @error('paid_amount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Payment Method</label>
                        <select name="payment_method" id="payment_method"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <option value="">Select Method</option>
                            <option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option>
                            <option value="Card" @selected(old('payment_method') === 'Card')>Card</option>
                            <option value="UPI" @selected(old('payment_method') === 'UPI')>UPI</option>
                            <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
                        </select>
                        @error('payment_method') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Payment Notes (Optional)</label>
                        <textarea name="payment_notes" rows="3"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">{{ old('payment_notes') }}</textarea>
                        @error('payment_notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div> -->
            @endif


            <!-- Clinical Notes & Summary -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Clinical Notes / Reason for Tests</label>
                    <textarea name="doctor_notes" rows="4" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Enter clinical reason for requesting these tests...">{{ old('doctor_notes') }}</textarea>
                </div>
                
                <!-- Summary Box -->
                <div class="bg-gradient-to-r from-blue-50 to-purple-50 border-2 border-blue-300 rounded-lg p-6">
                    <h3 class="font-bold text-lg mb-4 text-blue-800">Request Summary</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-gray-700">Selected Tests: <span id="test-count" class="font-bold text-blue-600 text-xl">0</span></p>
                            <div id="test-list" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                        <div class="text-right">
                            <!-- <p class="text-gray-700 mb-1">Total Amount:</p>
                            <p class="text-3xl font-bold text-green-600">₹<span id="total-amount">0.00</span></p> -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
            @if(in_array($userRole, ['Doctor', 'transplant_hear_doctor']))
                @include('components.follow-up-form', [
                    'showByDefault' => true,
                    'helpText' => 'If this lab test requires a follow-up visit, specify the number of days. The patient will receive FREE consultation if they return within the specified period.'
                ])
            @endif

            <!-- Action Buttons -->
            <div class="flex gap-4 justify-end">
                <a href="{{ route('lab-requests.index') }}" 
                   class="px-8 py-4 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-bold shadow-lg">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                @php
                    $submitLabel = in_array($userRole, ['Doctor', 'transplant_hear_doctor']) ? 'Send to Reception for Payment' : 'Submit Lab Request';
                @endphp
                <button type="submit" 
                        class="px-8 py-4 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-bold shadow-lg disabled:opacity-50 disabled:cursor-not-allowed"
                        id="submit-btn" disabled>
                    <i class="fas fa-paper-plane mr-2"></i>{{ $submitLabel }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.test-checkbox');
    const countEl = document.getElementById('test-count');
    const totalEl = document.getElementById('total-amount');
    const testListEl = document.getElementById('test-list');
    const submitBtn = document.getElementById('submit-btn');
    const searchInput = document.getElementById('test-search');
    const noResultsEl = document.getElementById('no-results');
    const totalAmountInput = document.getElementById('total_amount');
    const customNameInput = document.getElementById('custom_test_name');
    const markPaidCheckbox = document.getElementById('mark_paid');
    const paymentFields = document.getElementById('payment-fields');
    const paidAmountInput = document.getElementById('paid_amount');
    const userRole = "{{ $userRole }}";
    const appointmentSelect = document.getElementById('appointment_id');
    const transplantAppointmentSelect = document.getElementById('transplant_appointment_id');
    const patientSelect = document.getElementById('patient_id');
    
    // Auto-fill patient when appointment is selected
    if (appointmentSelect && patientSelect) {
        appointmentSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value && selectedOption.dataset.patientId) {
                patientSelect.value = selectedOption.dataset.patientId;
            }
            // Update hidden field if it exists
            const hiddenField = document.getElementById('appointment_id_hidden');
            if (hiddenField) {
                hiddenField.value = selectedOption.value || '';
            }
        });
        
        // Also sync hidden field on page load if appointment is pre-selected
        if (appointmentSelect.value) {
            const hiddenField = document.getElementById('appointment_id_hidden');
            if (hiddenField) {
                hiddenField.value = appointmentSelect.value;
            }
        }
    }

    // Auto-fill patient when transplant appointment is selected
    if (transplantAppointmentSelect && patientSelect) {
        transplantAppointmentSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value && selectedOption.dataset.patientId) {
                patientSelect.value = selectedOption.dataset.patientId;
            }
            const hiddenField = document.getElementById('transplant_appointment_id_hidden');
            if (hiddenField) {
                hiddenField.value = selectedOption.value || '';
            }
        });

        if (transplantAppointmentSelect.value) {
            const hiddenField = document.getElementById('transplant_appointment_id_hidden');
            if (hiddenField) {
                hiddenField.value = transplantAppointmentSelect.value;
            }
        }
    }

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSummary);
    });

    if (customNameInput) {
        customNameInput.addEventListener('input', updateSummary);
    }

    if (totalAmountInput && userRole === 'Receptionist') {
        totalAmountInput.addEventListener('input', updateSummary);
    }

    function updateSummary() {
        let count = 0;
        let total = 0;
        let testNames = [];
        
        checkboxes.forEach(cb => {
            if (cb.checked) {
                count++;
                const price = parseFloat(cb.dataset.price ?? 0);
                total += Number.isFinite(price) ? price : 0;
                testNames.push(cb.dataset.name);
            }
        });
        
        countEl.textContent = count;
        if (totalEl) {
            const totalValue = Number.isFinite(total) ? total : 0;
            totalEl.textContent = totalValue.toFixed(2);
        }
        
        if (testNames.length > 0) {
            testListEl.innerHTML = testNames.map(name => `• ${name}`).join('<br>');
            if (totalAmountInput) {
                totalAmountInput.value = total.toFixed(2);
                if (userRole === 'Doctor' || userRole === 'transplant_hear_doctor') {
                    totalAmountInput.readOnly = true;
                }
            }
        } else {
            const customValue = customNameInput ? customNameInput.value : '';
            testListEl.innerHTML = customValue
                ? `<em>Custom Test: ${customValue}</em>`
                : '<em>No tests selected</em>';
            if (totalAmountInput && (userRole === 'Doctor' || userRole === 'transplant_hear_doctor')) {
                totalAmountInput.readOnly = true;
            }
        }

        evaluateSubmitState();
        syncPaidAmount();
    }

    function evaluateSubmitState() {
        const testsSelected = Array.from(checkboxes).some(cb => cb.checked);
        const customValue = customNameInput ? customNameInput.value.trim() : '';
        const hasCustom = customValue.length > 0;
        const amount = parseFloat(totalAmountInput ? totalAmountInput.value : 0);
        const amountValid = !isNaN(amount) && amount > 0;

        // If there is no total amount input (e.g., Doctor view with hidden pricing),
        // allow submission as long as at least one predefined test is selected
        // or a custom test name is provided.
        if (!totalAmountInput) {
            const hasTestsOrCustom = testsSelected || (hasCustom && !testsSelected);
            submitBtn.disabled = !hasTestsOrCustom;
            return;
        }

        if ((testsSelected && amountValid) || (hasCustom && amountValid && !testsSelected)) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }

    function syncPaidAmount() {
        if (markPaidCheckbox && markPaidCheckbox.checked && paidAmountInput && totalAmountInput) {
            if (!paidAmountInput.value || parseFloat(paidAmountInput.value) === 0) {
                paidAmountInput.value = totalAmountInput.value;
            }
        }
    }

    if (markPaidCheckbox && paymentFields) {
        const togglePaymentFields = () => {
            if (markPaidCheckbox.checked) {
                paymentFields.classList.remove('hidden');
                syncPaidAmount();
            } else {
                paymentFields.classList.add('hidden');
            }
        };
        markPaidCheckbox.addEventListener('change', togglePaymentFields);
        togglePaymentFields();
    }
    
    // Search functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const categories = document.querySelectorAll('.mb-6.border-2');
            let visibleTests = 0;

            categories.forEach(category => {
                const testLabels = category.querySelectorAll('label');
                let categoryHasVisible = false;

                testLabels.forEach(label => {
                    const testName = label.querySelector('.font-medium').textContent.toLowerCase();
                    const checkbox = label.querySelector('.test-checkbox');
                    const priceLabel = label.querySelector('.text-green-600');
                    const testPrice = priceLabel ? priceLabel.textContent.toLowerCase() : '';
                    
                    // Check if test name or price matches search
                    if (testName.includes(searchTerm) || testPrice.includes(searchTerm)) {
                        label.style.display = '';
                        categoryHasVisible = true;
                        visibleTests++;
                    } else {
                        label.style.display = 'none';
                    }
                });

                // Show/hide entire category
                if (categoryHasVisible || searchTerm === '') {
                    category.style.display = '';
                } else {
                    category.style.display = 'none';
                }
            });

            // Show/hide no results message
            if (visibleTests === 0 && searchTerm !== '') {
                noResultsEl.classList.remove('hidden');
            } else {
                noResultsEl.classList.add('hidden');
            }
        });
    }
    
    // Initial state
    updateSummary();
    evaluateSubmitState();
});
</script>
@endsection



