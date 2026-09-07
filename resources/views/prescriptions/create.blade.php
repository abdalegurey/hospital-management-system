@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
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

        <div class="mb-6">
            <h1 class="text-3xl font-bold">Create Prescription</h1>
            <p class="text-gray-600 mt-2">Prescribe medicines to your patient</p>
            @if(!empty($prefill['returned_lab_result_id']))
                <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <p class="text-sm text-blue-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        This prescription will be linked to Lab Result #{{ $prefill['returned_lab_result_id'] }}
                    </p>
                </div>
            @endif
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

        <div class="bg-white rounded-lg shadow">
            <form method="POST" action="{{ route('prescriptions.store') }}" class="p-6">
                @csrf

                @if(!empty($prefill['returned_lab_result_id']))
                    <input type="hidden" name="returned_lab_result_id" value="{{ $prefill['returned_lab_result_id'] }}">
                @endif
                @if(!empty($prefill['returned_radiology_result_id']))
                    <input type="hidden" name="returned_radiology_result_id" value="{{ $prefill['returned_radiology_result_id'] }}">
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
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $prefill['patient_id'] ?? null) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Doctor Selection (Hidden, pre-filled) -->
                <input type="hidden" name="doctor_id" value="{{ optional(auth()->user()->doctor)->id }}">

                @if(!empty($prefill['appointment_id']))
                    <input type="hidden" name="appointment_id" value="{{ $prefill['appointment_id'] }}">
                @endif

                @if(!empty($prefill['transplant_appointment_id']))
                    <input type="hidden" name="transplant_appointment_id" value="{{ $prefill['transplant_appointment_id'] }}">
                @endif

                <!-- Diagnosis -->
                <div class="mb-6">
                    <label for="diagnosis" class="block text-sm font-medium text-gray-700 mb-2">
                        Diagnosis <span class="text-red-500">*</span>
                    </label>
                    <textarea name="diagnosis" id="diagnosis" rows="3" required
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('diagnosis') border-red-500 @enderror"
                              placeholder="Enter patient diagnosis...">{{ old('diagnosis') }}</textarea>
                    @error('diagnosis')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Medicines Section -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                Medicines <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-gray-500 mt-1">
                                Select medicine type from the dropdown (e.g., Tablets, Syrups, Injections, Capsules).
                            </p>
                        </div>
                        <button type="button" id="add-medicine" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-plus mr-2"></i>Add Medicine
                        </button>
                    </div>

                    <div id="medicines-container" class="space-y-4">
                        <div class="medicine-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                <!-- Medicine Name (Text Input) -->
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                                    <input type="text" name="medicines[0][name]" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                           placeholder="e.g., Paracetamol"
                                           value="{{ old('medicines.0.name') }}">
                                </div>

                                <!-- Type of Medicine -->
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Type of Medicine</label>
                                    @include('pharmacist.partials.type-of-medicine-search-combobox', [
                                        'fieldName' => 'medicines[0][type_of_medicine_id]',
                                        'types' => $typeOfMedicines,
                                        'selectedId' => old('medicines.0.type_of_medicine_id'),
                                        'required' => true,
                                        'compact' => true,
                                    ])
                                </div>

                                <!-- Quantity -->
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Quantity</label>
                                    <input type="number" name="medicines[0][quantity]" min="1" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                           value="{{ old('medicines.0.quantity', 1) }}">
                                </div>

                                <!-- Dosage -->
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Dosage</label>
                                    <input type="text" name="medicines[0][dosage]" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                           placeholder="e.g., 500mg"
                                           value="{{ old('medicines.0.dosage') }}">
                                </div>

                                <!-- Frequency -->
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Frequency</label>
                                    <input type="text" name="medicines[0][frequency]" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                           placeholder="e.g., 2x daily"
                                           value="{{ old('medicines.0.frequency') }}">
                                </div>
                            </div>

                            <!-- Instructions -->
                            <div class="mt-3">
                                <label class="block text-xs font-medium text-gray-700 mb-1">Instructions</label>
                                <textarea name="medicines[0][instructions]" rows="2" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                                          placeholder="Special instructions for patient...">{{ old('medicines.0.instructions') }}</textarea>
                            </div>

                            <!-- Remove Button -->
                            <div class="mt-3">
                                <button type="button" class="remove-medicine bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 w-full transition">
                                    <i class="fas fa-trash mr-2"></i>Remove
                                </button>
                            </div>
                        </div>
                    </div>

                    <template id="prescription-type-combobox-tpl">
                        @include('pharmacist.partials.type-of-medicine-search-combobox', [
                            'fieldName' => 'medicines[__INDEX__][type_of_medicine_id]',
                            'types' => $typeOfMedicines,
                            'required' => true,
                            'compact' => true,
                        ])
                    </template>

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
                              placeholder="Any special notes for pharmacy...">{{ old('notes') }}</textarea>
                </div>

                <!-- Follow-Up Section (OPTIONAL) -->
                @include('components.follow-up-form', [
                    'showByDefault' => true,
                    'helpText' => 'If the patient needs to return for a follow-up consultation after taking this medication, specify the number of days. Free consultation if within the period.'
                ])

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('prescriptions.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-paper-plane mr-2"></i>Send to Pharmacy
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let medicineCount = 1;

    const addBtn = document.getElementById('add-medicine');
    const container = document.getElementById('medicines-container');
    const typeTpl = document.getElementById('prescription-type-combobox-tpl');

    function initTypeComboboxes(root) {
        if (!window.TypeOfMedicineSearchCombobox) return;
        (root || document).querySelectorAll('.type-of-medicine-search-combobox').forEach(function (el) {
            if (!el.closest('#prescription-type-combobox-tpl')) {
                TypeOfMedicineSearchCombobox.init(el);
            }
        });
    }

    initTypeComboboxes(document);

    addBtn.addEventListener('click', function() {
        const typeCell = typeTpl ? typeTpl.innerHTML.replace(/__INDEX__/g, medicineCount) : '';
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
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Type of Medicine</label>
                                    ${typeCell}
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
        const newRow = container.lastElementChild;
        initTypeComboboxes(newRow);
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
