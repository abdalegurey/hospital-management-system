@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Edit Prescription #{{ $prescription->id }}</h1>
            <p class="text-gray-600 mt-2">Update prescription details</p>
        </div>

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
            <form method="POST" action="{{ route('prescriptions.update', $prescription) }}" class="p-6">
                @csrf
                @method('PUT')

                <!-- Patient Selection -->
                <div class="mb-6">
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Patient <span class="text-red-500">*</span>
                    </label>
                    <select name="patient_id" id="patient_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('patient_id') border-red-500 @enderror">
                        <option value="">-- Select a Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $prescription->patient_id) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Appointment Selection (Optional) -->
                <div class="mb-6">
                    <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Appointment (Optional)
                    </label>
                    <select name="appointment_id" id="appointment_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('appointment_id') border-red-500 @enderror">
                        <option value="">-- No Appointment --</option>
                        @foreach(($appointments ?? collect()) as $appt)
                            <option value="{{ $appt->id }}" @selected(old('appointment_id', $prescription->appointment_id) == $appt->id)>
                                #{{ $appt->id }}
                                @if(!empty($appt->appointment_date))
                                    - {{ \Illuminate\Support\Carbon::parse($appt->appointment_date)->format('M d, Y') }}
                                @endif
                                @if($appt->doctor)
                                    - Dr. {{ $appt->doctor->first_name }} {{ $appt->doctor->last_name }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('appointment_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if(auth()->user()->role === 'transplant_hear_doctor')
                <!-- Transplant Appointment Selection (Optional) -->
                <div class="mb-6">
                    <label for="transplant_appointment_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Transplant Appointment (Optional)
                    </label>
                    <select name="transplant_appointment_id" id="transplant_appointment_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('transplant_appointment_id') border-red-500 @enderror">
                        <option value="">-- No Transplant Appointment --</option>
                        @foreach(($transplantAppointments ?? collect()) as $tx)
                            <option value="{{ $tx->id }}" @selected(old('transplant_appointment_id', $prescription->transplant_appointment_id) == $tx->id)>
                                Appointment #{{ $tx->id }}
                                @if($tx->patient)
                                    - {{ $tx->patient->first_name }} {{ $tx->patient->last_name }}
                                @endif
                                @if(!empty($tx->appointment_date))
                                    - {{ \Illuminate\Support\Carbon::parse($tx->appointment_date)->format('M d, Y') }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('transplant_appointment_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">
                        If you select a transplant appointment, it will override the normal appointment.
                    </p>
                </div>
                @endif

                <!-- Diagnosis -->
                <div class="mb-6">
                    <label for="diagnosis" class="block text-sm font-medium text-gray-700 mb-2">
                        Diagnosis <span class="text-red-500">*</span>
                    </label>
                    <textarea name="diagnosis" id="diagnosis" rows="3" required
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('diagnosis') border-red-500 @enderror"
                              placeholder="Enter patient diagnosis...">{{ old('diagnosis', $prescription->diagnosis) }}</textarea>
                    @error('diagnosis')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Medicines Section -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <label class="block text-sm font-medium text-gray-700">
                            Medicines <span class="text-red-500">*</span>
                        </label>
                        <button type="button" id="add-medicine" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-plus mr-2"></i>Add Medicine
                        </button>
                    </div>

                    <div id="medicines-container" class="space-y-4">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $index => $medicine)
                                <div class="medicine-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                        <!-- Medicine Name (Text Input) -->
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                                            <input type="text" name="medicines[{{ $index }}][name]" required 
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                                   placeholder="e.g., Paracetamol"
                                                   value="{{ old('medicines.'.$index.'.name', $medicine['name']) }}">
                                        </div>

                                        <!-- Type of Medicine -->
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Type of Medicine <span class="text-red-500">*</span></label>
                                            <select name="medicines[{{ $index }}][type_of_medicine_id]" required
                                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 @error('medicines.'.$index.'.type_of_medicine_id') border-red-500 @enderror">
                                                <option value="">Select type</option>
                                                @foreach($typeOfMedicines as $type)
                                                    <option value="{{ $type->id }}" @selected(old('medicines.'.$index.'.type_of_medicine_id', $medicine['type_of_medicine_id'] ?? '') == $type->id)>
                                                        {{ $type->type_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('medicines.'.$index.'.type_of_medicine_id')
                                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <!-- Quantity -->
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Quantity</label>
                                            <input type="number" name="medicines[{{ $index }}][quantity]" min="1" required 
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                                   value="{{ old('medicines.'.$index.'.quantity', $medicine['quantity']) }}">
                                        </div>

                                        <!-- Dosage -->
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Dosage</label>
                                            <input type="text" name="medicines[{{ $index }}][dosage]" required 
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                                   placeholder="e.g., 500mg"
                                                   value="{{ old('medicines.'.$index.'.dosage', $medicine['dosage']) }}">
                                        </div>

                                        <!-- Frequency -->
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Frequency</label>
                                            <input type="text" name="medicines[{{ $index }}][frequency]" required 
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                                   placeholder="e.g., 2x daily"
                                                   value="{{ old('medicines.'.$index.'.frequency', $medicine['frequency']) }}">
                                        </div>
                                    </div>

                                    <!-- Instructions -->
                                    <div class="mt-3">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Instructions</label>
                                        <textarea name="medicines[{{ $index }}][instructions]" rows="2" 
                                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                                  placeholder="Special instructions for patient...">{{ old('medicines.'.$index.'.instructions', $medicine['instructions'] ?? '') }}</textarea>
                                    </div>

                                    <!-- Remove Button -->
                                    <div class="mt-3">
                                        <button type="button" class="remove-medicine bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 w-full transition">
                                            <i class="fas fa-trash mr-2"></i>Remove
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="medicine-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                                        <input type="text" name="medicines[0][name]" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                               placeholder="e.g., Paracetamol">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Type of Medicine <span class="text-red-500">*</span></label>
                                        <select name="medicines[0][type_of_medicine_id]" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 @error('medicines.0.type_of_medicine_id') border-red-500 @enderror">
                                            <option value="">Select type</option>
                                            @foreach($typeOfMedicines as $type)
                                                <option value="{{ $type->id }}" @selected(old('medicines.0.type_of_medicine_id') == $type->id)>
                                                    {{ $type->type_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('medicines.0.type_of_medicine_id')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Quantity</label>
                                        <input type="number" name="medicines[0][quantity]" min="1" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" value="1">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Dosage</label>
                                        <input type="text" name="medicines[0][dosage]" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                                               placeholder="e.g., 500mg">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Frequency</label>
                                        <input type="text" name="medicines[0][frequency]" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                                               placeholder="e.g., 2x daily">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Instructions</label>
                                    <textarea name="medicines[0][instructions]" rows="2" 
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                                              placeholder="Special instructions..."></textarea>
                                </div>
                                <div class="mt-3">
                                    <button type="button" class="remove-medicine bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 w-full transition">
                                        <i class="fas fa-trash mr-2"></i>Remove
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    @error('medicines')
                        <p class="text-red-500 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Additional Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="Any special notes for pharmacy...">{{ old('notes', $prescription->notes) }}</textarea>
                </div>

                <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
                @if(in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true))
                    @php
                        $hasFollowUp = $prescription->followUp && $prescription->followUp->follow_up_days;
                        $followUpDays = old('follow_up_days', $prescription->followUp ? $prescription->followUp->follow_up_days : null);
                        $followUpInstructions = old('follow_up_instructions', $prescription->followUp ? $prescription->followUp->instructions : '');
                    @endphp
                    @include('components.follow-up-form', [
                        'showByDefault' => $hasFollowUp ? true : false,
                        'helpText' => 'If the patient needs to return for a follow-up consultation, specify the number of days. Free consultation within the period.',
                        'followUpDays' => $followUpDays,
                        'followUpInstructions' => $followUpInstructions,
                    ])
                @endif

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('prescriptions.show', $prescription) }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>Update Prescription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let medicineCount = {{ $prescription->medicines_data && is_array($prescription->medicines_data) ? count($prescription->medicines_data) : 1 }};

    const addBtn = document.getElementById('add-medicine');
    const container = document.getElementById('medicines-container');

    addBtn.addEventListener('click', function() {
        const medicineRow = `
            <div class="medicine-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                        <input type="text" name="medicines[${medicineCount}][name]" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                               placeholder="e.g., Paracetamol">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Type of Medicine <span class="text-red-500">*</span></label>
                        <select name="medicines[${medicineCount}][type_of_medicine_id]" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                            <option value="">Select type</option>
                            @foreach($typeOfMedicines as $type)
                                <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" name="medicines[${medicineCount}][quantity]" min="1" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" value="1">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Dosage</label>
                        <input type="text" name="medicines[${medicineCount}][dosage]" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                               placeholder="e.g., 500mg">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Frequency</label>
                        <input type="text" name="medicines[${medicineCount}][frequency]" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                               placeholder="e.g., 2x daily">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Instructions</label>
                    <textarea name="medicines[${medicineCount}][instructions]" rows="2" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500" 
                              placeholder="Special instructions..."></textarea>
                </div>
                <div class="mt-3">
                    <button type="button" class="remove-medicine bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 w-full transition">
                        <i class="fas fa-trash mr-2"></i>Remove
                    </button>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', medicineRow);
        medicineCount++;
        attachRemoveHandlers();
    });

    function attachRemoveHandlers() {
        document.querySelectorAll('.remove-medicine').forEach(btn => {
            btn.addEventListener('click', function() {
                if (document.querySelectorAll('.medicine-row').length > 1) {
                    this.closest('.medicine-row').remove();
                } else {
                    alert('At least one medicine must be prescribed');
                }
            });
        });
    }

    attachRemoveHandlers();
});
</script>
@endsection






