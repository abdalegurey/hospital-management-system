@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">📋 Lab Test Request Form</h1>
            <p class="text-gray-600 mt-2">Select required tests for the patient - Request will be sent to Reception & Lab</p>
        </div>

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

        <form method="POST" action="{{ route('lab-tests.store') }}">
            @csrf

            <!-- Patient & Appointment Information -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-blue-600">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Appointment (required) -->
                    @if(!empty($prefill['appointment_id']))
                        <input type="hidden" name="appointment_id" value="{{ $prefill['appointment_id'] }}">
                    @else
                        <div>
                            <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-2">Appointment <span class="text-red-500">*</span></label>
                            <select name="appointment_id" id="appointment_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                <option value="">-- Select Appointment --</option>
                                @foreach($appointments as $appointment)
                                    <option value="{{ $appointment->id }}">
                                        #{{ $appointment->id }} - {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }} ({{ $appointment->appointment_date->format('M d, Y') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Patient -->
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">Patient <span class="text-red-500">*</span></label>
                        <select name="patient_id" id="patient_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $prefill['patient_id'] ?? null) == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Doctor (Hidden) -->
                    <input type="hidden" name="doctor_id" value="{{ $prefill['doctor_id'] ?? (auth()->user()->doctor->id ?? auth()->user()->id) }}">

                    <!-- Test Description -->
                    <div>
                        <label for="test_description" class="block text-sm font-medium text-gray-700 mb-2">Clinical Notes</label>
                        <textarea name="test_description" id="test_description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Clinical reason for tests...">{{ old('test_description') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Lab Tests Selection -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="border-b-4 border-blue-600 pb-3 mb-6">
                    <h2 class="text-2xl font-bold text-center">SELECT LABORATORY TESTS</h2>
                    <p class="text-center text-gray-600">Check all tests required for this patient</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($testsByCategory as $category => $tests)
                        <div class="border-2 border-gray-300 rounded-lg p-4">
                            <h3 class="font-bold text-sm uppercase bg-blue-100 text-blue-800 px-2 py-1 rounded mb-3">
                                {{ $category }}
                            </h3>
                            <div class="space-y-2">
                                @foreach($tests as $test)
                                    <label class="flex items-start cursor-pointer hover:bg-gray-50 p-1 rounded">
                                        <input type="checkbox" name="test_ids[]" value="{{ $test->id }}" 
                                               data-price="{{ $test->default_price }}"
                                               class="mt-1 mr-2 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                        <span class="text-sm text-gray-700">
                                            {{ $test->test_name }}
                                            @if($test->test_code)
                                                <span class="text-xs text-gray-500">({{ $test->test_code }})</span>
                                            @endif
                                            <span class="text-xs text-green-600 font-semibold block">${{ number_format($test->default_price, 2) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                @error('test_ids')
                    <p class="text-red-500 text-sm mt-4">{{ $message }}</p>
                @enderror

                <!-- Summary Box -->
                <div class="mt-6 bg-blue-50 border-2 border-blue-300 rounded-lg p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Selected Tests: <span id="selected-count" class="font-bold text-blue-700">0</span></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Estimated Total: <span id="total-price" class="font-bold text-green-700 text-lg">$0.00</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex gap-3 justify-end">
                <a href="{{ route('lab-tests.index') }}" class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-medium">
                    ← Cancel
                </a>
                <button type="submit" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium">
                    <i class="fas fa-paper-plane mr-2"></i>Submit Lab Test Request
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('input[name="test_ids[]"]');
    const countEl = document.getElementById('selected-count');
    const priceEl = document.getElementById('total-price');

    function updateSummary() {
        let count = 0;
        let total = 0;

        checkboxes.forEach(cb => {
            if (cb.checked) {
                count++;
                total += parseFloat(cb.dataset.price || 0);
            }
        });

        countEl.textContent = count;
        priceEl.textContent = '$' + total.toFixed(2);
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSummary);
    });
});
</script>
@endpush
@endsection
