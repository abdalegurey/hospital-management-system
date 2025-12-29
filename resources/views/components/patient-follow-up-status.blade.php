{{--
    Patient Follow-Up Status Widget for Receptionist
    
    Usage:
    @include('components.patient-follow-up-status', ['patientId' => $patient->id])
--}}

@php
    $followUpService = app(\App\Services\FollowUpService::class);
    $followUpStatus = $followUpService->getFollowUpStatus($patientId);
@endphp

@if($followUpStatus['has_follow_up'])
    <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 {{ $followUpStatus['is_valid'] ? 'border-green-500' : 'border-red-500' }} mb-6">
        <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-calendar-check mr-2 {{ $followUpStatus['is_valid'] ? 'text-green-600' : 'text-red-600' }}"></i>
            Follow-Up Status
        </h3>
        
        <div class="space-y-3">
            <!-- Status Badge -->
            <div class="flex items-center justify-between">
                <span class="text-gray-700 font-medium">Status:</span>
                @if($followUpStatus['is_valid'])
                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                        <i class="fas fa-check-circle mr-1"></i>VALID ({{ $followUpStatus['days_remaining'] }} days left)
                    </span>
                @else
                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800">
                        <i class="fas fa-times-circle mr-1"></i>EXPIRED ({{ abs($followUpStatus['days_remaining']) }} days ago)
                    </span>
                @endif
            </div>
            
            <!-- Action Type -->
            <div class="flex items-center justify-between">
                <span class="text-gray-700 font-medium">From:</span>
                <span class="text-blue-600 font-semibold">{{ $followUpStatus['action_type'] }}</span>
            </div>
            
            <!-- Action Date -->
            <div class="flex items-center justify-between">
                <span class="text-gray-700 font-medium">Action Date:</span>
                <span class="text-gray-900">{{ $followUpStatus['action_date']->format('M d, Y') }}</span>
            </div>
            
            <!-- Follow-Up Date -->
            <div class="flex items-center justify-between">
                <span class="text-gray-700 font-medium">Follow-Up Due:</span>
                <span class="text-gray-900 font-semibold">{{ $followUpStatus['follow_up_date']->format('M d, Y') }}</span>
            </div>
            
            <!-- Doctor -->
            <div class="flex items-center justify-between">
                <span class="text-gray-700 font-medium">Doctor:</span>
                <span class="text-gray-900">{{ $followUpStatus['doctor_name'] }}</span>
            </div>
            
            <!-- Instructions -->
            @if($followUpStatus['instructions'])
                <div class="bg-blue-50 p-3 rounded-md border border-blue-200 mt-3">
                    <p class="text-sm text-gray-700 font-medium mb-1">Doctor's Instructions:</p>
                    <p class="text-sm text-blue-800 italic">"{{ $followUpStatus['instructions'] }}"</p>
                </div>
            @endif
            
            <!-- Action Button -->
            <div class="mt-4 pt-3 border-t border-gray-200">
                @if($followUpStatus['is_valid'])
                    <a href="{{ route('appointments.create', ['patient_id' => $patientId]) }}" 
                       class="block w-full px-4 py-3 bg-green-600 text-white text-center rounded-lg font-semibold shadow hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Create Follow-Up Appointment (FREE)
                    </a>
                    <p class="text-xs text-center text-green-700 mt-2">
                        ✅ No consultation fee required
                    </p>
                @else
                    <a href="{{ route('appointments.create', ['patient_id' => $patientId]) }}" 
                       class="block w-full px-4 py-3 bg-blue-600 text-white text-center rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                        <i class="fas fa-calendar-plus mr-2"></i>Create New Appointment (Paid)
                    </a>
                    <p class="text-xs text-center text-red-700 mt-2">
                        ❌ Follow-up expired - Regular consultation fee applies
                    </p>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 mb-6">
        <div class="flex items-center text-gray-600">
            <i class="fas fa-info-circle text-2xl mr-3"></i>
            <div>
                <p class="font-medium">No Active Follow-Up</p>
                <p class="text-sm mt-1">Patient will require a new paid appointment.</p>
            </div>
        </div>
    </div>
@endif















