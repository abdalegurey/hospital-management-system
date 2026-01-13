@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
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

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Admission Details</h1>
            <div class="flex space-x-3">
                @if(auth()->user()->role === 'Doctor' || Gate::check('is_receptionist'))
                    <a href="{{ route('admissions.edit', $admission) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </a>
                @endif
                @if(Gate::check('is_receptionist') && !in_array($admission->status, ['Discharged', 'Early Discharge']))
                    <a href="{{ route('admissions.discharge', $admission) }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-sign-out-alt mr-1"></i> Discharge Patient
                    </a>
                @endif
                <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-800 px-4 py-2">Back</a>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="text-sm text-gray-500">Patient</div>
                    <div class="text-base font-medium">{{ $admission->patient->full_name ?? ($admission->patient->first_name . ' ' . $admission->patient->last_name) }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Doctor</div>
                    <div class="text-base font-medium">Dr. {{ $admission->doctor->first_name }} {{ $admission->doctor->last_name }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Ward</div>
                    <div class="text-base font-medium">{{ $admission->ward->name }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Bed Number</div>
                    <div class="text-base font-medium">{{ $admission->bed_number ?? 'N/A' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded bg-blue-50 p-4 text-blue-800">
                    <div class="text-xs uppercase">Admission Date</div>
                    <div class="text-lg font-semibold">{{ optional($admission->admission_date)->format('M d, Y H:i') }}</div>
                </div>
                <div class="rounded bg-gray-50 p-4 text-gray-800">
                    <div class="text-xs uppercase">Discharge Date</div>
                    <div class="text-lg font-semibold">{{ optional($admission->discharge_date)->format('M d, Y H:i') ?? 'N/A' }}</div>
                </div>
                <div class="rounded bg-green-50 p-4 text-green-800">
                    <div class="text-xs uppercase">Status</div>
                    <div class="text-lg font-semibold">{{ $admission->status }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="text-sm text-gray-500">Admission Notes</div>
                    <div class="text-base">{{ $admission->admission_notes ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Discharge Notes</div>
                    <div class="text-base">{{ $admission->discharge_notes ?? '-' }}</div>
                </div>
            </div>

            <div class="pt-2 text-sm text-gray-500">
                <div>Admitted by: {{ optional($admission->admittedBy)->name ?? '-' }}</div>
                <div>Discharged by: {{ optional($admission->dischargedBy)->name ?? '-' }}</div>
            </div>

            <!-- Payment Calculation Section (Receptionist View - Full Details) -->
            @if(Gate::check('is_receptionist') || auth()->user()->role === 'Admin')
                <div class="border-t pt-6 mt-6">
                    <h3 class="text-lg font-semibold mb-4 text-gray-800">
                        <i class="fas fa-dollar-sign text-green-600 mr-2"></i>
                        Admission Billing Details
                    </h3>
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-6 border border-blue-200">
                        @php
                            // Use billing service for consistent calculations
                            $billingService = app(\App\Services\AdmissionBillingService::class);
                            $billing = $billingService->calculateBill($admission);
                            
                            $ward = $admission->ward;
                            $pricePerDay = $billing['nightly_rate'];
                            $days = $billing['nights'];
                            $wardCost = $billing['ward_subtotal'];
                            $equipmentTotal = $billing['equipment_total'];
                            $grandTotal = $billing['total_amount'];
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Admission Date</div>
                                <div class="text-lg font-semibold text-gray-800">{{ $admission->admission_date->format('M d, Y H:i') }}</div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Discharge Date</div>
                                <div class="text-lg font-semibold text-gray-800">
                                    {{ $admission->discharge_date ? $admission->discharge_date->format('M d, Y H:i') : 'Not Discharged' }}
                                </div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Total Days Stayed</div>
                                <div class="text-lg font-semibold text-blue-700">{{ $days }} {{ $days == 1 ? 'day' : 'days' }}</div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Ward Price Per Day</div>
                                <div class="text-lg font-semibold text-green-700">${{ number_format($pricePerDay, 2) }}</div>
                            </div>
                        </div>

                        <!-- Ward Cost -->
                        <div class="bg-white rounded-lg p-4 shadow-sm mb-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Ward Total Cost:</span>
                                <span class="text-lg font-bold text-green-700">${{ number_format($wardCost, 2) }}</span>
                            </div>
                        </div>

                        <!-- Equipment Costs -->
                        @if($admission->equipmentUsages && $admission->equipmentUsages->count() > 0)
                        <div class="bg-white rounded-lg p-4 shadow-sm mb-4">
                            <div class="text-sm font-medium text-gray-700 mb-3">Equipment Used:</div>
                            <div class="space-y-2">
                                @foreach($admission->equipmentUsages as $usage)
                                    @php
                                        // Recalculate equipment cost based on actual days for display
                                        $equipment = $usage->equipment;
                                        if ($equipment) {
                                            if ($usage->usage_type === 'per_day') {
                                                $usageDuration = $days;
                                            } else {
                                                $usageDuration = $days * 24; // Convert to hours
                                            }
                                            $recalculatedCost = $equipment->rental_price * $usageDuration;
                                        } else {
                                            $recalculatedCost = $usage->total_cost ?? 0;
                                        }
                                    @endphp
                                    <div class="flex justify-between items-center text-sm">
                                        <span class="text-gray-600">
                                            {{ optional($usage->equipment)->name ?? 'N/A' }} 
                                            ({{ $usage->usage_type === 'per_day' ? 'Per Day' : 'Per Hour' }})
                                        </span>
                                        <span class="font-semibold text-gray-900">${{ number_format($recalculatedCost, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex justify-between items-center mt-3 border-t pt-2">
                                <span class="text-sm font-medium text-gray-700">Equipment Total Cost:</span>
                                <span class="text-lg font-bold text-green-700">${{ number_format($equipmentTotal, 2) }}</span>
                            </div>
                        </div>
                        @endif

                        <!-- Grand Total -->
                        <div class="bg-white rounded-lg p-4 shadow-sm border-2 border-green-300">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-bold text-gray-900">Final Total Amount:</span>
                                <span class="text-2xl font-bold text-green-700">${{ number_format($grandTotal, 2) }}</span>
                            </div>
                            @if($admission->discount > 0)
                                <div class="flex justify-between items-center mt-2 text-red-600">
                                    <span class="text-sm">Discount:</span>
                                    <span class="text-sm font-semibold">-${{ number_format($admission->discount, 2) }}</span>
                                </div>
                                <div class="flex justify-between items-center mt-2 border-t pt-2">
                                    <span class="text-base font-semibold">Amount After Discount:</span>
                                    <span class="text-xl font-bold text-green-700">${{ number_format($grandTotal - $admission->discount, 2) }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="mt-4 text-xs text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            @if($admission->discharge_date)
                                <span class="text-green-600 font-semibold">Final calculation based on actual discharge date.</span>
                            @else
                                <span class="text-yellow-600 font-semibold">Estimated cost. Final amount will be calculated when patient is discharged.</span>
                            @endif
                        </div>

                        <!-- Payment Status Display -->
                        <div class="mt-4 bg-white rounded-lg p-4 shadow-sm border {{ $admission->payment_status === 'Paid' ? 'border-green-300' : ($admission->payment_status === 'Partial' ? 'border-yellow-300' : 'border-gray-300') }}">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="text-sm text-gray-600">Payment Status:</div>
                                    <div class="text-lg font-semibold {{ $admission->payment_status === 'Paid' ? 'text-green-600' : ($admission->payment_status === 'Partial' ? 'text-yellow-600' : 'text-red-600') }}">
                                        {{ $admission->payment_status ?? 'Unpaid' }}
                                    </div>
                                    @if($admission->amount_paid > 0)
                                        <div class="text-sm text-gray-600 mt-1">
                                            Amount Paid: <span class="font-semibold">${{ number_format($admission->amount_paid, 2) }}</span>
                                        </div>
                                        @if($admission->paymentReceiver)
                                        <div class="text-xs text-gray-500 mt-1">
                                            Collected by: {{ $admission->paymentReceiver->name }} on {{ $admission->payment_date ? $admission->payment_date->format('M d, Y h:i A') : 'N/A' }}
                                        </div>
                                        @endif
                                    @endif
                                </div>
                                @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && ($admission->amount_paid > 0 || $admission->payment_status === 'Partial'))
                                <a href="{{ route('payments.edit-admission', $admission) }}" 
                                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">
                                    <i class="fas fa-edit mr-1"></i>Edit Payment
                                </a>
                                @endif
                            </div>
                        </div>

                        @if(!$admission->discharge_date && Gate::check('is_receptionist'))
                        <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <p class="text-sm text-yellow-800">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                <strong>Action Required:</strong> Patient has not been discharged yet. Click "Discharge Patient" button above to complete discharge and finalize billing.
                            </p>
                        </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection



















