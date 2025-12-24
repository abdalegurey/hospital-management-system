@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Edit Admission</h1>
            <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-800">Back to Admissions</a>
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

        <div class="bg-white shadow rounded-lg p-6">
            @if ($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-4 text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admissions.update', $admission) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @php
                    $showCostSection = in_array(auth()->user()->role, ['Receptionist', 'Admin']);
                    $showFollowUpSection = (auth()->user()->role == 'Doctor');
                    $canSeeEquipment = in_array(auth()->user()->role, ['Admin', 'Doctor', 'Receptionist']);
                    $canSeeCosts = in_array(auth()->user()->role, ['Receptionist', 'Admin']);
                    
                    // Calculate cost if showing cost section
                    if ($showCostSection) {
                        $ward = $admission->ward;
                        $pricePerDay = $ward->price_per_day ?? $admission->nightly_rate ?? 5.00;
                        $endDate = $admission->discharge_date ?? $admission->expected_discharge_date ?? now();
                        $days = max(1, $admission->admission_date->diffInDays($endDate));
                        $wardTotal = $days * $pricePerDay;
                        
                        // Calculate equipment total
                        $equipmentTotal = $admission->equipmentUsages->sum('total_cost') ?? 0;
                        $totalCost = $wardTotal + $equipmentTotal;
                    }
                @endphp

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Patient</label>
                        <select name="patient_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $admission->patient_id)==$patient->id)>{{ $patient->full_name ?? ($patient->first_name . ' ' . $patient->last_name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Doctor</label>
                        <select name="doctor_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(old('doctor_id', $admission->doctor_id)==$doctor->id)>Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Ward</label>
                        <select name="ward_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}" @selected(old('ward_id', $admission->ward_id)==$ward->id)>{{ $ward->name }} ({{ $ward->available_beds }} available)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Bed Number</label>
                        <input type="text" name="bed_number" value="{{ old('bed_number', $admission->bed_number) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Admission Date <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="admission_date" id="admission_date" value="{{ old('admission_date', optional($admission->admission_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Expected Discharge Date</label>
                        <input type="datetime-local" name="expected_discharge_date" id="expected_discharge_date" value="{{ old('expected_discharge_date', optional($admission->expected_discharge_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                        <p class="mt-1 text-xs text-gray-500">Patient will be automatically discharged on this date</p>
                    </div>
                </div>
                
                @if($admission->discharge_date)
                <!-- Display Discharge Date (Read-only) -->
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-600 mr-2"></i>
                        <div>
                            <span class="text-sm font-medium text-gray-700">Discharge Date:</span>
                            <span class="ml-2 text-sm font-semibold text-green-700">{{ $admission->discharge_date->format('M d, Y H:i') }}</span>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        This patient has been discharged. Discharge date can only be set by Receptionist through the discharge form.
                    </p>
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
                            Automatically calculated from admission date and expected discharge date
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @php($statuses=['Admitted','Under Observation','Recovering','Ready for Discharge','Discharged','Early Discharge','Transferred'])
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $admission->status)==$status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Admission Notes</label>
                        <textarea name="admission_notes" rows="4" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('admission_notes', $admission->admission_notes) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Discharge Notes</label>
                        <textarea name="discharge_notes" rows="4" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('discharge_notes', $admission->discharge_notes) }}</textarea>
                    </div>
                </div>

                <!-- Equipment Usage Section -->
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
                        @if($admission->equipmentUsages && $admission->equipmentUsages->count() > 0)
                            @foreach($admission->equipmentUsages as $index => $admissionEquipment)
                                <div class="equipment-row grid grid-cols-1 md:grid-cols-{{ $canSeeCosts ? '4' : '3' }} gap-3 items-end">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Equipment</label>
                                        <select name="equipment[{{ $index }}][equipment_id]" class="equipment-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            <option value="">-- Select Equipment --</option>
                                            @foreach($equipmentList as $equipment)
                                                <option value="{{ $equipment->id }}" @selected($admissionEquipment->equipment_id == $equipment->id)>
                                                    {{ $equipment->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Usage Type</label>
                                        <select name="equipment[{{ $index }}][usage_type]" class="equipment-usage-type mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            <option value="per_day" @selected($admissionEquipment->usage_type == 'per_day')>Per Day</option>
                                            <option value="per_hour" @selected($admissionEquipment->usage_type == 'per_hour')>Per Hour</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Quantity (days / hours)</label>
                                        <input type="number" min="1" value="{{ $admissionEquipment->quantity }}" name="equipment[{{ $index }}][quantity]" class="equipment-quantity mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <p class="mt-1 text-xs text-gray-500">Auto-calculated from admission dates (can be edited)</p>
                                    </div>
                                    @if($canSeeCosts)
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Cost</label>
                                        <div class="mt-1 text-sm">
                                            <span class="equipment-unit-price text-gray-500">${{ number_format($admissionEquipment->unit_price ?? 0, 2) }}</span>
                                            <span class="mx-1">×</span>
                                            <span class="equipment-line-total font-semibold text-gray-900">${{ number_format($admissionEquipment->total_cost ?? 0, 2) }}</span>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <button type="button" id="add-equipment-row"
                            class="mt-3 inline-flex items-center px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700">
                        <i class="fas fa-plus mr-1"></i>Add Equipment
                    </button>

                    @if($canSeeCosts)
                    <div class="mt-4 text-sm">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">Total Equipment Cost:</span>
                            <span id="display-equipment-total" class="font-bold text-gray-900">${{ number_format($equipmentTotal, 2) }}</span>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Auto-calculated Cost Display (Hidden from Doctors - Only Receptionist and Admin) -->
                @if($showCostSection)
                    <div class="mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200" id="cost-calculation">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3">Admission Cost (Auto-calculated)</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-white rounded p-3 shadow-sm">
                                <div class="text-xs text-gray-500 mb-1">Price Per Day</div>
                                <div class="text-lg font-bold text-green-700" id="display-price-per-day">${{ number_format($pricePerDay, 2) }}</div>
                            </div>
                            <div class="bg-white rounded p-3 shadow-sm">
                                <div class="text-xs text-gray-500 mb-1">Number of Days</div>
                                <div class="text-lg font-bold text-gray-800" id="display-days">{{ $days }} {{ $days == 1 ? 'day' : 'days' }}</div>
                            </div>
                            <div class="bg-white rounded p-3 shadow-sm border-2 border-green-300">
                                <div class="text-xs text-gray-500 mb-1">Total Cost</div>
                                <div class="text-2xl font-bold text-green-700" id="display-total-cost">${{ number_format($totalCost, 2) }}</div>
                            </div>
                        </div>
                        <div class="mt-3 border-t border-blue-100 pt-3 text-xs text-gray-700 space-y-1">
                            <div class="flex justify-between">
                                <span>Ward Cost:</span>
                                <span id="display-ward-total">${{ number_format($wardTotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Equipment Cost:</span>
                                <span id="display-equipment-total-inline">${{ number_format($equipmentTotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between font-semibold">
                                <span>Grand Total:</span>
                                <span id="display-grand-total">${{ number_format($totalCost, 2) }}</span>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Cost will be automatically recalculated when you change admission/discharge dates and save.
                        </p>
                    </div>
                @endif

                <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
                @if($showFollowUpSection)
                    @include('components.follow-up-form', [
                        'showByDefault' => ($admission->followUp && $admission->followUp->follow_up_days) ? true : false,
                        'helpText' => 'Set a follow-up date for post-discharge checkup. Patient receives free consultation if they return within the specified period.',
                        'followUpDays' => old('follow_up_days', $admission->followUp ? $admission->followUp->follow_up_days : null),
                        'followUpInstructions' => old('follow_up_instructions', $admission->followUp ? $admission->followUp->instructions : ''),
                    ])
                @endif

                <div class="pt-4">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Admission
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('admissions.destroy', $admission) }}" onsubmit="return confirm('Delete this admission?')" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Delete Admission</button>
            </form>
        </div>
    </div>
</div>

@if($canSeeEquipment)
<script>
document.addEventListener('DOMContentLoaded', function() {
    const admissionDateInput = document.getElementById('admission_date');
    const expectedDischargeDateInput = document.getElementById('expected_discharge_date');
    const costCalculationDiv = document.getElementById('cost-calculation');
    const displayPricePerDay = document.getElementById('display-price-per-day');
    const displayDays = document.getElementById('display-days');
    const displayTotalCost = document.getElementById('display-total-cost');
    const displayWardTotal = document.getElementById('display-ward-total');
    const displayEquipmentTotalInline = document.getElementById('display-equipment-total-inline');
    const displayGrandTotal = document.getElementById('display-grand-total');
    const displayTotalDays = document.getElementById('display-total-days');

    const equipmentContainer = document.getElementById('equipment-rows');
    const addEquipmentRowBtn = document.getElementById('add-equipment-row');
    const displayEquipmentTotal = document.getElementById('display-equipment-total');
    
    const canSeeCosts = @json($canSeeCosts ?? false);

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

    const wardPrices = {
        @foreach($wards as $ward)
        {{ $ward->id }}: {{ $ward->price_per_day ?? 5.00 }},
        @endforeach
    };

    let wardTotal = {{ $wardTotal ?? 0 }};
    let equipmentTotal = {{ $equipmentTotal ?? 0 }};

    function getCalculatedDays() {
        const admissionDate = admissionDateInput.value;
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
        // Derive hours from full days to avoid timezone/time-of-day inconsistencies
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

    function calculateCost() {
        const wardId = document.querySelector('select[name="ward_id"]').value;
        const admissionDate = admissionDateInput.value;
        const expectedDischargeDate = expectedDischargeDateInput.value;

        if (!wardId || !admissionDate || !expectedDischargeDate) {
            if (costCalculationDiv) {
                costCalculationDiv.style.display = 'none';
            }
            return;
        }

        const pricePerDay = wardPrices[wardId] || 5.00;
        const days = getCalculatedDays();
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

    function addEquipmentRow() {
        if (!equipmentContainer) return;

        const timestamp = Date.now();
        const initialDays = getCalculatedDays();
        const initialHours = getCalculatedHours();
        const initialQuantity = initialDays > 0 ? initialDays : 1;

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

        const row = document.createElement('div');
        row.className = `equipment-row grid grid-cols-1 md:grid-cols-${canSeeCosts ? '4' : '3'} gap-3 items-end`;
        row.innerHTML = `
            <div>
                <label class="block text-xs font-medium text-gray-700">Equipment</label>
                <select name="equipment[${timestamp}][equipment_id]" class="equipment-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">-- Select Equipment --</option>
                    ${Object.values(equipmentData).map(e => `<option value="${e.id}">${e.name}</option>`).join('')}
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
                <p class="mt-1 text-xs text-gray-500">Auto-calculated from admission dates (can be edited)</p>
            </div>
            ${costColumn}
        `;

        equipmentContainer.appendChild(row);

        const equipmentSelect = row.querySelector('.equipment-select');
        const usageTypeSelect = row.querySelector('.equipment-usage-type');
        const quantityInput = row.querySelector('.equipment-quantity');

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

    // Event listeners
    if (admissionDateInput) {
        admissionDateInput.addEventListener('change', function() {
            calculateTotalDays();
            calculateCost();
            updateEquipmentQuantities();
        });
    }
    if (expectedDischargeDateInput) {
        expectedDischargeDateInput.addEventListener('change', function() {
            calculateTotalDays();
            calculateCost();
            updateEquipmentQuantities();
        });
    }

    const wardSelect = document.querySelector('select[name="ward_id"]');
    if (wardSelect) {
        wardSelect.addEventListener('change', calculateCost);
    }

    // Initialize existing equipment rows
    if (equipmentContainer) {
        equipmentContainer.querySelectorAll('.equipment-row').forEach(row => {
            const equipmentSelect = row.querySelector('.equipment-select');
            const usageTypeSelect = row.querySelector('.equipment-usage-type');
            const quantityInput = row.querySelector('.equipment-quantity');

            if (equipmentSelect) {
                equipmentSelect.addEventListener('change', recalcEquipmentTotals);
            }
            if (usageTypeSelect) {
                usageTypeSelect.addEventListener('change', function() {
                    const usageType = this.value;
                    let calculatedQuantity = 0;

                    if (usageType === 'per_day') {
                        calculatedQuantity = getCalculatedDays();
                    } else if (usageType === 'per_hour') {
                        calculatedQuantity = getCalculatedHours();
                    }

                    if (calculatedQuantity > 0 && quantityInput) {
                        quantityInput.value = calculatedQuantity;
                    }
                    recalcEquipmentTotals();
                });
            }
            if (quantityInput) {
                quantityInput.addEventListener('input', recalcEquipmentTotals);
            }
        });
    }

    if (addEquipmentRowBtn && equipmentContainer) {
        addEquipmentRowBtn.addEventListener('click', addEquipmentRow);
    }

    // Initialize calculations
    calculateTotalDays();
    calculateCost();
    recalcEquipmentTotals();
});
</script>
@endif
@endsection


