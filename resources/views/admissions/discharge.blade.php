@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-gray-900">
                    <i class="fas fa-sign-out-alt text-blue-600 mr-2"></i>
                    Discharge Patient
                </h1>
                <a href="{{ route('admissions.show', $admission) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Admission Details
                </a>
            </div>

            <!-- Patient Information -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <div class="text-xs text-gray-600 uppercase mb-1">Patient</div>
                        <div class="text-lg font-semibold text-gray-900">
                            {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-600 uppercase mb-1">Admission Date</div>
                        <div class="text-lg font-semibold text-gray-900">
                            {{ $admission->admission_date->format('M d, Y H:i') }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-600 uppercase mb-1">Ward</div>
                        <div class="text-lg font-semibold text-gray-900">
                            {{ $admission->ward->name }} (Bed: {{ $admission->bed_number ?? 'N/A' }})
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admissions.process-discharge', $admission) }}" id="dischargeForm">
                @csrf

                <!-- Discharge Date (Required) -->
                <div class="mb-6">
                    <label for="discharge_date" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt text-blue-600 mr-2"></i>
                        Discharge Date <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="datetime-local" 
                        name="discharge_date" 
                        id="discharge_date"
                        required
                        min="{{ $admission->admission_date->format('Y-m-d\TH:i') }}"
                        value="{{ old('discharge_date', now()->format('Y-m-d\TH:i')) }}"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('discharge_date') border-red-500 @enderror"
                    >
                    <p class="mt-2 text-sm text-gray-600">
                        <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                        Select the actual date and time when the patient left the hospital.
                    </p>
                    @error('discharge_date')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Discharge Notes (Optional) -->
                <div class="mb-6">
                    <label for="discharge_notes" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-sticky-note text-gray-600 mr-2"></i>
                        Discharge Notes (Optional)
                    </label>
                    <textarea 
                        name="discharge_notes" 
                        id="discharge_notes"
                        rows="4"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Enter any additional notes about the discharge..."
                    >{{ old('discharge_notes') }}</textarea>
                </div>

                <!-- Cost Preview (Auto-calculated) -->
                <div class="bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-200 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">
                        <i class="fas fa-calculator text-green-600 mr-2"></i>
                        Estimated Billing Calculation
                    </h3>
                    <div id="costPreview" class="space-y-3">
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Admission Date:</span>
                                <span class="text-sm font-semibold text-gray-900">{{ $admission->admission_date->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Discharge Date:</span>
                                <span class="text-sm font-semibold text-gray-900" id="preview-discharge-date">Select discharge date</span>
                            </div>
                            <div class="flex justify-between items-center mb-2 border-t pt-2">
                                <span class="text-sm font-medium text-gray-700">Total Days:</span>
                                <span class="text-sm font-bold text-blue-600" id="preview-total-days">-</span>
                            </div>
                        </div>

                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Ward Price Per Day:</span>
                                <span class="text-sm font-semibold text-gray-900">${{ number_format($admission->ward->price_per_day ?? $admission->nightly_rate ?? 5.00, 2) }}</span>
                            </div>
                            <div class="flex justify-between items-center mb-2 border-t pt-2">
                                <span class="text-sm font-medium text-gray-700">Ward Total Cost:</span>
                                <span class="text-sm font-bold text-green-600" id="preview-ward-cost">$0.00</span>
                            </div>
                        </div>

                        @if($admission->equipmentUsages && $admission->equipmentUsages->count() > 0)
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-sm font-medium text-gray-700 mb-2">Equipment Used:</div>
                            <div id="preview-equipment-list" class="space-y-2">
                                <!-- Equipment list will be populated by JavaScript -->
                            </div>
                            <div class="flex justify-between items-center mt-3 border-t pt-2">
                                <span class="text-sm font-medium text-gray-700">Equipment Total Cost:</span>
                                <span class="text-sm font-bold text-green-600" id="preview-equipment-cost">$0.00</span>
                            </div>
                        </div>
                        @endif

                        <div class="bg-white rounded-lg p-4 shadow-sm border-2 border-green-300">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-bold text-gray-900">Grand Total:</span>
                                <span class="text-2xl font-bold text-green-700" id="preview-grand-total">$0.00</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Final amount will be calculated automatically when you submit the discharge form.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end space-x-4">
                    <a href="{{ route('admissions.show', $admission) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                        <i class="fas fa-check-circle mr-2"></i>
                        Confirm Discharge
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dischargeDateInput = document.getElementById('discharge_date');
    const admissionDate = new Date('{{ $admission->admission_date->format('Y-m-d\TH:i') }}');
    const pricePerDay = {{ $admission->ward->price_per_day ?? $admission->nightly_rate ?? 5.00 }};
    
    // Equipment data
    const equipmentData = @json($equipmentData ?? []);

    function calculateCosts() {
        const dischargeDateValue = dischargeDateInput.value;
        if (!dischargeDateValue) {
            return;
        }

        const dischargeDate = new Date(dischargeDateValue);
        
        // Calculate total days based on nights stayed (habeen)
        // Example: Admitted Jan 13 at 10:00 AM, Discharged Jan 17 at morning
        // Nights stayed: Jan 13-14 (night 1), Jan 14-15 (night 2), Jan 15-16 (night 3), Jan 16-17 (night 4) = 4 nights
        // Method: Calculate difference in calendar days (date only, not time)
        const admissionDateOnly = new Date(admissionDate.getFullYear(), admissionDate.getMonth(), admissionDate.getDate());
        const dischargeDateOnly = new Date(dischargeDate.getFullYear(), dischargeDate.getMonth(), dischargeDate.getDate());
        
        // Calculate difference in calendar days: Jan 13 to Jan 17 = 4 days (4 nights)
        const timeDiff = dischargeDateOnly.getTime() - admissionDateOnly.getTime();
        const diffDays = Math.max(1, Math.ceil(timeDiff / (1000 * 60 * 60 * 24)));
        
        // Calculate ward cost: days * price per day
        const wardCost = diffDays * pricePerDay;
        
        // Calculate equipment costs
        let equipmentTotal = 0;
        let equipmentHtml = '';
        
        equipmentData.forEach(function(equipment) {
            let usageDuration;
            if (equipment.usage_type === 'per_day') {
                usageDuration = diffDays;
            } else {
                usageDuration = diffDays * 24; // Convert to hours
            }
            
            const equipmentCost = equipment.price * usageDuration;
            equipmentTotal += equipmentCost;
            
            equipmentHtml += `
                <div class="flex justify-between items-center text-xs">
                    <span class="text-gray-600">${equipment.name} (${equipment.usage_type === 'per_day' ? 'Per Day' : 'Per Hour'}):</span>
                    <span class="font-semibold text-gray-900">$${equipmentCost.toFixed(2)}</span>
                </div>
            `;
        });
        
        // Calculate grand total
        const grandTotal = wardCost + equipmentTotal;
        
        // Update preview
        document.getElementById('preview-discharge-date').textContent = dischargeDate.toLocaleString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
        document.getElementById('preview-total-days').textContent = diffDays + ' ' + (diffDays === 1 ? 'day' : 'days');
        document.getElementById('preview-ward-cost').textContent = '$' + wardCost.toFixed(2);
        
        if (equipmentData.length > 0) {
            document.getElementById('preview-equipment-list').innerHTML = equipmentHtml;
            document.getElementById('preview-equipment-cost').textContent = '$' + equipmentTotal.toFixed(2);
        }
        
        document.getElementById('preview-grand-total').textContent = '$' + grandTotal.toFixed(2);
    }

    dischargeDateInput.addEventListener('change', calculateCosts);
    dischargeDateInput.addEventListener('input', calculateCosts);
    
    // Initial calculation
    calculateCosts();
});
</script>
@endsection

