@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">Schedule Surgery</h1>
        
        <form action="{{ route('surgery.store') }}" method="POST" class="bg-white shadow rounded-lg p-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                    <select name="patient_id" id="patient_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">Select Patient</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->first_name }} {{ $patient->last_name }}</option>
                        @endforeach
                    </select>
                    @error('patient_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-1">Surgeon <span class="text-red-500">*</span></label>
                    <select name="doctor_id" id="doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">Select Surgeon</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}">Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}</option>
                        @endforeach
                    </select>
                    @error('doctor_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="surgery_type" class="block text-sm font-medium text-gray-700 mb-1">Surgery Type <span class="text-red-500">*</span></label>
                    <input type="text" name="surgery_type" id="surgery_type" value="{{ old('surgery_type') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('surgery_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="scheduled_date" class="block text-sm font-medium text-gray-700 mb-1">Scheduled Date & Time <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="scheduled_date" id="scheduled_date" value="{{ old('scheduled_date') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('scheduled_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="estimated_duration" class="block text-sm font-medium text-gray-700 mb-1">Duration (minutes) <span class="text-red-500">*</span></label>
                    <input type="number" name="estimated_duration" id="estimated_duration" value="{{ old('estimated_duration') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('estimated_duration') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="operation_room" class="block text-sm font-medium text-gray-700 mb-1">Operation Room</label>
                    <input type="text" name="operation_room" id="operation_room" value="{{ old('operation_room') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    @error('operation_room') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="description" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('description') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="notes" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes') }}</textarea>
                </div>

                <div>
                    <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-1">Related Appointment</label>
                    <select name="appointment_id" id="appointment_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">None</option>
                        @foreach($appointments as $appointment)
                            <option value="{{ $appointment->id }}">{{ $appointment->patient->first_name }} - {{ $appointment->appointment_date->format('M d, Y H:i') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                <a href="{{ route('surgery.index') }}" class="px-4 py-2 border border-gray-300 rounded-md">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Schedule</button>
            </div>
        </form>
    </div>
</div>
@endsection
