@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Lab Test Results</h1>
                <p class="text-sm text-gray-600 mt-1">Request #{{ $labRequest->id }} - {{ $labRequest->requested_at->format('M d, Y') }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('lab-requests.results-pdf', $labRequest) }}" 
                   class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                    <i class="fas fa-file-pdf mr-1"></i>Export PDF
                </a>
                <a href="{{ route('lab-requests.my-requests') }}" 
                   class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-1"></i>Back
                </a>
            </div>
        </div>

        <!-- Patient Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600 flex items-center">
                <i class="fas fa-user-injured mr-2"></i>Patient Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Patient Name</p>
                    <p class="text-lg font-bold">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Patient ID</p>
                    <p class="text-lg font-bold">{{ $labRequest->patient->id }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Contact</p>
                    <p class="text-lg font-bold">{{ $labRequest->patient->phone }}</p>
                </div>
            </div>
        </div>

        <!-- Request Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600 flex items-center">
                <i class="fas fa-clipboard-list mr-2"></i>Request Details
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Requested By</p>
                    @if($labRequest->doctor)
                        <p class="text-lg font-bold">Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}</p>
                    @elseif($labRequest->receptionist)
                        <p class="text-lg font-bold">{{ $labRequest->receptionist->name }} <span class="text-sm text-gray-500">(Receptionist)</span></p>
                    @else
                        <p class="text-lg font-bold text-gray-500">—</p>
                    @endif
                </div>
                <div>
                    <p class="text-sm text-gray-600">Requested Date</p>
                    <p class="text-lg font-bold">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Completed Date</p>
                    <p class="text-lg font-bold">{{ $labRequest->completed_at ? $labRequest->completed_at->format('M d, Y h:i A') : 'N/A' }}</p>
                </div>
            </div>

            @if($labRequest->doctor_notes)
                <div class="mt-4 p-4 bg-blue-50 rounded border-l-4 border-blue-500">
                    <p class="text-sm text-gray-600 font-medium mb-1">Clinical Notes:</p>
                    <p class="text-gray-800">{{ $labRequest->doctor_notes }}</p>
                </div>
            @endif
        </div>

        <!-- Lab Test Results -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600 flex items-center">
                <i class="fas fa-flask mr-2"></i>Test Results
            </h2>

            @forelse($labRequest->labResults as $result)
                <div class="mb-6 border-2 border-gray-200 rounded-lg p-6 hover:shadow-md transition">
                    <!-- Test Header -->
                    <div class="flex justify-between items-start mb-4 pb-4 border-b-2 border-gray-100">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">{{ $result->labTest->test_name }}</h3>
                            <p class="text-sm text-gray-600">Category: {{ $result->labTest->category }}</p>
                        </div>
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                            <i class="fas fa-check-circle mr-1"></i>Completed
                        </span>
                    </div>

                    <!-- Test Result -->
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <p class="text-sm text-gray-600 font-medium mb-2">Result Value:</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $result->result_value }} {{ $result->labTest->unit }}</p>
                    </div>

                    <!-- Reference Range -->
                    @if($result->labTest->reference_range)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="bg-blue-50 rounded-lg p-3">
                                <p class="text-sm text-gray-600">Reference Range</p>
                                <p class="text-lg font-bold text-blue-900">{{ $result->labTest->reference_range }}</p>
                            </div>
                    <div class="rounded-lg p-3 {{ $result->is_abnormal ? 'bg-red-50' : 'bg-green-50' }}">
                        <p class="text-sm text-gray-600">Status</p>
                        <p class="text-lg font-bold {{ $result->is_abnormal ? 'text-red-900' : 'text-green-900' }}">
                            @if($result->is_abnormal)
                                <i class="fas fa-exclamation-triangle mr-1"></i>Abnormal
                            @else
                                <i class="fas fa-check-circle mr-1"></i>Normal
                            @endif
                        </p>
                    </div>
                        </div>
                    @endif

                    <!-- Technician Notes -->
                    @if($result->technician_notes)
                        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                            <p class="text-sm text-gray-600 font-medium mb-1">Technician Notes:</p>
                            <p class="text-gray-800">{{ $result->technician_notes }}</p>
                        </div>
                    @endif

                    <!-- Test Metadata -->
                    <div class="mt-4 pt-4 border-t border-gray-200 text-sm text-gray-600">
                        <div class="flex justify-between">
                            <span>Processed by: <strong>{{ $result->technician->first_name ?? 'N/A' }}</strong></span>
                            <span>Date: <strong>{{ $result->created_at->format('M d, Y h:i A') }}</strong></span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 bg-gray-50 rounded-lg">
                    <i class="fas fa-flask text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg font-medium">No results available yet</p>
                    <p class="text-gray-400 text-sm mt-2">Results will appear here once the lab technician processes them</p>
                </div>
            @endforelse
        </div>

        <!-- Recheck Section -->
        @if($labRequest->labResults->isNotEmpty() && auth()->user()->role === 'Doctor')
            <div class="bg-yellow-50 border-2 border-yellow-300 rounded-lg shadow p-6 mt-6">
                <h3 class="text-lg font-bold text-yellow-900 mb-4 flex items-center">
                    <i class="fas fa-redo mr-2"></i>Request Recheck
                </h3>
                <p class="text-gray-700 mb-4">If you need to verify or redo any test results, you can request a recheck from the lab technician.</p>
                <form action="{{ route('lab-requests.request-recheck', $labRequest) }}" method="POST" 
                      onsubmit="return confirm('Are you sure you want to request a recheck of these lab results?');">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Recheck <span class="text-red-500">*</span></label>
                        <textarea name="recheck_notes" required rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-yellow-500"
                                  placeholder="Please provide a reason for requesting a recheck..."></textarea>
                    </div>
                    <button type="submit" class="bg-yellow-600 text-white px-6 py-2 rounded hover:bg-yellow-700 transition">
                        <i class="fas fa-redo mr-2"></i>Request Recheck
                    </button>
                </form>
            </div>
        @endif

        <!-- Next Actions -->
        @if($labRequest->labResults->isNotEmpty())
            <div class="bg-gradient-to-r from-blue-50 to-purple-50 border-2 border-blue-300 rounded-lg shadow p-6 mt-6">
                <h3 class="text-lg font-bold text-blue-900 mb-4 flex items-center">
                    <i class="fas fa-tasks mr-2"></i>Next Actions
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    <a href="{{ route('prescriptions.create', ['patient_id' => $labRequest->patient_id]) }}" 
                       class="bg-white border-2 border-blue-300 rounded-lg p-4 hover:bg-blue-50 hover:shadow-md transition text-center">
                        <i class="fas fa-prescription text-3xl text-blue-600 mb-2"></i>
                        <p class="font-bold text-gray-900">Prescribe Medicine</p>
                    </a>

                    <a href="{{ route('lab-requests.create', ['patient_id' => $labRequest->patient_id]) }}" 
                       class="bg-white border-2 border-purple-300 rounded-lg p-4 hover:bg-purple-50 hover:shadow-md transition text-center">
                        <i class="fas fa-flask text-3xl text-purple-600 mb-2"></i>
                        <p class="font-bold text-gray-900">Request More Tests</p>
                    </a>

                    <a href="{{ route('surgeries.create', ['patient_id' => $labRequest->patient_id]) }}" 
                       class="bg-white border-2 border-red-300 rounded-lg p-4 hover:bg-red-50 hover:shadow-md transition text-center">
                        <i class="fas fa-procedures text-3xl text-red-600 mb-2"></i>
                        <p class="font-bold text-gray-900">Schedule Surgery</p>
                    </a>

                    <a href="{{ route('patients.show', $labRequest->patient_id) }}" 
                       class="bg-white border-2 border-green-300 rounded-lg p-4 hover:bg-green-50 hover:shadow-md transition text-center">
                        <i class="fas fa-user-injured text-3xl text-green-600 mb-2"></i>
                        <p class="font-bold text-gray-900">View Patient</p>
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection


