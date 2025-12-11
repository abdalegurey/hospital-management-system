@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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
                        <div>
                            <p class="text-gray-500">Consultation Fee</p>
                            <p class="font-medium text-blue-600">${{ number_format($appointment->consultation_fee ?? 0, 2) }}</p>
                        </div>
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

                <!-- Doctor Actions -->
                @can('is_doctor')
                    @if(auth()->user()->doctor && auth()->user()->doctor->id === $appointment->doctor_id)
                        <div class="bg-white shadow rounded-lg p-6">
                            <h3 class="text-lg font-semibold mb-4">Consultation Actions</h3>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('prescriptions.create', ['appointment_id' => $appointment->id, 'patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id]) }}" class="px-3 py-2 bg-indigo-600 text-white rounded">Prescribe Medicine</a>
                                <a href="{{ route('lab-requests.create', ['patient_id' => $appointment->patient_id]) }}" class="px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg font-medium shadow transition">🔬 Request Lab Test</a>
                                <a href="{{ route('radiology.requests.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id]) }}" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg font-medium shadow transition">📷 Request Radiology</a>
                                <a href="{{ route('admissions.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id]) }}" class="px-3 py-2 bg-green-600 text-white rounded">Admit Patient</a>
                                <a href="{{ route('surgeries.create', ['patient_id' => $appointment->patient_id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id]) }}" class="px-3 py-2 bg-red-600 text-white rounded">Request Surgery</a>
                            </div>
                        </div>
                    @endif
                @endcan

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
            </div>
        </div>
    </div>
</div>
@endsection
