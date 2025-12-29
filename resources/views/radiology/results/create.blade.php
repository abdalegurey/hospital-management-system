@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">📝 Enter Radiology Results</h1>
            <p class="text-gray-600 mt-2">Radiology Request #{{ $radiologyRequest->request_number ?? $radiologyRequest->id }} - Submit radiology findings</p>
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
                        @if($radiologyRequest->patient)
                            {{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Patient ID</p>
                    <p class="font-bold text-lg">#{{ $radiologyRequest->patient_id ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Phone</p>
                    <p class="font-bold text-lg">{{ optional($radiologyRequest->patient)->phone ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Test Name</p>
                    <p class="font-bold text-lg">
                        @if($radiologyRequest->radiologyTest)
                            {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Requested By</p>
                    <p class="font-bold text-lg">
                        @if($radiologyRequest->doctor)
                            Dr. {{ $radiologyRequest->doctor->first_name }} {{ $radiologyRequest->doctor->last_name }}
                        @elseif($radiologyRequest->receptionist)
                            {{ $radiologyRequest->receptionist->name ?? 'Receptionist' }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Request Date</p>
                    <p class="font-bold text-lg">{{ $radiologyRequest->requested_at ? $radiologyRequest->requested_at->format('M d, Y') : 'N/A' }}</p>
                </div>
            </div>
            @if($radiologyRequest->clinical_history)
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm font-medium text-blue-900">Clinical History:</p>
                    <p class="text-gray-700 mt-1">{{ $radiologyRequest->clinical_history }}</p>
                </div>
            @endif
            @if($radiologyRequest->indication)
                <div class="mt-4 p-4 bg-yellow-50 rounded-lg">
                    <p class="text-sm font-medium text-yellow-900">Indication:</p>
                    <p class="text-gray-700 mt-1">{{ $radiologyRequest->indication }}</p>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('radiology.results.store', $radiologyRequest) }}" enctype="multipart/form-data">
            @csrf
            
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-purple-500">
                <h3 class="font-bold text-xl mb-4 text-gray-900">Radiology Report</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Equipment -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Equipment Used</label>
                        <select name="equipment_id" 
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <option value="">Select Equipment</option>
                            @foreach(\App\Models\RadiologyEquipment::where('status', 'Operational')->get() as $equipment)
                                <option value="{{ $equipment->id }}" 
                                        @selected(old('equipment_id', $radiologyRequest->radiology_equipment_id) == $equipment->id)>
                                    {{ $equipment->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Technician -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Technician</label>
                        <select name="technician_id" 
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <option value="">Select Technician</option>
                            @foreach(\App\Models\User::whereIn('role', ['Lab_Technician', 'Radiologist'])->get() as $tech)
                                <option value="{{ $tech->id }}" @selected(old('technician_id') == $tech->id)>
                                    {{ $tech->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Study Date -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Study Date</label>
                        <input type="date" name="study_date" 
                               value="{{ old('study_date', now()->format('Y-m-d')) }}"
                               class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500" />
                    </div>

                    <!-- Study Time -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Study Time</label>
                        <input type="time" name="study_time" 
                               value="{{ old('study_time', now()->format('H:i')) }}"
                               class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500" />
                    </div>

                    <!-- Report Status -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Report Status <span class="text-red-500">*</span></label>
                        <select name="report_status" required
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <option value="Draft" @selected(old('report_status') === 'Draft')>Draft</option>
                            <option value="Preliminary" @selected(old('report_status') === 'Preliminary')>Preliminary</option>
                            <option value="Final" @selected(old('report_status') === 'Final')>Final</option>
                            <option value="Amended" @selected(old('report_status') === 'Amended')>Amended</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Select "Final" to complete the report and notify the doctor</p>
                    </div>
                </div>

                <!-- Findings -->
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">
                        Findings <span class="text-red-500">*</span>
                    </label>
                    <textarea name="findings" required rows="6" 
                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                              placeholder="Enter detailed radiology findings...">{{ old('findings') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Describe all observed findings from the radiology study</p>
                </div>

                <!-- Impression -->
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">
                        Impression <span class="text-red-500">*</span>
                    </label>
                    <textarea name="impression" required rows="4" 
                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                              placeholder="Enter radiology impression/conclusion...">{{ old('impression') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Provide your clinical interpretation and conclusion</p>
                </div>

                <!-- Recommendation -->
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Recommendation</label>
                    <textarea name="recommendation" rows="3" 
                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                              placeholder="Enter follow-up recommendations if any...">{{ old('recommendation') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Suggest any follow-up studies or actions if needed</p>
                </div>

                <!-- Technical Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Technical Notes</label>
                    <textarea name="technical_notes" rows="3" 
                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                              placeholder="Enter technical quality notes...">{{ old('technical_notes') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Note any technical issues or quality concerns</p>
                </div>

                <!-- Image Upload -->
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Radiology Images</label>
                    <input type="file" name="images[]" multiple accept="image/*,application/pdf"
                           class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500" />
                    <p class="text-xs text-gray-500 mt-1">Upload radiology images (JPG, PNG, PDF) - Multiple files allowed</p>
                </div>
            </div>

            <!-- Summary -->
            <div class="bg-gradient-to-r from-purple-50 to-blue-50 border-2 border-purple-300 rounded-lg p-6 mb-6">
                <h3 class="font-bold text-lg text-purple-900 mb-2">Summary</h3>
                <p class="text-gray-700">
                    You are submitting radiology results for <strong>{{ $radiologyRequest->radiologyTest->test_name ?? 'N/A' }}</strong>.
                    @if(old('report_status') === 'Final' || !old('report_status'))
                    Once submitted as <strong class="text-green-600">Final</strong>, the requesting doctor will be notified
                    and can take appropriate medical actions.
                    @endif
                </p>
            </div>

            <!-- Submit Buttons -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('radiology.requests.queue') }}" 
                   class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                <button type="submit" 
                        class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition font-bold shadow-lg">
                    <i class="fas fa-save mr-2"></i>Submit Results
                </button>
            </div>
        </form>
    </div>
</div>
@endsection





















