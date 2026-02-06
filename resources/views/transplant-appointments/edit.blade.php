@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Edit Transplant Appointment</h1>
                    <p class="text-sm text-gray-500">Update appointment details.</p>
                </div>
                <a href="{{ route('transplant-appointments.show', $transplantAppointment) }}" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Details
                </a>
            </div>

            <form action="{{ route('transplant-appointments.update', $transplantAppointment) }}" method="POST" class="px-6 py-8 space-y-6">
                @csrf
                @method('PUT')

                <!-- Patient Selection -->
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Patient <span class="text-red-500">*</span>
                    </label>
                    <select name="patient_id" id="patient_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}"
                                    @selected(old('patient_id', $transplantAppointment->patient_id) == $patient->id)>
                                {{ $patient->first_name }} {{ $patient->last_name }}
                                @if($patient->phone) - {{ $patient->phone }} @endif
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Transplant Doctor Selection -->
                <div>
                    <label for="transplant_doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Transplant Hair Doctor <span class="text-red-500">*</span>
                    </label>
                    <select name="transplant_doctor_id" id="transplant_doctor_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Doctor --</option>
                        @foreach($transplantDoctors as $doctor)
                            <option value="{{ $doctor->id }}"
                                    data-fee="{{ (float) ($doctor->consultation_fee ?? 0) }}"
                                    @selected(old('transplant_doctor_id', $transplantAppointment->transplant_doctor_id) == $doctor->id)>
                                {{ $doctor->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('transplant_doctor_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Appointment Date & Time -->
                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Appointment Date & Time <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" name="appointment_date" id="appointment_date" required
                           value="{{ old('appointment_date', optional($transplantAppointment->appointment_date)->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('appointment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Consultation Fee -->
                <div>
                    <label for="consultation_fee" class="block text-sm font-medium text-gray-700 mb-2">
                        Consultation Fee <span class="text-red-500">*</span>
                        <span class="text-xs text-gray-500">(Auto from doctor, editable by Admin/HR)</span>
                    </label>
                    <input type="number" name="consultation_fee" id="consultation_fee" required
                           step="0.01" min="0" value="{{ old('consultation_fee', $transplantAppointment->consultation_fee ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    @error('consultation_fee')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        @foreach(\App\Models\TransplantAppointment::STATUS_OPTIONS as $status)
                            <option value="{{ $status }}" @selected(old('status', $transplantAppointment->status) == $status)>
                                {{ str_replace('_', ' ', ucfirst($status)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason
                    </label>
                    <textarea name="reason" id="reason" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('reason', $transplantAppointment->reason) }}</textarea>
                    @error('reason')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('notes', $transplantAppointment->notes) }}</textarea>
                    @error('notes')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-4 pt-6 border-t border-gray-100">
                    <a href="{{ route('transplant-appointments.show', $transplantAppointment) }}"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Convenience: when doctor changes, default fee if current fee is empty/0
    function syncFeeOnEdit() {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const feeInput = document.getElementById('consultation_fee');
        if (!doctorSelect || !feeInput) return;

        const currentFee = parseFloat(feeInput.value ?? '0');
        if (Number.isFinite(currentFee) && currentFee > 0) return;

        const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
        const fee = parseFloat(selectedOption?.dataset?.fee ?? '0');
        feeInput.value = Number.isFinite(fee) ? fee.toFixed(2) : '0.00';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const doctorSelect = document.getElementById('transplant_doctor_id');
        if (!doctorSelect) return;
        doctorSelect.addEventListener('change', syncFeeOnEdit);
    });
</script>
@endsection


