@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <h1 class="text-2xl font-bold mb-6">Create Radiology Request</h1>

            <form action="{{ route('radiology.requests.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Patient Selection -->
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                        <select name="patient_id" id="patient_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Patient</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $selectedPatientId ?? null) == $patient->id)>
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
                                <option value="{{ $appointment->id }}" @selected(old('appointment_id', $selectedAppointmentId ?? null) == $appointment->id)>
                                    {{ $appointment->appointment_date->format('M d, Y h:i A') }} - Dr. {{ $appointment->doctor->full_name ?? 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                        @error('appointment_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Doctor Selection -->
                    <div>
                        <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-1">Requesting Doctor (Optional)</label>
                        <select name="doctor_id" id="doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">No Doctor Assigned</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(old('doctor_id') == $doctor->id)>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} - {{ $doctor->specialization }}
                                </option>
                            @endforeach
                        </select>
                        @error('doctor_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Radiology Test Selection -->
                    <div>
                        <label for="radiology_test_id" class="block text-sm font-medium text-gray-700 mb-1">Test <span class="text-red-500">*</span></label>
                        <select name="radiology_test_id" id="radiology_test_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Test</option>
                            @foreach($tests as $test)
                                <option value="{{ $test->id }}" data-price="{{ $test->standard_price }}" @selected(old('radiology_test_id') == $test->id)>
                                    {{ $test->name }} ({{ $test->department->name }}) - ₹{{ number_format($test->standard_price, 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('radiology_test_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Equipment Selection (optional) -->
                    <div>
                        <label for="radiology_equipment_id" class="block text-sm font-medium text-gray-700 mb-1">Equipment (Optional)</label>
                        <select name="radiology_equipment_id" id="radiology_equipment_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Auto-assign</option>
                            @foreach($equipment as $eq)
                                <option value="{{ $eq->id }}" @selected(old('radiology_equipment_id') == $eq->id)>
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
                            <option value="Routine" @selected(old('priority', 'Routine') == 'Routine')>Routine</option>
                            <option value="Urgent" @selected(old('priority') == 'Urgent')>Urgent</option>
                            <option value="Emergency" @selected(old('priority') == 'Emergency')>Emergency</option>
                        </select>
                        @error('priority') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Price Fields -->
                    <div>
                        <label for="test_price" class="block text-sm font-medium text-gray-700 mb-1">Test Price (₹)</label>
                        <input type="number" name="test_price" id="test_price" step="0.01" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="{{ old('test_price') }}">
                        @error('test_price') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        <small class="text-gray-500">Leave empty to use standard price</small>
                    </div>

                    <div>
                        <label for="discount" class="block text-sm font-medium text-gray-700 mb-1">Discount (₹)</label>
                        <input type="number" name="discount" id="discount" step="0.01" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        @error('discount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- STAT Checkbox -->
                    <div class="md:col-span-2">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_stat" value="1" @checked(old('is_stat')) class="rounded border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">STAT (Immediate priority - process urgently)</span>
                        </label>
                    </div>

                    <!-- Clinical History -->
                    <div class="md:col-span-2">
                        <label for="clinical_history" class="block text-sm font-medium text-gray-700 mb-1">Clinical History</label>
                        <textarea name="clinical_history" id="clinical_history" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('clinical_history') }}</textarea>
                        @error('clinical_history') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Indication -->
                    <div class="md:col-span-2">
                        <label for="indication" class="block text-sm font-medium text-gray-700 mb-1">Indication (Reason for test)</label>
                        <textarea name="indication" id="indication" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('indication') }}</textarea>
                        @error('indication') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Additional Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes') }}</textarea>
                        @error('notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-4">
                    <a href="{{ route('radiology.requests.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Create Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Auto-fill price when test is selected
    document.getElementById('radiology_test_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const price = selectedOption.getAttribute('data-price');
        if (price) {
            document.getElementById('test_price').value = price;
        }
    });
</script>
@endsection




