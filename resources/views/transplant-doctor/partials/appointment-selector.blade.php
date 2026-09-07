@php
    $selectedAppointmentId = $selectedAppointmentId ?? old('appointment_id', request()->get('appointment_id'));
    $selectedTransplantAppointmentId = $selectedTransplantAppointmentId ?? old('transplant_appointment_id', request()->get('transplant_appointment_id'));
    $appointments = $appointments ?? collect();
    $transplantAppointments = $transplantAppointments ?? collect();
    $selectorId = $selectorId ?? 'transplant_doctor_appointment_selector';
    $inputClass = $inputClass ?? 'w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500';
    $labelClass = $labelClass ?? 'block text-sm font-bold text-gray-700 mb-2';
    $label = $label ?? 'Select Appointment (Optional)';
    $patientSelectId = $patientSelectId ?? 'patient_id';

    $selectedValue = '';
    if (! empty($selectedTransplantAppointmentId)) {
        $selectedValue = 'transplant:'.$selectedTransplantAppointmentId;
    } elseif (! empty($selectedAppointmentId)) {
        $selectedValue = 'general:'.$selectedAppointmentId;
    }
@endphp

<label for="{{ $selectorId }}" class="{{ $labelClass }}">{{ $label }}</label>
<select id="{{ $selectorId }}" class="{{ $inputClass }}">
    <option value="">-- No Appointment --</option>
    @if($appointments->isNotEmpty())
        <optgroup label="Reception Appointments">
            @foreach($appointments as $appointment)
                <option value="general:{{ $appointment->id }}"
                        data-type="general"
                        data-appointment-id="{{ $appointment->id }}"
                        data-patient-id="{{ $appointment->patient_id }}"
                        @selected($selectedValue === 'general:'.$appointment->id)>
                    {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} —
                    {{ $appointment->appointment_date?->format('M d, Y H:i') }}
                    @if(! empty($appointment->global_appointment_code))
                        ({{ $appointment->global_appointment_code }})
                    @endif
                </option>
            @endforeach
        </optgroup>
    @endif
    @if($transplantAppointments->isNotEmpty())
        <optgroup label="Transplant Appointments">
            @foreach($transplantAppointments as $appointment)
                <option value="transplant:{{ $appointment->id }}"
                        data-type="transplant"
                        data-transplant-appointment-id="{{ $appointment->id }}"
                        data-patient-id="{{ $appointment->patient_id }}"
                        @selected($selectedValue === 'transplant:'.$appointment->id)>
                    Appointment #{{ $appointment->id }} —
                    {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }} —
                    {{ optional($appointment->appointment_date)->format('M d, Y H:i') }}
                </option>
            @endforeach
        </optgroup>
    @endif
</select>
<input type="hidden" name="appointment_id" id="appointment_id_hidden" value="{{ $selectedAppointmentId }}">
<input type="hidden" name="transplant_appointment_id" id="transplant_appointment_id_hidden" value="{{ $selectedTransplantAppointmentId }}">
<p class="text-xs text-gray-500 mt-1">Selecting an appointment will auto-fill patient and link the request</p>

@once
    @push('scripts')
        <script>
            function initTransplantDoctorAppointmentSelector(selectorId, patientSelectId) {
                const selector = document.getElementById(selectorId);
                if (!selector) {
                    return;
                }

                const appointmentHidden = document.getElementById('appointment_id_hidden');
                const transplantHidden = document.getElementById('transplant_appointment_id_hidden');
                const patientSelect = patientSelectId ? document.getElementById(patientSelectId) : null;

                function syncFromSelector() {
                    const option = selector.options[selector.selectedIndex];
                    const type = option?.dataset?.type || '';
                    const appointmentId = option?.dataset?.appointmentId || '';
                    const transplantId = option?.dataset?.transplantAppointmentId || '';

                    if (appointmentHidden) {
                        appointmentHidden.value = type === 'general' ? appointmentId : '';
                    }
                    if (transplantHidden) {
                        transplantHidden.value = type === 'transplant' ? transplantId : '';
                    }
                    if (patientSelect && option?.dataset?.patientId) {
                        patientSelect.value = option.dataset.patientId;
                    }
                }

                selector.addEventListener('change', syncFromSelector);
                if (selector.value) {
                    syncFromSelector();
                }
            }
        </script>
    @endpush
@endonce
