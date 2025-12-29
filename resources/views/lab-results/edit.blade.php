@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">✏️ Edit Lab Result</h1>
            <p class="text-gray-600 mt-2">Lab Request #{{ $labResult->labRequest->id }} - Update test result</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Patient Info -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="font-bold text-xl mb-4 text-blue-600">Request Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Patient Name</p>
                    <p class="font-bold text-lg">
                        @if($labResult->labRequest->patient)
                            {{ $labResult->labRequest->patient->first_name }} {{ $labResult->labRequest->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Requested By</p>
                    <p class="font-bold text-lg">
                        @if($labResult->labRequest->doctor)
                            Dr. {{ $labResult->labRequest->doctor->first_name }} {{ $labResult->labRequest->doctor->last_name }}
                        @elseif($labResult->labRequest->receptionist)
                            {{ $labResult->labRequest->receptionist->name ?? 'Receptionist' }}
                        @elseif($labResult->labRequest->doctor_name)
                            {{ $labResult->labRequest->doctor_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Request Date</p>
                    <p class="font-bold text-lg">{{ $labResult->labRequest->requested_at->format('M d, Y') }}</p>
                </div>
            </div>
        </div>

        <!-- Test Information -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-green-500">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="font-bold text-xl text-gray-900">{{ $labResult->labTest->test_name ?? 'Custom Test' }}</h3>
                    <p class="text-sm text-gray-500">{{ $labResult->labTest->category ?? 'N/A' }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('lab-results.update', $labResult) }}">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Result Value -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            Result Value <span class="text-red-500">*</span>
                        </label>
                        <textarea name="result_value" required rows="4" 
                                  class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                  placeholder="Enter the test result value...">{{ old('result_value', $labResult->result_value) }}</textarea>
                        <p class="text-xs text-gray-500 mt-1">Enter the measured values, observations, or findings</p>
                        @error('result_value')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Normal Range -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Normal Range</label>
                        <input type="text" name="normal_range" 
                               value="{{ old('normal_range', $labResult->normal_range) }}"
                               class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" 
                               placeholder="e.g., 70-100 mg/dL">
                        <p class="text-xs text-gray-500 mt-1">Reference range for this test</p>
                        @error('normal_range')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Result Status</label>
                        <select name="status" 
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            <option value="">-- Select Status --</option>
                            <option value="Normal" @selected(old('status', $labResult->status) === 'Normal')>✓ Normal</option>
                            <option value="Abnormal" @selected(old('status', $labResult->status) === 'Abnormal')>⚠ Abnormal</option>
                            <option value="Critical" @selected(old('status', $labResult->status) === 'Critical')>🚨 Critical</option>
                        </select>
                        @error('status')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Technician Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Technician Notes</label>
                        <textarea name="notes" rows="3" 
                                  class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                  placeholder="Any additional observations or comments...">{{ old('notes', $labResult->notes) }}</textarea>
                        @error('notes')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Current Result Info -->
                @if($labResult->completed_at)
                    <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle"></i> 
                            This result was last updated by {{ $labResult->technician->name ?? 'Lab Technician' }} 
                            on {{ $labResult->completed_at->format('M d, Y h:i A') }}
                        </p>
                    </div>
                @endif

                <!-- Action Buttons -->
                <div class="flex gap-4 justify-end mt-6">
                    <a href="{{ route('lab-results.history') }}" 
                       class="px-8 py-4 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-bold shadow-lg">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" 
                            class="px-8 py-4 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold shadow-lg">
                        <i class="fas fa-save mr-2"></i>Update Result
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection





















