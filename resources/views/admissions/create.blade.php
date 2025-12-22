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

                <!-- Admission Date and Expected Discharge Date -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="admission_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Admission Date
                        </label>
                        <input type="datetime-local" name="admission_date" id="admission_date"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="{{ old('admission_date', now()->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div>
                        <label for="expected_discharge_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Expected Discharge Date
                        </label>
                        <input type="datetime-local" name="expected_discharge_date" id="expected_discharge_date"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="{{ old('expected_discharge_date') }}">
                        <p class="mt-1 text-xs text-gray-500">Patient will be automatically discharged on this date</p>
                    </div>
                </div>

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
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        Cost is automatically calculated based on selected ward's price per day and admission duration.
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
    const wardSelect = document.getElementById('ward_id');
    const admissionDateInput = document.getElementById('admission_date');
    const expectedDischargeDateInput = document.getElementById('expected_discharge_date');
    const costCalculationDiv = document.getElementById('cost-calculation');
    const displayPricePerDay = document.getElementById('display-price-per-day');
    const displayDays = document.getElementById('display-days');
    const displayTotalCost = document.getElementById('display-total-cost');

    // Ward prices (from backend)
    const wardPrices = {
        @foreach($wards as $ward)
        {{ $ward->id }}: {{ $ward->price_per_day ?? 5.00 }},
        @endforeach
    };

    function calculateCost() {
        const wardId = wardSelect.value;
        const admissionDate = admissionDateInput.value;
        const expectedDischargeDate = expectedDischargeDateInput.value;

        if (!wardId || !admissionDate || !expectedDischargeDate) {
            costCalculationDiv.style.display = 'none';
            return;
        }

        const pricePerDay = wardPrices[wardId] || 5.00;
        const startDate = new Date(admissionDate);
        const endDate = new Date(expectedDischargeDate);
        const days = Math.max(1, Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)));
        const totalCost = days * pricePerDay;

        displayPricePerDay.textContent = '$' + pricePerDay.toFixed(2);
        displayDays.textContent = days + (days === 1 ? ' day' : ' days');
        displayTotalCost.textContent = '$' + totalCost.toFixed(2);
        costCalculationDiv.style.display = 'block';
    }

    wardSelect.addEventListener('change', calculateCost);
    admissionDateInput.addEventListener('change', calculateCost);
    expectedDischargeDateInput.addEventListener('change', calculateCost);

    // Calculate on page load if values are pre-filled
    calculateCost();
});
</script>
@endsection


