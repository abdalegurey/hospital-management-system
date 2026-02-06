@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $isDoctor = $user->role === 'Doctor';
    $isReceptionist = in_array($user->role, ['Receptionist', 'Admin']);
@endphp
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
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

        <div class="bg-white shadow rounded-lg p-6">
            <h1 class="text-2xl font-bold mb-6">Edit Radiology Request #{{ $request->request_number ?? $request->id }}</h1>

            <form action="{{ route('radiology.requests.update', $request) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Patient Selection -->
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                        <select name="patient_id" id="patient_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Patient</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $request->patient_id) == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }} ({{ $patient->phone }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Appointment Selection (optional) -->
                    <div>
                        <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-1">Appointment (Optional)</label>
                        <select name="appointment_id" id="appointment_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">No Appointment</option>
                            @foreach($appointments as $appointment)
                                <option value="{{ $appointment->id }}" @selected(old('appointment_id', $request->appointment_id) == $appointment->id)>
                                    {{ $appointment->appointment_date->format('M d, Y h:i A') }} - Dr. {{ $appointment->doctor->full_name ?? 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                        @error('appointment_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if(auth()->user()->role === 'transplant_hear_doctor')
                    <!-- Transplant Appointment Selection (optional) -->
                    <div>
                        <label for="transplant_appointment_id" class="block text-sm font-medium text-gray-700 mb-1">Transplant Appointment (Optional)</label>
                        <select name="transplant_appointment_id" id="transplant_appointment_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">No Transplant Appointment</option>
                            @foreach(($transplantAppointments ?? collect()) as $tx)
                                <option value="{{ $tx->id }}" @selected(old('transplant_appointment_id', $request->transplant_appointment_id) == $tx->id)>
                                    Appointment #{{ $tx->id }}
                                    @if($tx->appointment_date)
                                        - {{ \Illuminate\Support\Carbon::parse($tx->appointment_date)->format('M d, Y h:i A') }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('transplant_appointment_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        <p class="text-xs text-gray-500 mt-1">
                            If you select a transplant appointment, it will override the normal appointment (and patient).
                        </p>
                    </div>
                    @endif

                    <!-- Doctor Selection -->
                    <div>
                        <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-1">Requesting Doctor (Optional)</label>
                        <select name="doctor_id" id="doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">No Doctor Assigned</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(old('doctor_id', $request->doctor_id) == $doctor->id)>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} - {{ $doctor->specialization }}
                                </option>
                            @endforeach
                        </select>
                        @error('doctor_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Multi-Test Selection -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Radiology Tests <span class="text-red-500">*</span>
                            <span class="text-xs text-gray-500 font-normal">(You can select multiple tests)</span>
                        </label>
                        
                        <!-- Search Box -->
                        <div class="mb-4">
                            <input type="text" 
                                   id="test-search" 
                                   placeholder="Search tests by name, department, or code..." 
                                   class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Type to filter tests below</p>
                        </div>

                        <!-- Test Selection Area -->
                        <div class="border-2 border-gray-300 rounded-lg p-4 max-h-96 overflow-y-auto bg-gray-50">
                            @foreach($tests as $departmentName => $departmentTests)
                                <div class="test-category mb-4" data-department="{{ strtolower($departmentName) }}">
                                    <h4 class="font-bold text-lg text-blue-700 mb-2 pb-2 border-b border-blue-200">
                                        {{ $departmentName }} ({{ $departmentTests->count() }} tests)
                                    </h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                        @foreach($departmentTests as $test)
                                            <label class="test-item flex items-start p-3 border-2 border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-500 cursor-pointer transition bg-white">
                                                <input type="checkbox" 
                                                       name="radiology_test_ids[]" 
                                                       value="{{ $test->id }}" 
                                                       data-test-name="{{ strtolower($test->test_name ?? $test->name ?? '') }}"
                                                       data-department="{{ strtolower($departmentName) }}"
                                                       data-price="{{ $test->price ?? $test->standard_price ?? 0 }}"
                                                       class="test-checkbox h-5 w-5 mt-1 text-blue-600 rounded focus:ring-2 focus:ring-blue-500"
                                                       @checked(in_array($test->id, old('radiology_test_ids', $selectedTestIds ?? [])))>
                                                <div class="ml-3 flex-1">
                                                    <div class="font-medium text-gray-900">{{ $test->test_name ?? $test->name }}</div>
                                                    @if($test->code)
                                                        <div class="text-xs text-gray-500">Code: {{ $test->code }}</div>
                                                    @endif
                                                    @if($isReceptionist)
                                                        <div class="text-sm font-bold text-green-600 mt-1">
                                                            ₹{{ number_format($test->price ?? $test->standard_price ?? 0, 2) }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            
                            <div id="no-tests-found" class="hidden text-center py-8 text-gray-500">
                                <i class="fas fa-search text-4xl mb-2"></i>
                                <p class="font-medium">No tests found matching your search</p>
                            </div>
                        </div>
                        
                        <!-- Selected Tests Summary -->
                        <div id="selected-tests-summary" class="mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200 hidden">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-bold text-blue-900">Selected Tests:</span>
                                <span id="selected-count" class="bg-blue-600 text-white px-3 py-1 rounded-full text-sm font-bold">0</span>
                            </div>
                            @if($isReceptionist)
                            <div class="mt-2">
                                <div class="text-sm text-gray-700">
                                    <strong>Subtotal:</strong> ₹<span id="subtotal">0.00</span>
                                </div>
                                <div class="text-sm text-gray-700">
                                    <strong>Discount:</strong> ₹<span id="discount-display">{{ old('discount', $request->discount ?? 0) }}</span>
                                </div>
                                <div class="text-lg font-bold text-green-700 mt-1">
                                    <strong>Total:</strong> ₹<span id="total-display">0.00</span>
                                </div>
                            </div>
                            @endif
                            <div id="selected-tests-list" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                        
                        @error('radiology_test_ids') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        @error('radiology_test_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Equipment Selection (optional) -->
                    <div>
                        <label for="radiology_equipment_id" class="block text-sm font-medium text-gray-700 mb-1">Equipment (Optional)</label>
                        <select name="radiology_equipment_id" id="radiology_equipment_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Auto-assign</option>
                            @foreach($equipment as $eq)
                                <option value="{{ $eq->id }}" @selected(old('radiology_equipment_id', $request->radiology_equipment_id) == $eq->id)>
                                    {{ $eq->name }} ({{ $eq->department->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('radiology_equipment_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Priority -->
                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Priority <span class="text-red-500">*</span></label>
                        <select name="priority" id="priority" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="Routine" @selected(old('priority', $request->priority) == 'Routine')>Routine</option>
                            <option value="Urgent" @selected(old('priority', $request->priority) == 'Urgent')>Urgent</option>
                            <option value="Emergency" @selected(old('priority', $request->priority) == 'Emergency')>Emergency</option>
                        </select>
                        @error('priority') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Discount (Only for Receptionist) -->
                    @if($isReceptionist)
                    <div>
                        <label for="discount" class="block text-sm font-medium text-gray-700 mb-1">Discount (₹)</label>
                        <input type="number" name="discount" id="discount" step="0.01" min="0" value="{{ old('discount', $request->discount ?? 0) }}" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        @error('discount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @else
                    <input type="hidden" name="discount" value="{{ old('discount', $request->discount ?? 0) }}">
                    @endif

                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                        <select name="status" id="status" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="Requested" @selected(old('status', $request->status) == 'Requested')>Requested</option>
                            <option value="Scheduled" @selected(old('status', $request->status) == 'Scheduled')>Scheduled</option>
                            <option value="In Progress" @selected(old('status', $request->status) == 'In Progress')>In Progress</option>
                            <option value="Completed" @selected(old('status', $request->status) == 'Completed')>Completed</option>
                            <option value="Cancelled" @selected(old('status', $request->status) == 'Cancelled')>Cancelled</option>
                            <option value="Report Ready" @selected(old('status', $request->status) == 'Report Ready')>Report Ready</option>
                        </select>
                        @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- STAT Checkbox -->
                    <div class="md:col-span-2">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_stat" value="1" @checked(old('is_stat', $request->is_stat)) class="rounded border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">STAT (Immediate priority - process urgently) <span class="text-gray-500">(Optional)</span></span>
                        </label>
                    </div>

                    <!-- Clinical History -->
                    <div class="md:col-span-2">
                        <label for="clinical_history" class="block text-sm font-medium text-gray-700 mb-1">Clinical History <span class="text-gray-500 font-normal">(Optional)</span></label>
                        <textarea name="clinical_history" id="clinical_history" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('clinical_history', $request->clinical_history) }}</textarea>
                        @error('clinical_history') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Indication -->
                    <div class="md:col-span-2">
                        <label for="indication" class="block text-sm font-medium text-gray-700 mb-1">Indication (Reason for test) <span class="text-gray-500 font-normal">(Optional)</span></label>
                        <textarea name="indication" id="indication" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('indication', $request->indication) }}</textarea>
                        @error('indication') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Additional Notes <span class="text-gray-500 font-normal">(Optional)</span></label>
                        <textarea name="notes" id="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes', $request->notes) }}</textarea>
                        @error('notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
                @if(in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true))
                    @php
                        $hasFollowUp = $request->followUp && $request->followUp->follow_up_days;
                        $followUpDays = old('follow_up_days', $request->followUp ? $request->followUp->follow_up_days : null);
                        $followUpInstructions = old('follow_up_instructions', $request->followUp ? $request->followUp->instructions : '');
                    @endphp
                    @include('components.follow-up-form', [
                        'showByDefault' => $hasFollowUp ? true : false,
                        'helpText' => 'If the patient needs to return to review radiology results, specify the number of days. Free consultation within the period.',
                        'followUpDays' => $followUpDays,
                        'followUpInstructions' => $followUpInstructions,
                    ])
                @endif

                <div class="mt-6 flex justify-end gap-4">
                    <a href="{{ route('radiology.requests.show', ['request' => $request->id]) }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('test-search');
    const checkboxes = document.querySelectorAll('.test-checkbox');
    const selectedSummary = document.getElementById('selected-tests-summary');
    const selectedCount = document.getElementById('selected-count');
    const selectedList = document.getElementById('selected-tests-list');
    const subtotalEl = document.getElementById('subtotal');
    const totalEl = document.getElementById('total-display');
    const discountInput = document.getElementById('discount');
    const discountDisplay = document.getElementById('discount-display');
    const noTestsFound = document.getElementById('no-tests-found');
    const isReceptionist = {{ $isReceptionist ? 'true' : 'false' }};

    // Search functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            let visibleCount = 0;

            document.querySelectorAll('.test-item').forEach(item => {
                const testName = item.querySelector('.font-medium').textContent.toLowerCase();
                const checkbox = item.querySelector('.test-checkbox');
                const department = checkbox.getAttribute('data-department') || '';
                
                if (testName.includes(searchTerm) || department.includes(searchTerm) || searchTerm === '') {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            // Show/hide categories
            document.querySelectorAll('.test-category').forEach(category => {
                const visibleItems = category.querySelectorAll('.test-item[style=""]').length + 
                                   category.querySelectorAll('.test-item:not([style*="none"])').length;
                if (visibleItems > 0 || searchTerm === '') {
                    category.style.display = '';
                } else {
                    category.style.display = 'none';
                }
            });

            // Show/hide no results message
            if (visibleCount === 0 && searchTerm !== '') {
                noTestsFound.classList.remove('hidden');
            } else {
                noTestsFound.classList.add('hidden');
            }
        });
    }

    // Update summary when checkboxes change
    function updateSummary() {
        const selected = Array.from(checkboxes).filter(cb => cb.checked);
        const count = selected.length;
        
        if (count > 0) {
            selectedSummary.classList.remove('hidden');
            selectedCount.textContent = count;
            
            // Build selected tests list
            const testsList = selected.map(cb => {
                const label = cb.closest('label');
                const testName = label.querySelector('.font-medium').textContent;
                return `• ${testName}`;
            }).join('<br>');
            selectedList.innerHTML = testsList;

            // Calculate totals (only for Receptionist)
            if (isReceptionist) {
                let subtotal = 0;
                selected.forEach(cb => {
                    subtotal += parseFloat(cb.getAttribute('data-price') || 0);
                });
                
                const discount = parseFloat(discountInput.value) || 0;
                const total = Math.max(0, subtotal - discount);
                
                if (subtotalEl) subtotalEl.textContent = subtotal.toFixed(2);
                if (discountDisplay) discountDisplay.textContent = discount.toFixed(2);
                if (totalEl) totalEl.textContent = total.toFixed(2);
            }
        } else {
            selectedSummary.classList.add('hidden');
        }
    }

    // Attach event listeners
    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSummary);
    });

    if (discountInput) {
        discountInput.addEventListener('input', updateSummary);
    }

    // Initial update
    updateSummary();
});
</script>
@endsection

