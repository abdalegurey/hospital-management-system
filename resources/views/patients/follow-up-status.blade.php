<!-- Follow-Up Status Component for Patient Search -->
@props(['patient'])

@php
    $followUpService = app(\App\Services\FollowUpService::class);
    $followUpStatus = $followUpService->getFollowUpStatus($patient->id);
@endphp

<div class="bg-white rounded-lg shadow-lg p-6 mb-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-calendar-check text-blue-600 mr-2"></i>Follow-Up Status
    </h3>

    @if($followUpStatus['has_follow_up'])
        @php
            $appointment = $followUpStatus['appointment'];
        @endphp

        <!-- Valid Follow-Up -->
        @if($followUpStatus['is_valid'])
            <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-2"></i>VALID FOLLOW-UP
                        </span>
                    </div>
                </div>
                
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Last Appointment:</span>
                        <span class="font-semibold">{{ $appointment->appointment_date->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Doctor:</span>
                        <span class="font-semibold">Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Valid Until:</span>
                        <span class="font-semibold text-green-600">{{ $appointment->follow_up_date->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Days Remaining:</span>
                        <span class="font-semibold text-green-600">{{ $followUpStatus['days_remaining'] }} days</span>
                    </div>
                </div>

                @if($appointment->follow_up_instructions)
                <div class="mt-3 bg-white p-3 rounded border border-green-200">
                    <p class="text-xs font-semibold text-gray-700 mb-1">📝 Instructions:</p>
                    <p class="text-sm text-gray-600">{{ $appointment->follow_up_instructions }}</p>
                </div>
                @endif

                <div class="mt-4">
                    <a href="{{ route('appointments.create', ['patient_id' => $patient->id, 'doctor_id' => $appointment->doctor_id]) }}" 
                       class="block w-full text-center bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition font-bold shadow-lg">
                        <i class="fas fa-calendar-plus mr-2"></i>Create Follow-Up Appointment (FREE)
                    </a>
                </div>
            </div>

        <!-- Expired Follow-Up -->
        @else
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-red-100 text-red-800">
                            <i class="fas fa-exclamation-triangle mr-2"></i>EXPIRED
                        </span>
                    </div>
                </div>
                
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Last Appointment:</span>
                        <span class="font-semibold">{{ $appointment->appointment_date->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Doctor:</span>
                        <span class="font-semibold">Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Expired On:</span>
                        <span class="font-semibold text-red-600">{{ $appointment->follow_up_date->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Days Since Expiry:</span>
                        <span class="font-semibold text-red-600">{{ abs($followUpStatus['days_remaining'] ?? 0) }} days ago</span>
                    </div>
                </div>

                @if($appointment->follow_up_instructions)
                <div class="mt-3 bg-white p-3 rounded border border-amber-200">
                    <p class="text-xs font-semibold text-gray-700 mb-1">📝 Original Instructions:</p>
                    <p class="text-sm text-gray-600">{{ $appointment->follow_up_instructions }}</p>
                </div>
                @endif

                <div class="mt-4">
                    <a href="{{ route('appointments.create', ['patient_id' => $patient->id, 'doctor_id' => $appointment->doctor_id]) }}" 
                       class="block w-full text-center bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                        <i class="fas fa-calendar-plus mr-2"></i>Create New Appointment (₹{{ number_format($appointment->doctor->consultation_fee ?? 500, 2) }})
                    </a>
                </div>
            </div>
        @endif

    @else
        <!-- No Follow-Up -->
        <div class="bg-gray-50 border border-gray-200 p-4 rounded text-center">
            <i class="fas fa-info-circle text-gray-400 text-3xl mb-2"></i>
            <p class="text-gray-600 text-sm">No active follow-up for this patient</p>
            <div class="mt-3">
                <a href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}" 
                   class="inline-block bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
                    <i class="fas fa-calendar-plus mr-2"></i>Create New Appointment
                </a>
            </div>
        </div>
    @endif
</div>















