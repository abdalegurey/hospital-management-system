@extends('layouts.app')

@section('content')
@php
    $hasExistingResults = $labRequest->labResults && $labRequest->labResults->isNotEmpty();
@endphp
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">{{ $hasExistingResults ? '✏️ Edit Lab Results' : '📝 Enter Lab Results' }}</h1>
            <p class="text-gray-600 mt-2">
                Lab Request #{{ $labRequest->id }} -
                {{ $hasExistingResults ? 'Update existing test results' : 'Enter test results' }}
            </p>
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
            <h2 class="font-bold text-xl mb-4 text-blue-600">Patient Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Patient Name</p>
                    <p class="font-bold text-lg">
                        @if($labRequest->patient)
                            {{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Requested By</p>
                    <p class="font-bold text-lg">
                        @if($labRequest->doctor)
                            Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                        @elseif($labRequest->receptionist)
                            {{ $labRequest->receptionist->name ?? 'Receptionist' }}
                        @elseif($labRequest->doctor_name)
                            {{ $labRequest->doctor_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Request Date</p>
                    <p class="font-bold text-lg">{{ $labRequest->requested_at->format('M d, Y') }}</p>
                </div>
            </div>
            @if($labRequest->doctor_notes)
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm font-medium text-blue-900">Clinical Notes:</p>
                    <p class="text-gray-700 mt-1">{{ $labRequest->doctor_notes }}</p>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('lab-results.store', $labRequest) }}" enctype="multipart/form-data">
            @csrf
            
            @foreach($labRequest->tests as $index => $test)
                @php
                    $existingResult = $labRequest->labResults->where('lab_test_id', $test->id)->first();
                @endphp
                
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-purple-500">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-xl text-gray-900">{{ $test->test_name }}</h3>
                            <p class="text-sm text-gray-500">{{ $test->category }}</p>
                        </div>
                        <!-- <span class="px-4 py-2 bg-purple-100 text-purple-800 rounded-full font-bold">
                            <!-- ₹{{ number_format($test->price ?? 0, 2) }} -->
                        <!-- </span> --> -->
                    </div>
                    
                    <input type="hidden" name="results[{{ $index }}][lab_test_id]" value="{{ $test->id }}">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Result Value -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                Result Value <span class="text-red-500">*</span>
                            </label>
                            <textarea name="results[{{ $index }}][result_value]" required rows="4" 
                                      class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                      placeholder="Enter the test result value...">{{ old("results.$index.result_value", $existingResult->result_value ?? '') }}</textarea>
                            <p class="text-xs text-gray-500 mt-1">Enter the measured values, observations, or findings</p>
                        </div>
                        
                        <!-- Normal Range -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Normal Range</label>
                            <input type="text" name="results[{{ $index }}][normal_range]" 
                                   value="{{ old("results.$index.normal_range", $existingResult->normal_range ?? '') }}"
                                   class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500" 
                                   placeholder="e.g., 70-100 mg/dL">
                            <p class="text-xs text-gray-500 mt-1">Reference range for this test</p>
                        </div>
                        
                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Result Status</label>
                            <select name="results[{{ $index }}][status]" 
                                    class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Select Status --</option>
                                <option value="Normal" @selected(old("results.$index.status", $existingResult->status ?? '') === 'Normal')>✓ Normal</option>
                                <option value="Abnormal" @selected(old("results.$index.status", $existingResult->status ?? '') === 'Abnormal')>⚠ Abnormal</option>
                                <option value="Critical" @selected(old("results.$index.status", $existingResult->status ?? '') === 'Critical')>🚨 Critical</option>
                            </select>
                        </div>
                        
                        <!-- Technician Notes -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Technician Notes</label>
                            <textarea name="results[{{ $index }}][notes]" rows="3" 
                                      class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                      placeholder="Any additional observations or comments...">{{ old("results.$index.notes", $existingResult->notes ?? '') }}</textarea>
                        </div>
                    </div>

                    @if($existingResult)
                        <div class="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                            <p class="text-sm text-green-800">
                                <i class="fas fa-info-circle"></i> 
                                This test already has results. Submitting will update the existing results.
                            </p>
                        </div>
                    @endif
                </div>
            @endforeach

            <!-- Summary -->
            <div class="bg-gradient-to-r from-purple-50 to-blue-50 border-2 border-purple-300 rounded-lg p-6 mb-6">
                <h3 class="font-bold text-lg text-purple-900 mb-2">Summary</h3>
                <p class="text-gray-700">
                    @if($hasExistingResults)
                        You are updating results for <strong>{{ $labRequest->tests->count() }}</strong> test(s).
                        Saving will update existing records and keep this request synchronized.
                    @else
                        You are entering results for <strong>{{ $labRequest->tests->count() }}</strong> test(s).
                        Once all results are submitted, this request will be marked as <strong class="text-green-600">Completed</strong>
                        and the doctor will be able to view the results.
                    @endif
                </p>
            </div>

            <!-- Overall Result Summary -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-blue-500">
                <h3 class="text-lg font-semibold text-blue-800 mb-4 flex items-center">
                    <i class="fas fa-file-medical mr-2"></i>Overall Result Summary
                </h3>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">
                        Summary / Remarks
                    </label>
                    <textarea name="result_summary" rows="4"
                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Provide a consolidated summary or important remarks for the doctor...">{{ old('result_summary', $labRequest->result_summary) }}</textarea>
                    @error('result_summary')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-4 justify-end">
                <a href="{{ route('lab-requests.show', $labRequest) }}" 
                   class="px-8 py-4 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-bold shadow-lg">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                <button type="submit" 
                        class="px-8 py-4 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold shadow-lg">
                    <i class="fas fa-check-circle mr-2"></i>{{ $hasExistingResults ? 'Update Results' : 'Submit Results' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection








