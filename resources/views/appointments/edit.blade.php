@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">Edit Appointment</h1>
        
        <form action="{{ route('appointments.update', $appointment) }}" method="POST" class="bg-white shadow rounded-lg p-6 space-y-6">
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
                    <label for="consultation_fee_display" class="block text-sm font-medium text-gray-700 mb-1">Consultation Fee</label>
                    <div class="relative">
                        <input type="text" id="consultation_fee_display"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 text-gray-700"
                               value="{{ old('is_free', $appointment->is_free) ? 'FREE' : '$' . number_format(old('consultation_fee', $appointment->consultation_fee ?? 0), 2) }}" readonly>
                        <input type="hidden" name="consultation_fee" id="consultation_fee" value="{{ old('consultation_fee', $appointment->consultation_fee ?? 0) }}">
                        <span class="absolute inset-y-0 right-3 flex items-center text-gray-400 text-sm" id="fee_label">
                            {{ old('is_free', $appointment->is_free) ? 'FREE' : 'Auto' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Managed by HR, automatically applied when a doctor is selected.</p>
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
                        <input type="checkbox" name="is_emergency" id="is_emergency" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                               {{ old('is_emergency', $appointment->is_emergency) ? 'checked' : '' }}>
                        <span class="ml-2 text-sm">Emergency Appointment</span>
                    </label>
                </div>

                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_free" id="is_free" value="1" class="rounded border-gray-300 text-green-600 focus:ring-green-500"
                               {{ old('is_free', $appointment->is_free) ? 'checked' : '' }}>
                        <span class="ml-2 text-sm font-medium text-green-700">Free Appointment</span>
                    </label>
                    <p class="text-xs text-gray-500 mt-1 ml-6">Check to mark this appointment as free (no charge).</p>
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
document.addEventListener('DOMContentLoaded', () => {
    const departments = @json($departments);
    const doctorSelect = document.getElementById('doctor_id');
    const departmentSelect = document.getElementById('department_id');
    const consultationFeeDisplay = document.getElementById('consultation_fee_display');
    const consultationFeeInput = document.getElementById('consultation_fee');
    const freeCheckbox = document.getElementById('is_free');
    const selectedDoctorId = @json(old('doctor_id', $appointment->doctor_id));
    const isCurrentlyFree = {{ old('is_free', $appointment->is_free) ? 'true' : 'false' }};

    function updateFeeDisplay(value, isFree = false) {
        const fee = isFree ? 0 : (parseFloat(value ?? 0) || 0);
        consultationFeeDisplay.value = fee === 0 && isFree ? 'FREE' : '$' + fee.toFixed(2);
        consultationFeeInput.value = fee.toFixed(2);
        
        const feeLabel = document.getElementById('fee_label');
        if (feeLabel) {
            feeLabel.textContent = isFree ? 'FREE' : 'Auto';
        }
    }

    if (freeCheckbox) {
        if (isCurrentlyFree) {
            updateFeeDisplay(0, true);
        }

        freeCheckbox.addEventListener('change', function() {
            const isFree = this.checked;
            if (isFree) {
                updateFeeDisplay(0, true);
            } else {
                const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
                updateFeeDisplay(selectedOption ? selectedOption.dataset.fee : consultationFeeInput.value, false);
            }
        });
    }

    function populateDoctors() {
        const departmentId = departmentSelect.value;
        doctorSelect.innerHTML = '<option value="">Select Doctor</option>';
        
        const isFree = freeCheckbox ? freeCheckbox.checked : isCurrentlyFree;
        if (!isFree) {
            updateFeeDisplay(selectedDoctorId ? consultationFeeInput.value : 0, false);
        }

        const selectedDept = departments.find(dept => dept.id == departmentId);
        if (!selectedDept || !selectedDept.doctors) {
            return;
        }

        selectedDept.doctors.forEach(doctor => {
            const option = document.createElement('option');
            option.value = doctor.id;
            option.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name + ' — $' + parseFloat(doctor.consultation_fee ?? 0).toFixed(2);
            option.dataset.fee = doctor.consultation_fee ?? 0;
            if (Number(doctor.id) === Number(selectedDoctorId)) {
                option.selected = true;
                if (!isFree) {
                    updateFeeDisplay(option.dataset.fee, false);
                }
            }
            doctorSelect.appendChild(option);
        });
    }

    departmentSelect.addEventListener('change', populateDoctors);
    doctorSelect.addEventListener('change', event => {
        const isFree = freeCheckbox ? freeCheckbox.checked : false;
        if (!isFree) {
            const fee = event.target.options[event.target.selectedIndex]?.dataset.fee ?? 0;
            updateFeeDisplay(fee, false);
        }
    });

    populateDoctors();
});
</script>
@endsection


