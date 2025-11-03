@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">Edit Appointment</h1>
        
        <form action="{{ route('appointments.update', $appointment) }}" method="POST" class="bg-white shadow rounded-lg p-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-1">Patient <span class="text-red-500">*</span></label>
                    <select name="patient_id" id="patient_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" {{ (old('patient_id', $appointment->patient_id) == $patient->id) ? 'selected' : '' }}>
                                {{ $patient->first_name }} {{ $patient->last_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department <span class="text-red-500">*</span></label>
                    <select name="department_id" id="department_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ (old('department_id', $appointment->department_id) == $department->id) ? 'selected' : '' }}>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-1">Doctor <span class="text-red-500">*</span></label>
                    <select name="doctor_id" id="doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                        <!-- Options populated dynamically by department selection -->
                    </select>
                    @error('doctor_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-1">Date & Time <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="appointment_date" id="appointment_date"
                           value="{{ old('appointment_date', optional($appointment->appointment_date)->format('Y-m-d\TH:i')) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    @error('appointment_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
                    <input type="text" name="reason" id="reason" value="{{ old('reason', $appointment->reason) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md">{{ old('notes', $appointment->notes) }}</textarea>
                </div>

                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_emergency" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                               {{ old('is_emergency', $appointment->is_emergency) ? 'checked' : '' }}>
                        <span class="ml-2 text-sm">Emergency Appointment</span>
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                <a href="{{ route('appointments.index') }}" class="px-4 py-2 border border-gray-300 rounded-md">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function populateDoctors() {
    const departmentId = document.getElementById('department_id').value;
    const doctorSelect = document.getElementById('doctor_id');
    doctorSelect.innerHTML = '<option value="">Select Doctor</option>';
    const departments = @json($departments);
    const selectedDept = departments.find(d => d.id == departmentId);
    if (selectedDept && selectedDept.doctors) {
        selectedDept.doctors.forEach(doctor => {
            const opt = document.createElement('option');
            opt.value = doctor.id;
            opt.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name;
            if (Number(doctor.id) === Number(@json(old('doctor_id', $appointment->doctor_id)))) {
                opt.selected = true;
            }
            doctorSelect.appendChild(opt);
        });
    }
}

document.getElementById('department_id').addEventListener('change', populateDoctors);
// Populate on load
populateDoctors();
</script>
@endsection


