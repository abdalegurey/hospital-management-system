@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Patient Details</h1>
            <div class="flex gap-2">
                @can('patient.pdf')
                <a href="{{ route('patients.pdf', $patient) }}" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Download PDF
                </a>
                @endcan
                @can('patient.edit')
                <a href="{{ route('patients.edit', $patient) }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                @endcan
                <a href="{{ route('patients.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4 text-blue-600 border-b pb-2">Personal Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm font-medium text-gray-500">Patient ID</p>
                    <p class="text-base">#{{ $patient->id }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Full Name</p>
                    <p class="text-base">{{ $patient->first_name }} {{ $patient->last_name }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Date of Birth</p>
                    <p class="text-base">{{ $patient->date_of_birth ? $patient->date_of_birth->format('F d, Y') : 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Gender</p>
                    <p class="text-base">{{ $patient->gender }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Blood Group</p>
                    <p class="text-base">{{ $patient->blood_group ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Phone</p>
                    <p class="text-base">{{ $patient->phone }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Email</p>
                    <p class="text-base">{{ $patient->email ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Address</p>
                    <p class="text-base">{{ $patient->address ?? 'N/A' }}</p>
                </div>
            </div>

            @if($patient->emergency_contact_name || $patient->emergency_contact_phone)
            <h3 class="text-lg font-semibold mt-6 mb-3 text-blue-600">Emergency Contact</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm font-medium text-gray-500">Contact Name</p>
                    <p class="text-base">{{ $patient->emergency_contact_name ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Contact Phone</p>
                    <p class="text-base">{{ $patient->emergency_contact_phone ?? 'N/A' }}</p>
                </div>
            </div>
            @endif

            @if($patient->medical_history)
            <h3 class="text-lg font-semibold mt-6 mb-3 text-blue-600">Medical History</h3>
            <div class="bg-gray-50 p-4 rounded border">
                <p class="text-base">{{ $patient->medical_history }}</p>
            </div>
            @endif

            @if($patient->price)
            <h3 class="text-lg font-semibold mt-6 mb-3 text-blue-600">Registration Fee</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm font-medium text-gray-500">Price</p>
                    <p class="text-base font-semibold text-green-600">${{ number_format($patient->price, 2) }}</p>
                </div>
            </div>
            @endif
        </div>

        @if($patient->appointments && $patient->appointments->count() > 0)
        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4 text-blue-600 border-b pb-2">Appointment History ({{ $patient->appointments->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($patient->appointments as $appointment)
                        <tr>
                            <td class="px-4 py-3 text-sm">{{ $appointment->appointment_date->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-sm">Dr. {{ $appointment->doctor->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    @if($appointment->status === 'Completed') bg-green-100 text-green-800
                                    @elseif($appointment->status === 'Scheduled') bg-blue-100 text-blue-800
                                    @elseif($appointment->status === 'Cancelled') bg-red-100 text-red-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ $appointment->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm">{{ \Illuminate\Support\Str::limit($appointment->reason, 50) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
