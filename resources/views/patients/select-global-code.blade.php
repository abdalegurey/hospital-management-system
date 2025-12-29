@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Select Global Appointment Code</h1>
            <p class="text-gray-600 mt-2">Choose a Global Appointment Code to generate the services summary</p>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">Patient Name</p>
                        <p class="text-lg font-bold text-gray-900">{{ $patient->first_name }} {{ $patient->last_name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Patient ID / File No</p>
                        <p class="text-lg font-bold text-gray-900">{{ $patient->patient_id ?? $patient->id }}</p>
                    </div>
                </div>
            </div>

            <div class="mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Available Global Appointment Codes</h2>
                <div class="space-y-3">
                    @foreach($allCodes as $code)
                        <a href="{{ route('patients.services-summary', ['patient' => $patient->id, 'global_appointment_code' => $code]) }}" 
                           class="block p-4 border border-gray-200 rounded-lg hover:bg-blue-50 hover:border-blue-300 transition">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-lg font-bold text-red-600">{{ $code }}</p>
                                    <p class="text-sm text-gray-500 mt-1">Click to view services for this code</p>
                                </div>
                                <i class="fas fa-chevron-right text-gray-400"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <a href="{{ route('patients.show', $patient) }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition">
                    Back to Patient
                </a>
            </div>
        </div>
    </div>
</div>
@endsection


