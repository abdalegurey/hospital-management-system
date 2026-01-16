@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Appointment Details</h1>
            <div class="space-x-2">
                @can('appointment.pdf')
                    <a href="{{ route('appointments.pdf', $appointment) }}" class="px-3 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-1"></i>Download PDF
                    </a>
                @endcan
                @can('appointment.edit')
                    <a href="{{ route('appointments.edit', $appointment) }}" class="px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Edit</a>
                @endcan
                <a href="{{ route('appointments.index') }}" class="px-3 py-2 border rounded hover:bg-gray-100">Back</a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div class="mb-6 bg-blue-100 border-l-4 border-blue-500 text-blue-700 px-4 py-3 rounded">
                <i class="fas fa-info-circle mr-2"></i>{{ session('info') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Core Details -->
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-xl font-semibold">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</h2>
                            <p class="text-gray-600 text-sm">Patient</p>
                        </div>
                        <div class="flex gap-2">
                            <!-- Appointment Type Badge -->
                            @if($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up)
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                    <i class="fas fa-redo mr-1"></i>Follow-Up
                                </span>
                            @else
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                    <i class="fas fa-calendar-plus mr-1"></i>New
                                </span>
                            @endif
                            
                            <!-- Status Badge -->
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                @if($appointment->status === 'Scheduled') bg-blue-100 text-blue-800
                                @elseif($appointment->status === 'In Progress') bg-yellow-100 text-yellow-800
                                @elseif($appointment->status === 'Completed') bg-green-100 text-green-800
                                @elseif($appointment->status === 'Cancelled') bg-red-100 text-red-800
                                @elseif($appointment->status === 'Pending Payment') bg-purple-100 text-purple-800
                                @else bg-gray-100 text-gray-800 @endif">
                                {{ $appointment->status }}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-500">Doctor</p>
                            <p class="font-medium">Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Department</p>
                            <p class="font-medium">{{ $appointment->department->name }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Date</p>
                            <p class="font-medium">{{ $appointment->appointment_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Time</p>
                            <p class="font-medium">{{ $appointment->appointment_date->format('H:i') }}</p>
                        </div>
                        @if($appointment->daily_appointment_number)
                        <div>
                            <p class="text-gray-500">Daily Appointment #</p>
                            <p class="font-medium text-green-600 font-bold text-lg">#{{ $appointment->daily_appointment_number }}</p>
                        </div>
                        @endif
                        @if($appointment->global_appointment_code)
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Global Appointment Code</p>
                            <p class="font-medium text-red-600 font-bold text-xl font-mono">{{ $appointment->global_appointment_code }}</p>
                        </div>
                        @endif
                        <div>
                            <p class="text-gray-500">Consultation Fee</p>
                            <p class="font-medium {{ ($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up) ? 'text-green-600' : 'text-blue-600' }}">
                                @if($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up)
                                    <span class="font-bold">FREE</span> <span class="text-xs text-gray-500">(Follow-Up)</span>
                                @else
                                    ${{ number_format($appointment->consultation_fee ?? 0, 2) }}
                                @endif
                            </p>
                        </div>
                        @if(!($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up))
                        <div>
                            <p class="text-gray-500">Payment Status</p>
                            <p class="font-medium">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full
                                    {{ $appointment->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : 
                                       ($appointment->payment_status === 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $appointment->payment_status ?? 'Unpaid' }}
                                </span>
                            </p>
                            @if($appointment->payment_status === 'Partial' || $appointment->payment_status === 'Unpaid')
                            <p class="text-xs text-gray-500 mt-1">
                                Paid: ${{ number_format($appointment->amount_paid ?? 0, 2) }} / 
                                Total: ${{ number_format($appointment->consultation_fee ?? 0, 2) }}
                            </p>
                            @endif
                            @if($appointment->paymentReceiver)
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-user mr-1"></i>Collected by: {{ $appointment->paymentReceiver->name }}
                            </p>
                            @endif
                        </div>
                        @if($appointment->creator)
                        <div>
                            <p class="text-gray-500">Created By</p>
                            <p class="font-medium">{{ $appointment->creator->name }}</p>
                        </div>
                        @endif
                        @endif
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Reason</p>
                            <p class="font-medium">{{ $appointment->reason ?: 'General Checkup' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Notes</p>
                            <p class="font-medium whitespace-pre-line">{{ $appointment->notes ?: '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Services Provided in This Appointment -->
                @php
                    // Fetch ALL services for THIS PATIENT (complete medical overview)
                    $appointmentPrescriptions = \App\Models\Prescription::with(['doctor', 'medicines'])
                        ->where('patient_id', $appointment->patient_id)
                        ->orderByDesc('created_at')
                        ->get();
                    
                    $appointmentLabRequests = \App\Models\LabRequest::with(['doctor'])
                        ->where('patient_id', $appointment->patient_id)
                        ->orderByDesc('created_at')
                        ->get();
                    
                    $appointmentRadiologyRequests = \App\Models\RadiologyRequest::with(['doctor', 'radiologyTest'])
                        ->where('patient_id', $appointment->patient_id)
                        ->orderByDesc('created_at')
                        ->get();
                    
                    $appointmentSurgeries = \App\Models\Surgery::with(['doctor'])
                        ->where('patient_id', $appointment->patient_id)
                        ->orderByDesc('surgery_date')
                        ->get();
                    
                    $appointmentAdmissions = \App\Models\Admission::with(['doctor', 'ward'])
                        ->where('patient_id', $appointment->patient_id)
                        ->orderByDesc('admission_date')
                        ->get();
                    
                    $hasAppointmentServices = $appointmentPrescriptions->count() + $appointmentLabRequests->count() +
                                              $appointmentRadiologyRequests->count() + $appointmentSurgeries->count() + 
                                              $appointmentAdmissions->count() > 0;
                @endphp

                @if($hasAppointmentServices)
                <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-blue-500">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="fas fa-clipboard-check text-blue-600 mr-2"></i>
                        All Services for {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">Complete medical services overview</p>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service Type</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <!-- Prescriptions -->
                                @foreach($appointmentPrescriptions as $prescription)
                                <tr class="hover:bg-indigo-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-prescription-bottle text-indigo-600 mr-2"></i>
                                            <span class="text-sm font-semibold text-indigo-900">Prescription</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900">
                                            @if($prescription->medicines && $prescription->medicines->count() > 0)
                                                <span class="font-semibold">Medicines:</span>
                                                @foreach($prescription->medicines->take(2) as $medicine)
                                                    <span class="inline-block bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded text-xs mr-1">
                                                        {{ $medicine->medicine_name }}
                                                    </span>
                                                @endforeach
                                                @if($prescription->medicines->count() > 2)
                                                    <span class="text-xs text-gray-500">+{{ $prescription->medicines->count() - 2 }} more</span>
                                                @endif
                                            @else
                                                <span class="text-gray-500 italic">No medicines specified</span>
                                            @endif
                                        </div>
                                        @if($prescription->diagnosis)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Diagnosis:</span> {{ Str::limit($prescription->diagnosis, 50) }}
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $prescription->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($prescription->status ?? 'Pending') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        {{ $prescription->created_at->format('M d, Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                        <a href="{{ route('prescriptions.show', $prescription) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                            View Details →
                                        </a>
                                    </td>
                                </tr>
                                @endforeach

                                <!-- Lab Requests -->
                                @foreach($appointmentLabRequests as $labRequest)
                                <tr class="hover:bg-yellow-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-flask text-yellow-600 mr-2"></i>
                                            <span class="text-sm font-semibold text-yellow-900">Lab Request</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900">
                                            @if($labRequest->tests && is_array($labRequest->tests) && count($labRequest->tests) > 0)
                                                <span class="font-semibold">Tests:</span>
                                                @foreach(array_slice($labRequest->tests, 0, 2) as $test)
                                                    <span class="inline-block bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded text-xs mr-1">
                                                        {{ is_array($test) ? ($test['test_name'] ?? $test['name'] ?? 'Unknown') : $test }}
                                                    </span>
                                                @endforeach
                                                @if(count($labRequest->tests) > 2)
                                                    <span class="text-xs text-gray-500">+{{ count($labRequest->tests) - 2 }} more</span>
                                                @endif
                                            @elseif($labRequest->custom_test_name)
                                                <span class="font-semibold">Custom Test:</span>
                                                <span class="inline-block bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded text-xs">
                                                    {{ $labRequest->custom_test_name }}
                                                </span>
                                            @else
                                                <span class="text-gray-500 italic">No tests specified</span>
                                            @endif
                                        </div>
                                        @if($labRequest->clinical_notes)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($labRequest->clinical_notes, 50) }}
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                            {{ $labRequest->status === 'Completed' ? 'bg-green-100 text-green-800' : 
                                               ($labRequest->status === 'Pending Payment' || $labRequest->status === 'Scheduled' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ $labRequest->status ?? 'Pending' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        {{ $labRequest->created_at->format('M d, Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                        <a href="{{ route('lab-requests.show', $labRequest) }}" class="text-yellow-600 hover:text-yellow-900 font-semibold">
                                            View Details →
                                        </a>
                                    </td>
                                </tr>
                                @endforeach

                                <!-- Radiology Requests -->
                                @foreach($appointmentRadiologyRequests as $radiologyRequest)
                                <tr class="hover:bg-teal-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-x-ray text-teal-600 mr-2"></i>
                                            <span class="text-sm font-semibold text-teal-900">Radiology Request</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900">
                                            @if($radiologyRequest->radiologyTest)
                                                <span class="font-semibold">Test:</span>
                                                <span class="inline-block bg-teal-100 text-teal-800 px-2 py-0.5 rounded text-xs">
                                                    {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->test_name }}
                                                </span>
                                            @else
                                                <span class="text-gray-500 italic">No test specified</span>
                                            @endif
                                        </div>
                                        @if($radiologyRequest->indication)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Indication:</span> {{ Str::limit($radiologyRequest->indication, 50) }}
                                        </div>
                                        @endif
                                        @if($radiologyRequest->priority)
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold
                                                {{ $radiologyRequest->priority === 'urgent' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800' }}">
                                                {{ ucfirst($radiologyRequest->priority) }}
                                            </span>
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                            {{ $radiologyRequest->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                               ($radiologyRequest->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ ucfirst($radiologyRequest->status ?? 'Pending') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        {{ $radiologyRequest->created_at->format('M d, Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                        <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" class="text-teal-600 hover:text-teal-900 font-semibold">
                                            View Details →
                                        </a>
                                    </td>
                                </tr>
                                @endforeach

                                <!-- Surgeries -->
                                @foreach($appointmentSurgeries as $surgery)
                                <tr class="hover:bg-red-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-procedures text-red-600 mr-2"></i>
                                            <span class="text-sm font-semibold text-red-900">Surgery</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900">
                                            @if($surgery->surgery_type)
                                                <span class="font-semibold">Type:</span>
                                                <span class="inline-block bg-red-100 text-red-800 px-2 py-0.5 rounded text-xs">
                                                    {{ $surgery->surgery_type }}
                                                </span>
                                            @else
                                                <span class="text-gray-500 italic">Type not specified</span>
                                            @endif
                                        </div>
                                        @if($surgery->notes)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($surgery->notes, 50) }}
                                        </div>
                                        @endif
                                        @if($surgery->estimated_duration)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Duration:</span> {{ $surgery->estimated_duration }} min
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                            {{ $surgery->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                               ($surgery->status === 'scheduled' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ ucfirst($surgery->status ?? 'Pending') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        {{ $surgery->surgery_date ? $surgery->surgery_date->format('M d, Y') : 'Not scheduled' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                        <a href="{{ route('surgeries.show', $surgery) }}" class="text-red-600 hover:text-red-900 font-semibold">
                                            View Details →
                                        </a>
                                    </td>
                                </tr>
                                @endforeach

                                <!-- Admissions -->
                                @foreach($appointmentAdmissions as $admission)
                                <tr class="hover:bg-green-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <i class="fas fa-hospital-user text-green-600 mr-2"></i>
                                            <span class="text-sm font-semibold text-green-900">Admission</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900">
                                            @if($admission->ward)
                                                <span class="font-semibold">Ward:</span>
                                                <span class="inline-block bg-green-100 text-green-800 px-2 py-0.5 rounded text-xs mr-1">
                                                    {{ $admission->ward->name ?? 'Ward #' . $admission->ward_id }}
                                                </span>
                                            @endif
                                            @if($admission->bed_number)
                                                <span class="inline-block bg-green-100 text-green-800 px-2 py-0.5 rounded text-xs">
                                                    Bed: {{ $admission->bed_number }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($admission->admission_notes)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($admission->admission_notes, 50) }}
                                        </div>
                                        @endif
                                        @if($admission->discharge_date)
                                        <div class="text-xs text-green-600 mt-1 font-semibold">
                                            Discharged: {{ $admission->discharge_date->format('M d, Y') }}
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                            {{ $admission->status === 'Discharged' ? 'bg-green-100 text-green-800' : 
                                               ($admission->status === 'Admitted' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ ucfirst($admission->status ?? 'Pending') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        {{ $admission->admission_date ? $admission->admission_date->format('M d, Y H:i') : 'Not set' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                        <a href="{{ route('admissions.show', $admission) }}" class="text-green-600 hover:text-green-900 font-semibold">
                                            View Details →
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary -->
                    <div class="mt-4 pt-4 border-t border-gray-200">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-semibold text-gray-700">Total Services:</span>
                            <div class="flex gap-4">
                                @if($appointmentPrescriptions->count() > 0)
                                    <span class="text-indigo-600"><i class="fas fa-prescription-bottle mr-1"></i>{{ $appointmentPrescriptions->count() }} Prescription(s)</span>
                                @endif
                                @if($appointmentLabRequests->count() > 0)
                                    <span class="text-yellow-600"><i class="fas fa-flask mr-1"></i>{{ $appointmentLabRequests->count() }} Lab Request(s)</span>
                                @endif
                                @if($appointmentRadiologyRequests->count() > 0)
                                    <span class="text-teal-600"><i class="fas fa-x-ray mr-1"></i>{{ $appointmentRadiologyRequests->count() }} Radiology Request(s)</span>
                                @endif
                                @if($appointmentSurgeries->count() > 0)
                                    <span class="text-red-600"><i class="fas fa-procedures mr-1"></i>{{ $appointmentSurgeries->count() }} Surgery(ies)</span>
                                @endif
                                @if($appointmentAdmissions->count() > 0)
                                    <span class="text-green-600"><i class="fas fa-hospital-user mr-1"></i>{{ $appointmentAdmissions->count() }} Admission(s)</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Doctor Actions -->
                @can('is_doctor')
                    @if(auth()->user()->doctor && auth()->user()->doctor->id === $appointment->doctor_id)
                        <div class="bg-white shadow rounded-lg p-6">
                            <h3 class="text-lg font-semibold mb-4">Consultation Actions</h3>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('prescriptions.create', ['appointment_id' => $appointment->id, 'patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id]) }}" class="px-3 py-2 bg-indigo-600 text-white rounded">Prescribe Medicine</a>
                                <a href="{{ route('lab-requests.create', ['patient_id' => $appointment->patient_id, 'appointment_id' => $appointment->id]) }}" class="px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg font-medium shadow transition">🔬 Request Lab Test</a>
                                <a href="{{ route('radiology.requests.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id]) }}" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg font-medium shadow transition">📷 Request Radiology</a>
                                <a href="{{ route('admissions.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id]) }}" class="px-3 py-2 bg-green-600 text-white rounded">Admit Patient</a>
                                <a href="{{ route('surgeries.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id]) }}" class="px-3 py-2 bg-red-600 text-white rounded">Request Surgery</a>
                            </div>
                        </div>

                        <!-- Follow-Up From Previous Actions (Surgery, Prescription, Lab, Radiology, Admission) -->
                        @php
                            $followUpService = app(\App\Services\FollowUpService::class);
                            $activeFollowUp = $followUpService->getLatestFollowUp($appointment->patient_id);
                        @endphp
                        
                        @if($activeFollowUp)
                        <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 {{ $activeFollowUp->isValid() ? 'border-green-500' : 'border-red-500' }}">
                            <h3 class="text-lg font-semibold mb-4 flex items-center">
                                <i class="fas fa-calendar-check {{ $activeFollowUp->isValid() ? 'text-green-600' : 'text-red-600' }} mr-2"></i>
                                Active Follow-Up from Previous Action
                            </h3>
                            
                            <div class="space-y-3">
                                <!-- Status Badge -->
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-700 font-medium">Status:</span>
                                    @if($activeFollowUp->isValid())
                                        <span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle mr-1"></i>VALID ({{ $activeFollowUp->getDaysRemaining() }} days left)
                                        </span>
                                    @else
                                        <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800">
                                            <i class="fas fa-times-circle mr-1"></i>EXPIRED ({{ abs($activeFollowUp->getDaysRemaining()) }} days ago)
                                        </span>
                                    @endif
                                </div>
                                
                                <!-- Action Type -->
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-700 font-medium">From:</span>
                                    <span class="px-3 py-1 text-xs font-semibold rounded bg-blue-100 text-blue-800">
                                        {{ $activeFollowUp->action_type }}
                                    </span>
                                </div>
                                
                                <!-- Action Date -->
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-700 font-medium">Action Date:</span>
                                    <span class="text-gray-900">{{ $activeFollowUp->action_date->format('M d, Y') }}</span>
                                </div>
                                
                                <!-- Follow-Up Date -->
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-700 font-medium">Follow-Up Due:</span>
                                    <span class="text-gray-900 font-semibold">{{ $activeFollowUp->follow_up_date->format('M d, Y') }}</span>
                                </div>
                                
                                <!-- Doctor -->
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-700 font-medium">Doctor:</span>
                                    <span class="text-gray-900">Dr. {{ $activeFollowUp->doctor->first_name }} {{ $activeFollowUp->doctor->last_name }}</span>
                                </div>
                                
                                <!-- Instructions -->
                                @if($activeFollowUp->follow_up_instructions)
                                    <div class="bg-blue-50 p-3 rounded-md border border-blue-200 mt-3">
                                        <p class="text-sm text-gray-700 font-medium mb-1">Doctor's Instructions:</p>
                                        <p class="text-sm text-blue-800 italic">"{{ $activeFollowUp->follow_up_instructions }}"</p>
                                    </div>
                                @endif
                                
                                <!-- Alert Box -->
                                @if($activeFollowUp->isValid())
                                    <div class="bg-green-50 border border-green-200 rounded-md p-3 mt-3">
                                        <p class="text-sm text-green-800 font-semibold flex items-center">
                                            <i class="fas fa-info-circle mr-2"></i>
                                            This patient can schedule a FREE follow-up appointment!
                                        </p>
                                        <p class="text-xs text-green-700 mt-1">No consultation fee will be charged if appointment is created within {{ $activeFollowUp->getDaysRemaining() }} days.</p>
                                    </div>
                                @else
                                    <div class="bg-red-50 border border-red-200 rounded-md p-3 mt-3">
                                        <p class="text-sm text-red-800 font-semibold flex items-center">
                                            <i class="fas fa-exclamation-triangle mr-2"></i>
                                            Follow-up period has expired
                                        </p>
                                        <p class="text-xs text-red-700 mt-1">Regular consultation fee will apply for new appointments.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Set Follow-Up Section -->
                        @if($appointment->status === 'Completed' && !$appointment->follow_up_date)
                        <div class="bg-white shadow rounded-lg p-6">
                            <h3 class="text-lg font-semibold mb-4 flex items-center">
                                <i class="fas fa-calendar-plus text-blue-600 mr-2"></i>Set Follow-Up
                            </h3>
                            <form action="{{ route('appointments.set-follow-up', $appointment) }}" method="POST" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Follow-Up Period</label>
                                        <select name="follow_up_days" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500" required>
                                            <option value="">Select Period</option>
                                            <option value="3">3 days</option>
                                            <option value="7">7 days (1 week)</option>
                                            <option value="10">10 days</option>
                                            <option value="14">14 days (2 weeks)</option>
                                            <option value="21">21 days (3 weeks)</option>
                                            <option value="30">30 days (1 month)</option>
                                            <option value="60">60 days (2 months)</option>
                                            <option value="90">90 days (3 months)</option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Follow-Up Instructions</label>
                                        <textarea name="follow_up_instructions" 
                                                  rows="3" 
                                                  class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                                                  placeholder="e.g., Come back for wound check, Bring updated lab results, Post-surgery checkup..."></textarea>
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-semibold shadow-lg">
                                        <i class="fas fa-calendar-check mr-2"></i>Set Follow-Up
                                    </button>
                                </div>
                            </form>
                        </div>
                        @endif

                        <!-- Follow-Up Information (if set) -->
                        @if($appointment->follow_up_date)
                        <div class="bg-white shadow rounded-lg p-6">
                            <h3 class="text-lg font-semibold mb-4 flex items-center">
                                <i class="fas fa-calendar-check text-green-600 mr-2"></i>Follow-Up Information
                            </h3>
                            <div class="space-y-3">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        @if($appointment->isFollowUpValid())
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <i class="fas fa-check-circle mr-1"></i> VALID
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                <i class="fas fa-times-circle mr-1"></i> EXPIRED
                                            </span>
                                        @endif
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <p class="text-sm text-gray-600"><strong>Valid Until:</strong> {{ $appointment->follow_up_date->format('M d, Y') }}</p>
                                        @if($appointment->isFollowUpValid())
                                            <p class="text-xs text-green-600 mt-1">{{ $appointment->getFollowUpDaysRemaining() }} days remaining</p>
                                        @else
                                            <p class="text-xs text-red-600 mt-1">Expired {{ abs($appointment->getFollowUpDaysRemaining() ?? 0) }} days ago</p>
                                        @endif
                                    </div>
                                </div>
                                
                                @if($appointment->follow_up_instructions)
                                <div class="bg-blue-50 border-l-4 border-blue-400 p-3 rounded">
                                    <p class="text-sm text-gray-700"><strong>Instructions:</strong></p>
                                    <p class="text-sm text-gray-600 mt-1">{{ $appointment->follow_up_instructions }}</p>
                                </div>
                                @endif

                                <!-- Show follow-up appointments if any -->
                                @if($appointment->followUpAppointments->count() > 0)
                                <div class="mt-4">
                                    <p class="text-sm font-semibold text-gray-700 mb-2">Follow-Up Visits:</p>
                                    <div class="space-y-2">
                                        @foreach($appointment->followUpAppointments as $followUp)
                                        <div class="bg-gray-50 p-3 rounded border border-gray-200">
                                            <a href="{{ route('appointments.show', $followUp) }}" class="text-blue-600 hover:underline">
                                                Appointment #{{ $followUp->id }}
                                            </a>
                                            <span class="text-gray-600 text-sm ml-2">
                                                - {{ $followUp->appointment_date->format('M d, Y') }}
                                                ({{ $followUp->status }})
                                            </span>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif
                    @endif
                @endcan

                <!-- Patient Actions History (Comprehensive) -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="fas fa-clipboard-list text-indigo-600 mr-2"></i>
                        Patient Actions History
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">All medical actions performed for {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</p>

                    @php
                        // Fetch all actions for this patient
                        $prescriptions = \App\Models\Prescription::with(['doctor', 'medicines'])
                            ->where('patient_id', $appointment->patient_id)
                            ->orderByDesc('created_at')
                            ->get();
                        
                        $labRequests = \App\Models\LabRequest::with(['doctor', 'receptionist'])
                            ->where('patient_id', $appointment->patient_id)
                            ->orderByDesc('created_at')
                            ->get();
                        
                        $radiologyRequests = \App\Models\RadiologyRequest::with(['doctor', 'radiologyTest'])
                            ->where('patient_id', $appointment->patient_id)
                            ->orderByDesc('created_at')
                            ->get();
                        
                        $surgeries = \App\Models\Surgery::with(['doctor'])
                            ->where('patient_id', $appointment->patient_id)
                            ->orderByDesc('surgery_date')
                            ->get();
                        
                        $admissions = \App\Models\Admission::with(['doctor', 'ward'])
                            ->where('patient_id', $appointment->patient_id)
                            ->orderByDesc('admission_date')
                            ->get();
                        
                        $hasActions = $prescriptions->count() + $labRequests->count() + $radiologyRequests->count() + $surgeries->count() + $admissions->count() > 0;
                    @endphp

                    @if($hasActions)
                        <div class="space-y-4">
                            <!-- Prescriptions -->
                            @if($prescriptions->count() > 0)
                            <div class="border border-indigo-200 rounded-lg p-4 bg-indigo-50">
                                <h4 class="font-semibold text-indigo-900 mb-3 flex items-center">
                                    <i class="fas fa-prescription-bottle text-indigo-600 mr-2"></i>
                                    Prescriptions ({{ $prescriptions->count() }})
                                </h4>
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    @foreach($prescriptions->take(5) as $prescription)
                                    <div class="bg-white rounded-md p-3 border border-indigo-100">
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $prescription->created_at->format('M d, Y - H:i') }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    Dr. {{ $prescription->doctor->first_name ?? 'Unknown' }} {{ $prescription->doctor->last_name ?? '' }}
                                                </div>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $prescription->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                                {{ ucfirst($prescription->status ?? 'Pending') }}
                                            </span>
                                        </div>
                                        @if($prescription->medicines && $prescription->medicines->count() > 0)
                                        <div class="mt-2 text-xs text-gray-700">
                                            <span class="font-semibold">Medicines:</span>
                                            @foreach($prescription->medicines->take(3) as $medicine)
                                                <span class="inline-block bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded mr-1 mb-1">
                                                    {{ $medicine->medicine_name }}
                                                </span>
                                            @endforeach
                                            @if($prescription->medicines->count() > 3)
                                                <span class="text-gray-500">+{{ $prescription->medicines->count() - 3 }} more</span>
                                            @endif
                                        </div>
                                        @endif
                                        @if($prescription->diagnosis)
                                        <div class="mt-2 text-xs text-gray-600 italic">
                                            <span class="font-semibold">Diagnosis:</span> {{ Str::limit($prescription->diagnosis, 80) }}
                                        </div>
                                        @endif
                                        <a href="{{ route('prescriptions.show', $prescription) }}" class="mt-2 inline-block text-xs text-indigo-600 hover:text-indigo-800 font-semibold">
                                            View Details →
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                                @if($prescriptions->count() > 5)
                                    <p class="text-xs text-indigo-600 mt-2 text-center">Showing 5 of {{ $prescriptions->count() }} prescriptions</p>
                                @endif
                            </div>
                            @endif

                            <!-- Lab Requests -->
                            @if($labRequests->count() > 0)
                            <div class="border border-yellow-200 rounded-lg p-4 bg-yellow-50">
                                <h4 class="font-semibold text-yellow-900 mb-3 flex items-center">
                                    <i class="fas fa-flask text-yellow-600 mr-2"></i>
                                    Lab Requests ({{ $labRequests->count() }})
                                </h4>
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    @foreach($labRequests->take(5) as $labRequest)
                                    <div class="bg-white rounded-md p-3 border border-yellow-100">
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $labRequest->created_at->format('M d, Y - H:i') }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    Requested by: 
                                                    @if($labRequest->doctor_id && $labRequest->doctor)
                                                        Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                                                    @elseif($labRequest->doctor_id && $labRequest->doctor_name)
                                                        Dr. {{ $labRequest->doctor_name }}
                                                    @elseif($labRequest->receptionist_id && $labRequest->receptionist)
                                                        {{ $labRequest->receptionist->name }} <span class="text-gray-500">(Receptionist)</span>
                                                    @elseif($labRequest->receptionist_id && $labRequest->receptionist_name)
                                                        {{ $labRequest->receptionist_name }} <span class="text-gray-500">(Receptionist)</span>
                                                    @else
                                                        <span class="text-gray-500">N/A</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                                {{ $labRequest->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($labRequest->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') }}">
                                                {{ ucfirst($labRequest->status ?? 'Pending') }}
                                            </span>
                                        </div>
                                        @if($labRequest->tests && $labRequest->tests->count() > 0)
                                        <div class="mt-2 text-xs text-gray-700">
                                            <span class="font-semibold">Tests:</span>
                                            @foreach($labRequest->tests->take(3) as $test)
                                                <span class="inline-block bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded mr-1 mb-1">
                                                    {{ $test->test_name }}
                                                </span>
                                            @endforeach
                                            @if($labRequest->tests->count() > 3)
                                                <span class="text-gray-500">+{{ $labRequest->tests->count() - 3 }} more</span>
                                            @endif
                                        </div>
                                        @endif
                                        @if($labRequest->clinical_notes)
                                        <div class="mt-2 text-xs text-gray-600 italic">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($labRequest->clinical_notes, 80) }}
                                        </div>
                                        @endif
                                        <a href="{{ route('lab-requests.show', $labRequest) }}" class="mt-2 inline-block text-xs text-yellow-600 hover:text-yellow-800 font-semibold">
                                            View Details →
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                                @if($labRequests->count() > 5)
                                    <p class="text-xs text-yellow-600 mt-2 text-center">Showing 5 of {{ $labRequests->count() }} lab requests</p>
                                @endif
                            </div>
                            @endif

                            <!-- Radiology Requests -->
                            @if($radiologyRequests->count() > 0)
                            <div class="border border-teal-200 rounded-lg p-4 bg-teal-50">
                                <h4 class="font-semibold text-teal-900 mb-3 flex items-center">
                                    <i class="fas fa-x-ray text-teal-600 mr-2"></i>
                                    Radiology Requests ({{ $radiologyRequests->count() }})
                                </h4>
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    @foreach($radiologyRequests->take(5) as $radiologyRequest)
                                    <div class="bg-white rounded-md p-3 border border-teal-100">
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $radiologyRequest->created_at->format('M d, Y - H:i') }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    Dr. {{ $radiologyRequest->doctor->first_name ?? 'Unknown' }} {{ $radiologyRequest->doctor->last_name ?? '' }}
                                                </div>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                                {{ $radiologyRequest->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($radiologyRequest->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') }}">
                                                {{ ucfirst($radiologyRequest->status ?? 'Pending') }}
                                            </span>
                                        </div>
                                        @if($radiologyRequest->radiologyTest)
                                        <div class="mt-2 text-xs text-gray-700">
                                            <span class="font-semibold">Test:</span>
                                            <span class="inline-block bg-teal-100 text-teal-800 px-2 py-0.5 rounded">
                                                {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->test_name }}
                                            </span>
                                        </div>
                                        @endif
                                        @if($radiologyRequest->indication)
                                        <div class="mt-2 text-xs text-gray-600 italic">
                                            <span class="font-semibold">Indication:</span> {{ Str::limit($radiologyRequest->indication, 80) }}
                                        </div>
                                        @endif
                                        @if($radiologyRequest->priority)
                                        <div class="mt-1 text-xs">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold
                                                {{ $radiologyRequest->priority === 'urgent' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800' }}">
                                                {{ ucfirst($radiologyRequest->priority) }}
                                            </span>
                                        </div>
                                        @endif
                                        <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" class="mt-2 inline-block text-xs text-teal-600 hover:text-teal-800 font-semibold">
                                            View Details →
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                                @if($radiologyRequests->count() > 5)
                                    <p class="text-xs text-teal-600 mt-2 text-center">Showing 5 of {{ $radiologyRequests->count() }} radiology requests</p>
                                @endif
                            </div>
                            @endif

                            <!-- Surgeries -->
                            @if($surgeries->count() > 0)
                            <div class="border border-red-200 rounded-lg p-4 bg-red-50">
                                <h4 class="font-semibold text-red-900 mb-3 flex items-center">
                                    <i class="fas fa-procedures text-red-600 mr-2"></i>
                                    Surgeries ({{ $surgeries->count() }})
                                </h4>
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    @foreach($surgeries->take(5) as $surgery)
                                    <div class="bg-white rounded-md p-3 border border-red-100">
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $surgery->surgery_date ? $surgery->surgery_date->format('M d, Y - H:i') : 'Not scheduled' }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    Surgeon: Dr. {{ $surgery->doctor->first_name ?? 'Unknown' }} {{ $surgery->doctor->last_name ?? '' }}
                                                </div>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                                {{ $surgery->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($surgery->status === 'scheduled' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                {{ ucfirst($surgery->status ?? 'Pending') }}
                                            </span>
                                        </div>
                                        @if($surgery->surgery_type)
                                        <div class="mt-2 text-xs text-gray-700">
                                            <span class="font-semibold">Type:</span>
                                            <span class="inline-block bg-red-100 text-red-800 px-2 py-0.5 rounded">
                                                {{ $surgery->surgery_type }}
                                            </span>
                                        </div>
                                        @endif
                                        @if($surgery->notes)
                                        <div class="mt-2 text-xs text-gray-600 italic">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($surgery->notes, 80) }}
                                        </div>
                                        @endif
                                        @if($surgery->estimated_duration)
                                        <div class="mt-1 text-xs text-gray-600">
                                            <span class="font-semibold">Duration:</span> {{ $surgery->estimated_duration }} minutes
                                        </div>
                                        @endif
                                        <a href="{{ route('surgeries.show', $surgery) }}" class="mt-2 inline-block text-xs text-red-600 hover:text-red-800 font-semibold">
                                            View Details →
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                                @if($surgeries->count() > 5)
                                    <p class="text-xs text-red-600 mt-2 text-center">Showing 5 of {{ $surgeries->count() }} surgeries</p>
                                @endif
                            </div>
                            @endif

                            <!-- Admissions -->
                            @if($admissions->count() > 0)
                            <div class="border border-green-200 rounded-lg p-4 bg-green-50">
                                <h4 class="font-semibold text-green-900 mb-3 flex items-center">
                                    <i class="fas fa-hospital-user text-green-600 mr-2"></i>
                                    Admissions ({{ $admissions->count() }})
                                </h4>
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    @foreach($admissions->take(5) as $admission)
                                    <div class="bg-white rounded-md p-3 border border-green-100">
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    Admitted: {{ $admission->admission_date ? $admission->admission_date->format('M d, Y - H:i') : 'N/A' }}
                                                </div>
                                                @if($admission->discharge_date)
                                                <div class="text-xs text-green-600 font-semibold">
                                                    Discharged: {{ $admission->discharge_date->format('M d, Y - H:i') }}
                                                </div>
                                                @endif
                                                <div class="text-xs text-gray-600">
                                                    Dr. {{ $admission->doctor->first_name ?? 'Unknown' }} {{ $admission->doctor->last_name ?? '' }}
                                                </div>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                                {{ $admission->status === 'discharged' ? 'bg-green-100 text-green-800' : 
                                                   ($admission->status === 'admitted' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                {{ ucfirst($admission->status ?? 'Pending') }}
                                            </span>
                                        </div>
                                        @if($admission->ward || $admission->bed_number)
                                        <div class="mt-2 text-xs text-gray-700">
                                            <span class="font-semibold">Location:</span>
                                            @if($admission->ward)
                                                <span class="inline-block bg-green-100 text-green-800 px-2 py-0.5 rounded mr-1">
                                                    Ward: {{ $admission->ward->name ?? 'Ward #' . $admission->ward_id }}
                                                </span>
                                            @endif
                                            @if($admission->bed_number)
                                                <span class="inline-block bg-green-100 text-green-800 px-2 py-0.5 rounded">
                                                    Bed: {{ $admission->bed_number }}
                                                </span>
                                            @endif
                                        </div>
                                        @endif
                                        @if($admission->admission_notes)
                                        <div class="mt-2 text-xs text-gray-600 italic">
                                            <span class="font-semibold">Notes:</span> {{ Str::limit($admission->admission_notes, 80) }}
                                        </div>
                                        @endif
                                        @if($admission->admission_date && ($admission->discharge_date || $admission->status !== 'Discharged'))
                                        <div class="mt-1 text-xs text-gray-600">
                                            <span class="font-semibold">Nights:</span> {{ $admission->calculateNights() }} nights
                                        </div>
                                        @endif
                                        <a href="{{ route('admissions.show', $admission) }}" class="mt-2 inline-block text-xs text-green-600 hover:text-green-800 font-semibold">
                                            View Details →
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                                @if($admissions->count() > 5)
                                    <p class="text-xs text-green-600 mt-2 text-center">Showing 5 of {{ $admissions->count() }} admissions</p>
                                @endif
                            </div>
                            @endif
                        </div>
                    @else
                        <div class="text-center py-8">
                            <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
                            <p class="text-gray-500 text-sm">No actions have been performed for this patient yet.</p>
                        </div>
                    @endif
                </div>

        @can('appointment.update_status')
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Update Appointment Status</h3>
                <form action="{{ route('appointments.status', $appointment) }}" method="POST" class="space-y-4 md:space-y-0 md:flex md:items-center md:gap-4">
                    @csrf
                    <div class="flex-1">
                        <label for="appointment-status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" id="appointment-status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" {{ $appointment->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded shadow hover:bg-blue-700 font-semibold">Save Status</button>
                    </div>
                </form>
            </div>
        @endcan

        <!-- Payment Processing (Receptionist/Admin only) -->
        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && !($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up))
        <div class="bg-white shadow rounded-lg p-6">
            @php
                // For unpaid appointments, consultation_fee is 0, so use doctor's fee instead
                $storedFee = (float) ($appointment->consultation_fee ?? 0);
                $paymentStatus = strtolower($appointment->payment_status ?? 'unpaid');
                
                // If unpaid/partial and fee is 0, use doctor's consultation fee
                if (($paymentStatus === 'unpaid' || $paymentStatus === 'partial') && $storedFee == 0) {
                    // Ensure doctor relationship is loaded
                    if (!$appointment->relationLoaded('doctor')) {
                        $appointment->load('doctor');
                    }
                    $doctorFee = (float) ($appointment->doctor->consultation_fee ?? 0);
                } else {
                    // Use stored fee if it exists and > 0, or doctor's fee as fallback
                    $doctorFee = $storedFee > 0 ? $storedFee : ((float) ($appointment->doctor->consultation_fee ?? 0));
                }
                
                $amountPaid = (float) ($appointment->amount_paid ?? 0);
                $discount = (float) ($appointment->discount ?? 0);
                $balanceDue = max(0, $doctorFee - $discount - $amountPaid);
                $accounts = \App\Models\FinancialAccount::where('status', 'active')->orderBy('account_name')->get();
                $isUnpaidOrPartial = in_array($appointment->payment_status, ['Unpaid', 'Partial']);
                $paymentMethods = \App\Models\Payment::getPaymentMethods();
            @endphp

            @if($appointment->payment_status === 'Paid')
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-800 font-semibold">
                                <i class="fas fa-check-circle mr-2"></i>This appointment is fully paid.
                            </p>
                            <p class="text-sm text-green-700 mt-2">
                                Total Paid: ${{ number_format($amountPaid, 2) }}
                            </p>
                            @if($appointment->paymentReceiver)
                            <p class="text-xs text-green-600 mt-1">
                                <i class="fas fa-user mr-1"></i>Collected by: {{ $appointment->paymentReceiver->name }} on {{ $appointment->payment_date ? $appointment->payment_date->format('M d, Y h:i A') : 'N/A' }}
                            </p>
                            @endif
                        </div>
                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                        <a href="{{ route('payments.edit-appointment', $appointment) }}" 
                           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">
                            <i class="fas fa-edit mr-1"></i>Edit Payment
                        </a>
                        @endif
                    </div>
                </div>
            @elseif($isUnpaidOrPartial)
                <!-- Collect Payment Button (Show by default) -->
                <div id="collect-payment-button-section">
                    <h3 class="text-lg font-semibold mb-4 text-green-600">
                        <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
                    </h3>
                    <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded mb-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-yellow-800 font-semibold">Payment Required</p>
                                <p class="text-sm text-yellow-700 mt-1">
                                    Balance Due: <span class="font-bold text-lg">${{ number_format($balanceDue, 2) }}</span>
                                </p>
                            </div>
                            <button type="button" 
                                    onclick="showPaymentForm()" 
                                    class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold shadow-lg transition">
                                <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Payment Form (Hidden by default, shown when button is clicked) -->
                <div id="collect-payment-form-section" style="display: none;">
                    <h3 class="text-lg font-semibold mb-4 text-green-600">
                        <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
                    </h3>
                    <form action="{{ route('appointments.process-payment', $appointment) }}" method="POST" class="space-y-4">
                        @csrf
                        
                        <div class="bg-gray-50 p-4 rounded-lg border-2 border-green-200">
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="text-gray-600">Doctor Fee:</p>
                                    <p class="font-bold text-lg">$<span id="doctor-fee-display">{{ number_format($doctorFee, 2) }}</span></p>
                                    @if($doctorFee == 0 && $appointment->doctor)
                                        <p class="text-xs text-red-600 mt-1">
                                            <i class="fas fa-exclamation-triangle"></i> Doctor's consultation fee is not set. Please set it in doctor settings.
                                        </p>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-gray-600">Already Paid:</p>
                                    <p class="font-bold text-lg text-green-600">${{ number_format($amountPaid, 2) }}</p>
                                </div>
                                <div class="col-span-2">
                                    <p class="text-gray-600">Discount:</p>
                                    <p class="font-bold text-lg text-blue-600">$<span id="discount-display">{{ number_format($discount, 2) }}</span></p>
                                </div>
                                <div class="col-span-2 border-t pt-2">
                                    <p class="text-gray-600">Balance Due:</p>
                                    <p class="font-bold text-xl text-red-600">$<span id="balance-due-display">{{ number_format($balanceDue, 2) }}</span></p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="discount" class="block text-sm font-medium text-gray-700 mb-2">
                                Discount ($)
                            </label>
                            <input type="number" 
                                   name="discount" 
                                   id="discount"
                                   step="0.01" 
                                   min="0" 
                                   max="{{ $doctorFee }}"
                                   value="{{ $discount }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   oninput="calculatePaymentBalance(event)">
                            <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($doctorFee, 2) }}</p>
                            @error('discount')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-2">
                                Amount to Pay <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   name="amount_paid" 
                                   id="amount_paid"
                                   step="0.01" 
                                   min="0.01" 
                                   max="{{ $balanceDue }}"
                                   value="{{ $balanceDue }}"
                                   required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   oninput="calculatePaymentBalance(event)">
                            <p class="text-xs text-gray-500 mt-1">Maximum: $<span id="max-amount-text">{{ number_format($balanceDue, 2) }}</span></p>
                            @error('amount_paid')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                                Select Financial Account <span class="text-red-500">*</span>
                            </label>
                            <select name="financial_account_id" 
                                    id="financial_account_id"
                                    required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('financial_account_id') border-red-500 @enderror">
                                <option value="">-- Select Account --</option>
                                @foreach($accounts as $account)
                                <option value="{{ $account->id }}" 
                                        data-balance="{{ $account->current_balance }}"
                                        @selected(old('financial_account_id') == $account->id)>
                                    {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }}) - Balance: ${{ number_format($account->current_balance, 2) }}
                                </option>
                                @endforeach
                            </select>
                            @error('financial_account_id')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited</p>
                        </div>

                        <div>
                            <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                                Payment Method <span class="text-red-500">*</span>
                            </label>
                            <select name="payment_method" 
                                    id="payment_method"
                                    required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('payment_method') border-red-500 @enderror">
                                <option value="">-- Select Payment Method --</option>
                                @foreach($paymentMethods as $value => $label)
                                <option value="{{ $value }}" 
                                        @selected(old('payment_method', $appointment->payment_method ?? '') == $value)>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                            @error('payment_method')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-gray-500 mt-1">Select how the patient is paying</p>
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button type="button" 
                                    onclick="hidePaymentForm()" 
                                    class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 font-semibold">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button type="submit" class="flex-1 px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold shadow-lg">
                                <i class="fas fa-check-circle mr-2"></i>Process Payment
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
        @endif
            </div>

            <!-- Sidebar: Patient quick info -->
            <div class="space-y-6">
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">Patient Info</h3>
                    <div class="text-sm space-y-2">
                        <div class="flex justify-between"><span class="text-gray-500">Name</span><span class="font-medium">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</span></div>
                        <div class="flex justify-between"><span class="text-gray-500">Gender</span><span class="font-medium">{{ $appointment->patient->gender ?? '-' }}</span></div>
                        <div class="flex justify-between"><span class="text-gray-500">DOB</span><span class="font-medium">{{ optional($appointment->patient->date_of_birth)->format('M d, Y') ?? '-' }}</span></div>
                        <div class="flex justify-between"><span class="text-gray-500">Phone</span><span class="font-medium">{{ $appointment->patient->phone }}</span></div>
                    </div>
                </div>
                
                <!-- Follow-Up History -->
                @if($patientFollowUps && $patientFollowUps->count() > 0)
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="fas fa-history text-purple-600 mr-2"></i>
                        Follow-Up History
                    </h3>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        @foreach($patientFollowUps->take(5) as $followUp)
                        <div class="border border-gray-200 rounded-lg p-3 {{ $followUp->id === ($activeFollowUp->id ?? null) ? 'bg-blue-50 border-blue-300' : 'bg-gray-50' }}">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold text-blue-600">{{ $followUp->action_type }}</span>
                                @if($followUp->status === 'valid' && $followUp->isValid())
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle"></i> Valid
                                    </span>
                                @elseif($followUp->status === 'expired' || $followUp->isExpired())
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                        <i class="fas fa-times-circle"></i> Expired
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                        <i class="fas fa-check"></i> Used
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-600 space-y-1">
                                <div>Action: {{ $followUp->action_date->format('M d, Y') }}</div>
                                <div>Due: {{ $followUp->follow_up_date->format('M d, Y') }}</div>
                                <div>Days: <span class="font-semibold">{{ $followUp->follow_up_days }}</span></div>
                                @if($followUp->used_at)
                                    <div class="text-green-600 font-semibold">Used: {{ $followUp->used_at->format('M d, Y') }}</div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @if($patientFollowUps->count() > 5)
                        <p class="text-xs text-gray-500 mt-3 text-center">Showing 5 of {{ $patientFollowUps->count() }} follow-ups</p>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function showPaymentForm() {
    document.getElementById('collect-payment-button-section').style.display = 'none';
    document.getElementById('collect-payment-form-section').style.display = 'block';
    // Scroll to form
    document.getElementById('collect-payment-form-section').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function hidePaymentForm() {
    document.getElementById('collect-payment-form-section').style.display = 'none';
    document.getElementById('collect-payment-button-section').style.display = 'block';
}

function calculatePaymentBalance(event) {
    const doctorFee = {{ $doctorFee ?? 0 }};
    const amountPaidInput = document.getElementById('amount_paid');
    const currentAmountPaid = parseFloat(amountPaidInput?.value || 0);
    const discountInput = document.getElementById('discount');
    const discount = parseFloat(discountInput?.value || 0);
    const alreadyPaid = {{ $amountPaid ?? 0 }};
    
    // Check if discount input triggered this calculation
    const isDiscountChange = event && event.target && event.target.id === 'discount';
    
    // Calculate new balance due
    const maxDiscount = doctorFee;
    const actualDiscount = Math.min(Math.max(0, discount), maxDiscount);
    const balanceDue = Math.max(0, doctorFee - actualDiscount - alreadyPaid);
    const maxAmount = balanceDue;
    
    // Update display values
    if (document.getElementById('discount-display')) {
        document.getElementById('discount-display').textContent = actualDiscount.toFixed(2);
    }
    if (document.getElementById('balance-due-display')) {
        document.getElementById('balance-due-display').textContent = balanceDue.toFixed(2);
    }
    if (document.getElementById('max-amount-text')) {
        document.getElementById('max-amount-text').textContent = maxAmount.toFixed(2);
    }
    
    // Update amount_paid max attribute and value
    if (amountPaidInput) {
        amountPaidInput.setAttribute('max', maxAmount);
        
        // If discount changed, automatically update amount to pay to new balance
        if (isDiscountChange && balanceDue > 0) {
            amountPaidInput.value = balanceDue.toFixed(2);
        }
        
        const amountPaid = parseFloat(amountPaidInput.value || 0);
        
        // Validate amount paid
        if (amountPaid > maxAmount) {
            amountPaidInput.setCustomValidity('Amount cannot exceed balance due of $' + maxAmount.toFixed(2));
            amountPaidInput.classList.add('border-red-500');
        } else {
            amountPaidInput.setCustomValidity('');
            amountPaidInput.classList.remove('border-red-500');
        }
    }
    
    // Update discount input max
    if (discountInput) {
        discountInput.setAttribute('max', doctorFee);
        if (discount > maxDiscount) {
            discountInput.setCustomValidity('Discount cannot exceed doctor fee of $' + maxDiscount.toFixed(2));
            discountInput.classList.add('border-red-500');
        } else {
            discountInput.setCustomValidity('');
            discountInput.classList.remove('border-red-500');
        }
    }
}
</script>
@endsection
