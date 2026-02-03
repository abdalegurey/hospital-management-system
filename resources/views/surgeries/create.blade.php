@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">🩺 Schedule Surgery</h1>
            <p class="text-gray-600 mt-2">Schedule a surgical procedure for your patient</p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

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
            <form method="POST" action="{{ route('surgeries.store') }}" class="p-6">
                @csrf

                @if(!empty($prefill['returned_lab_result_id']))
                    <input type="hidden" name="returned_lab_result_id" value="{{ $prefill['returned_lab_result_id'] }}">
                @endif
                @if(!empty($prefill['returned_radiology_result_id']))
                    <input type="hidden" name="returned_radiology_result_id" value="{{ $prefill['returned_radiology_result_id'] }}">
                @endif

                {{-- Ensure appointment_id is always submitted if present in URL or prefill --}}
                @php
                    $urlAppointmentId = request()->get('appointment_id');
                    $prefillAppointmentId = $prefill['appointment_id'] ?? null;
                    $appointmentIdValue = old('appointment_id', $prefillAppointmentId ?? $urlAppointmentId);
                @endphp
                @if(!empty($appointmentIdValue))
                    <input type="hidden" name="appointment_id" id="appointment_id_hidden" value="{{ $appointmentIdValue }}">
                @endif

                <!-- Appointment Selection (Optional) -->
                <div class="mb-6">
                    <label for="appointment_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Link to Appointment (Optional)
                    </label>
                    <select name="appointment_id" id="appointment_id" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">-- No Appointment --</option>
                        @foreach($appointments as $appointment)
                            <option value="{{ $appointment->id }}" 
                                    data-patient-id="{{ $appointment->patient_id }}"
                                    data-doctor-id="{{ $appointment->doctor_id }}"
                                    @selected(old('appointment_id', $prefill['appointment_id'] ?? request()->get('appointment_id')) == $appointment->id)>
                                {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} - 
                                Dr. {{ $appointment->doctor?->first_name ?? '' }} {{ $appointment->doctor?->last_name ?? '' }} - 
                                {{ $appointment->appointment_date->format('M d, Y H:i') }}
                                @if($appointment->global_appointment_code)
                                    ({{ $appointment->global_appointment_code }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Selecting an appointment will auto-fill patient and doctor</p>
                </div>

                <!-- Patient & Doctor Selection -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Patient <span class="text-red-500">*</span>
                        </label>
                        @php
                            $selectedPatientId = old('patient_id', request()->get('patient_id'));
                            $selectedDoctorId = old('doctor_id', request()->get('doctor_id'));
                            // Restrict the list to patients created today
                            $todayPatients = collect($patients)->filter(function($p) {
                                return optional($p->created_at)->isToday();
                            });
                            // Ensure preselected patient (from URL) is present even if not created today
                            $includeSelectedPatient = $selectedPatientId && !$todayPatients->firstWhere('id', $selectedPatientId);
                        @endphp
                        <select name="patient_id" id="patient_id" required 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('patient_id') border-red-500 @enderror">
                            <option value="">-- Select a Patient --</option>
                            @if($includeSelectedPatient)
                                @php $p = collect($patients)->firstWhere('id', $selectedPatientId); @endphp
                                @if($p)
                                    <option value="{{ $p->id }}" selected>
                                        {{ $p->first_name }} {{ $p->last_name }}
                                    </option>
                                @endif
                            @endif
                            @foreach($todayPatients as $patient)
                                <option value="{{ $patient->id }}" @selected($selectedPatientId == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Doctor <span class="text-red-500">*</span>
                        </label>
                        <select name="doctor_id" id="doctor_id" required 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('doctor_id') border-red-500 @enderror">
                            <option value="">-- Select a Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected($selectedDoctorId == $doctor->id)>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('doctor_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Surgery Type -->
                <div class="mb-6">
                    <label for="surgery_type" class="block text-sm font-medium text-gray-700 mb-2">
                        Surgery Type <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="surgery_type" id="surgery_type" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('surgery_type') border-red-500 @enderror"
                           placeholder="e.g., Appendectomy, Heart Bypass, Hernia Repair"
                           value="{{ old('surgery_type') }}">
                    @error('surgery_type')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Surgery Description -->
                <div class="mb-6">
                    <label for="surgery_description" class="block text-sm font-medium text-gray-700 mb-2">
                        Surgery Description
                    </label>
                    <textarea name="surgery_description" id="surgery_description" rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('surgery_description') border-red-500 @enderror"
                              placeholder="Detailed description of the surgical procedure...">{{ old('surgery_description') }}</textarea>
                    @error('surgery_description')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Surgery Cost -->
                <div class="mb-6">
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
                        Surgery Cost ($) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="price" id="price" step="0.01" min="0.01" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('price') border-red-500 @enderror"
                           placeholder="0.00"
                           value="{{ old('price') }}">
                    @error('price')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Surgery Date & Scheduled Time -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="surgery_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Surgery Date
                        </label>
                        <input type="date" name="surgery_date" id="surgery_date"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('surgery_date') border-red-500 @enderror"
                               value="{{ old('surgery_date') }}">
                        @error('surgery_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="scheduled_time" class="block text-sm font-medium text-gray-700 mb-2">
                            Scheduled Time
                        </label>
                        <input type="time" name="scheduled_time" id="scheduled_time"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('scheduled_time') border-red-500 @enderror"
                               value="{{ old('scheduled_time') }}">
                        @error('scheduled_time')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Operation Room -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="operation_room" class="block text-sm font-medium text-gray-700 mb-2">
                            Operation Room
                        </label>
                        <input type="text" name="operation_room" id="operation_room"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="e.g., Room 3A, OR-1"
                               value="{{ old('operation_room') }}">
                    </div>
                </div>

                <!-- Estimated Duration -->
                <div class="mb-6">
                    <label for="estimated_duration" class="block text-sm font-medium text-gray-700 mb-2">
                        Estimated Duration (minutes)
                    </label>
                    <input type="number" name="estimated_duration" id="estimated_duration" min="15"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="e.g., 120"
                           value="{{ old('estimated_duration') }}">
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="Special preparations, allergies, blood type info, etc...">{{ old('notes') }}</textarea>
                </div>

                <!-- Follow-Up Section (OPTIONAL) -->
                @include('components.follow-up-form', [
                    'showByDefault' => true,
                    'helpText' => 'Post-surgery follow-up is highly recommended. Specify when the patient should return for checkup. Free consultation within the period.'
                ])

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('surgeries.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-procedures mr-2"></i>Schedule Surgery
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const appointmentSelect = document.getElementById('appointment_id');
    const patientSelect = document.getElementById('patient_id');
    const doctorSelect = document.getElementById('doctor_id');
    
    // Auto-fill patient and doctor when page loads if appointment is pre-selected
    if (appointmentSelect && patientSelect && doctorSelect) {
        // Check if appointment is already selected (from URL or prefill)
        const selectedAppointmentId = appointmentSelect.value;
        if (selectedAppointmentId) {
            const selectedOption = appointmentSelect.options[appointmentSelect.selectedIndex];
            if (selectedOption) {
                const patientId = selectedOption.getAttribute('data-patient-id');
                const doctorId = selectedOption.getAttribute('data-doctor-id');
                if (patientId && patientSelect.value !== patientId) {
                    patientSelect.value = patientId;
                }
                if (doctorId && doctorSelect.value !== doctorId) {
                    doctorSelect.value = doctorId;
                }
            }
        }
    }
    
    // Auto-fill patient and doctor when appointment is selected
    if (appointmentSelect && patientSelect && doctorSelect) {
        appointmentSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value && selectedOption.dataset.patientId) {
                patientSelect.value = selectedOption.dataset.patientId;
            }
            if (selectedOption.value && selectedOption.dataset.doctorId) {
                doctorSelect.value = selectedOption.dataset.doctorId;
            }
        });
        if (appointmentSelect.value) {
            appointmentSelect.dispatchEvent(new Event('change'));
        }
    }
});
</script>
@endsection
