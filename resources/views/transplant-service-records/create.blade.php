@extends('layouts.app')

@section('content')
<div class="py-8">
    @php
        $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
        $requiresAppointment = $requiresAppointment ?? in_array($normalizedRole, ['receptionist', 'admin'], true);
        $backUrl = $backUrl ?? url()->previous();
        $transplantDoctorOptions = collect($transplantDoctors ?? []);
    @endphp
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-indigo-600/10 text-indigo-700 flex items-center justify-center">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Create Transplant Service Record</h1>
                        <p class="text-sm text-gray-600">Add transplant hair services during consultation.</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">
                    Tip: link the record to a transplant appointment to auto-fill the patient.
                </p>
            </div>
            <a href="{{ $backUrl }}"
               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg bg-white text-gray-700 hover:bg-gray-50 shadow-sm">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        <form action="{{ route('transplant-service-records.store') }}" method="POST">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Appointment/Patient -->
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white shadow rounded-2xl overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h2 class="text-sm font-semibold text-gray-900">Linking</h2>
                            <p class="text-xs text-gray-500">Choose appointment & patient</p>
                        </div>
                        <div class="p-6 space-y-5">
                            <div>
                                @if($normalizedRole === 'transplant_hear_doctor')
                                    @include('transplant-doctor.partials.appointment-selector', [
                                        'appointments' => $appointments ?? collect(),
                                        'transplantAppointments' => $transplantAppointments ?? collect(),
                                        'selectedAppointmentId' => old('appointment_id', $prefillGeneralAppointmentId ?? null),
                                        'selectedTransplantAppointmentId' => old('transplant_appointment_id', $prefillAppointmentId ?? null),
                                        'selectorId' => 'transplant_appointment_id',
                                        'inputClass' => 'w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500',
                                        'labelClass' => 'block text-sm font-medium text-gray-700 mb-2',
                                        'label' => 'Appointment (Optional)',
                                    ])
                                @else
                                <label for="transplant_appointment_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Appointment
                                    @if($requiresAppointment)
                                        <span class="text-red-500">*</span>
                                    @else
                                        <span class="text-gray-500">(Optional)</span>
                                    @endif
                                </label>
                                <select name="transplant_appointment_id" id="transplant_appointment_id"
                                        @if($requiresAppointment) required @endif
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">{{ $requiresAppointment ? '-- Select Appointment --' : '-- No Appointment --' }}</option>
                                    @foreach($transplantAppointments ?? [] as $appt)
                                        <option value="{{ $appt->id }}"
                                                data-patient-id="{{ $appt->patient_id }}"
                                                @selected(old('transplant_appointment_id', $prefillAppointmentId ?? null) == $appt->id)>
                                            Appointment #{{ $appt->id }} —
                                            {{ $appt->patient?->first_name ?? 'N/A' }} {{ $appt->patient?->last_name ?? '' }} —
                                            {{ optional($appt->appointment_date)->format('M d, Y H:i') }}
                                        </option>
                                    @endforeach
                                </select>
                                @endif
                                @error('transplant_appointment_id')
                                    <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                                @enderror
                                @error('appointment_id')
                                    <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                                @enderror
                                @if($normalizedRole !== 'transplant_hear_doctor')
                                <p class="text-xs text-gray-500 mt-2" id="appointment_hint">
                                    @if($requiresAppointment)
                                        Appointment is required for Receptionist/Admin (to assign the transplant doctor).
                                    @else
                                        Selecting an appointment will auto-fill the patient.
                                    @endif
                                </p>
                                @endif
                            </div>

                            @if(in_array($normalizedRole, ['receptionist', 'admin'], true))
                                <div id="doctor_selection" style="display: none;">
                                    <label for="transplant_doctor_id" class="block text-sm font-medium text-gray-700 mb-2">
                                        Transplant Doctor <span class="text-gray-500">(Optional)</span>
                                    </label>
                                    <select name="transplant_doctor_id" id="transplant_doctor_id"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="">-- Select Transplant Doctor (Optional) --</option>
                                        @foreach($transplantDoctorOptions as $doctor)
                                            <option value="{{ $doctor->id }}"
                                                    @selected(old('transplant_doctor_id') == $doctor->id)>
                                                {{ $doctor->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('transplant_doctor_id')
                                        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                                    @enderror
                                    <p class="text-xs text-gray-500 mt-2">
                                        Optionally select a transplant doctor if no appointment is linked.
                                    </p>
                                </div>
                            @endif

                            <div>
                                <label for="patient_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Patient <span class="text-red-500">*</span>
                                </label>
                                <select name="patient_id" id="patient_id" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">-- Select Patient --</option>
                                    @foreach($patients as $patient)
                                        <option value="{{ $patient->id }}"
                                                @selected(old('patient_id', $prefillPatientId ?? null) == $patient->id)>
                                            {{ $patient->first_name }} {{ $patient->last_name }}
                                            @if($patient->phone) - {{ $patient->phone }} @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('patient_id')
                                    <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow rounded-2xl overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h2 class="text-sm font-semibold text-gray-900">Notes</h2>
                            <p class="text-xs text-gray-500">Optional clinical notes</p>
                        </div>
                        <div class="p-6">
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                            <textarea name="notes" id="notes" rows="5"
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                      placeholder="Write notes for this service record...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Right: Services -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow rounded-2xl overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-semibold text-gray-900">Services</h2>
                                <p class="text-xs text-gray-500">Select one or more services</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input id="service_search" type="text"
                                           class="w-64 max-w-[65vw] pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                           placeholder="Search services...">
                                </div>
                                <span class="text-xs text-gray-500">
                                    Selected: <span id="selected_count" class="font-semibold text-gray-900">0</span>
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            @error('services')
                                <p class="text-red-500 text-xs mb-3">{{ $message }}</p>
                            @enderror

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3" id="services_grid">
                                @foreach($services as $service)
                                    <label class="service-item group flex items-start gap-3 p-4 border border-gray-200 rounded-xl hover:bg-indigo-50/40 hover:border-indigo-200 transition cursor-pointer"
                                           data-name="{{ strtolower($service->service_name ?? '') }}">
                                        <input type="checkbox" name="services[]" value="{{ $service->id }}"
                                               data-price="{{ (float)($service->price ?? 0) }}"
                                               class="service-checkbox mt-1 h-5 w-5 text-indigo-600 rounded focus:ring-indigo-500"
                                               @checked(in_array($service->id, old('services', [])))>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="font-medium text-gray-900 truncate">{{ $service->service_name }}</span>
                                                <span class="hidden group-has-[:checked]:inline-flex text-xs px-2 py-1 rounded-full bg-indigo-600 text-white">
                                                    Selected
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Click to toggle selection.
                                            </p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <div id="no_services" class="hidden text-sm text-gray-500 text-center py-10">
                                No services match your search.
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow rounded-2xl overflow-hidden">
                        <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                            <a href="{{ $backUrl }}"
                               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                                Cancel
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center px-5 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700 transition">
                                <i class="fas fa-save mr-2"></i>Create Record
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const normalizedRole = @json($normalizedRole);
        // Money is hidden for transplant doctors (Receptionist handles payments).
        const apptSelect = document.getElementById('transplant_appointment_id');
        const patientSelect = document.getElementById('patient_id');
        const serviceSearch = document.getElementById('service_search');
        const serviceItems = Array.from(document.querySelectorAll('.service-item'));
        const checkboxes = Array.from(document.querySelectorAll('.service-checkbox'));
        const selectedCountEl = document.getElementById('selected_count');
        const noServicesEl = document.getElementById('no_services');

        const updateSelectedCount = () => {
            if (!selectedCountEl) return;
            const count = checkboxes.filter(cb => cb.checked).length;
            selectedCountEl.textContent = String(count);
        };

        const filterServices = () => {
            if (!serviceSearch) return;
            const term = (serviceSearch.value || '').toLowerCase().trim();
            let visible = 0;
            serviceItems.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const show = !term || name.includes(term);
                item.classList.toggle('hidden', !show);
                if (show) visible++;
            });
            if (noServicesEl) {
                noServicesEl.classList.toggle('hidden', visible !== 0);
            }
        };

        // Show/hide doctor selection based on appointment selection (for Receptionist/Admin)
        const doctorSelection = document.getElementById('doctor_selection');
        const doctorSelect = document.getElementById('transplant_doctor_id');
        const toggleDoctorSelection = () => {
            if (doctorSelection && apptSelect) {
                const hasAppointment = apptSelect.value && apptSelect.value !== '';
                doctorSelection.style.display = hasAppointment ? 'none' : 'block';
                if (hasAppointment) {
                    // Clear doctor selection when appointment is selected
                    if (doctorSelect) doctorSelect.value = '';
                }
            }
        };
        if (apptSelect) {
            apptSelect.addEventListener('change', toggleDoctorSelection);
            toggleDoctorSelection(); // Initial check
        }

        if (normalizedRole === 'transplant_hear_doctor') {
            if (typeof initTransplantDoctorAppointmentSelector === 'function') {
                initTransplantDoctorAppointmentSelector('transplant_appointment_id', 'patient_id');
            }
        } else if (apptSelect && patientSelect) {
            const syncPatientFromAppointment = () => {
                const opt = apptSelect.options[apptSelect.selectedIndex];
                const patientId = opt?.dataset?.patientId;
                if (apptSelect.value && patientId) {
                    patientSelect.value = patientId;
                }
            };

            apptSelect.addEventListener('change', syncPatientFromAppointment);
            syncPatientFromAppointment();
        }

        checkboxes.forEach(cb => cb.addEventListener('change', updateSelectedCount));
        updateSelectedCount();

        if (serviceSearch) {
            serviceSearch.addEventListener('input', filterServices);
            filterServices();
        }
    });
</script>
@endsection


