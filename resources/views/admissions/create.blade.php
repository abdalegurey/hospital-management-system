@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Admit Patient</h1>
            <p class="text-gray-600 mt-2">Register a patient for hospital admission</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow">
            <form method="POST" action="{{ route('admissions.store') }}" class="p-6">
                @csrf

                @if(!empty($prefill['returned_lab_result_id']))
                    <input type="hidden" name="returned_lab_result_id" value="{{ $prefill['returned_lab_result_id'] }}">
                @endif

                <!-- Patient Selection -->
                <div class="mb-6">
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Patient <span class="text-red-500">*</span>
                    </label>
                    <select name="patient_id" id="patient_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('patient_id') border-red-500 @enderror">
                        <option value="">-- Select a Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $prefill['patient_id'] ?? request('patient_id')) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->patient_id ?? $patient->id }})
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Doctor Selection -->
                <div class="mb-6">
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Attending Doctor <span class="text-red-500">*</span>
                    </label>
                    <select name="doctor_id" id="doctor_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('doctor_id') border-red-500 @enderror">
                        <option value="">-- Select Doctor --</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(old('doctor_id', $prefill['doctor_id'] ?? request('doctor_id')) == $doctor->id)>
                                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} - {{ $doctor->specialization ?? 'General' }}
                            </option>
                        @endforeach
                    </select>
                    @error('doctor_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Ward Selection -->
                <div class="mb-6">
                    <label for="ward_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Ward <span class="text-red-500">*</span>
                    </label>
                    <select name="ward_id" id="ward_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('ward_id') border-red-500 @enderror">
                        <option value="">-- Select Ward --</option>
                        @foreach($wards as $ward)
                            <option value="{{ $ward->id }}" @selected(old('ward_id') == $ward->id)>
                                {{ $ward->name }} (Capacity: {{ $ward->total_beds }}, Free: {{ $ward->total_beds - $ward->occupied_beds }})
                            </option>
                        @endforeach
                    </select>
                    @error('ward_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bed Number -->
                <div class="mb-6">
                    <label for="bed_number" class="block text-sm font-medium text-gray-700 mb-2">
                        Bed Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="bed_number" id="bed_number" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('bed_number') border-red-500 @enderror"
                           placeholder="e.g., A-101"
                           value="{{ old('bed_number') }}">
                    @error('bed_number')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Admission Reason -->
                <div class="mb-6">
                    <label for="reason_for_admission" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Admission <span class="text-red-500">*</span>
                    </label>
                    <textarea name="reason_for_admission" id="reason_for_admission" rows="4" required
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('reason_for_admission') border-red-500 @enderror"
                              placeholder="Enter the clinical reason for admission...">{{ old('reason_for_admission') }}</textarea>
                    @error('reason_for_admission')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Doctor Notes -->
                <div class="mb-6">
                    <label for="doctor_notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Doctor Notes
                    </label>
                    <textarea name="doctor_notes" id="doctor_notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="Additional medical notes...">{{ old('doctor_notes') }}</textarea>
                </div>

                <!-- Estimated Stay -->
                <div class="mb-6">
                    <label for="estimated_stay_days" class="block text-sm font-medium text-gray-700 mb-2">
                        Estimated Length of Stay (Days)
                    </label>
                    <input type="number" name="estimated_stay_days" id="estimated_stay_days" min="1"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="e.g., 5"
                           value="{{ old('estimated_stay_days') }}">
                </div>

                <!-- Room Preference -->
                <div class="mb-6">
                    <label for="room_type" class="block text-sm font-medium text-gray-700 mb-2">
                        Room Type Preference
                    </label>
                    <select name="room_type" id="room_type" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="General" @selected(old('room_type') == 'General' || !old('room_type'))>General Ward</option>
                        <option value="Semi-Private" @selected(old('room_type') == 'Semi-Private')>Semi-Private</option>
                        <option value="Private" @selected(old('room_type') == 'Private')>Private Room</option>
                        <option value="ICU" @selected(old('room_type') == 'ICU')>ICU</option>
                    </select>
                </div>

                <!-- Follow-Up Section (OPTIONAL) -->
                @include('components.follow-up-form', [
                    'showByDefault' => true,
                    'helpText' => 'Set a follow-up date for post-discharge checkup. Patient receives free consultation if they return within the specified period.'
                ])

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('admissions.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-hospital-user mr-2"></i>Admit Patient
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


