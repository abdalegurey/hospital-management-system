@php
    $doctorId = $doctorId ?? optional(auth()->user()->doctor)->id;
    $patientId = $patientId ?? null;
    $appointmentId = $appointmentId ?? null;
    $transplantAppointmentId = $transplantAppointmentId ?? null;
    $mode = $mode ?? 'grid';

    $query = array_filter([
        'patient_id' => $patientId,
        'doctor_id' => $doctorId,
        'appointment_id' => $appointmentId,
        'transplant_appointment_id' => $transplantAppointmentId,
    ], fn ($value) => $value !== null && $value !== '');

    $transplantServiceQuery = array_filter([
        'patient_id' => $patientId,
        'transplant_appointment_id' => $transplantAppointmentId,
        'appointment_id' => $appointmentId,
    ], fn ($value) => $value !== null && $value !== '');

    $links = [
        ['label' => 'Lab Request', 'icon' => 'fa-flask', 'color' => 'bg-yellow-100 text-yellow-700', 'route' => 'lab-requests.create', 'query' => $query],
        ['label' => 'Prescription', 'icon' => 'fa-prescription', 'color' => 'bg-indigo-100 text-indigo-700', 'route' => 'prescriptions.create', 'query' => $query],
        ['label' => 'Radiology', 'icon' => 'fa-x-ray', 'color' => 'bg-teal-100 text-teal-700', 'route' => 'radiology.requests.create', 'query' => $query],
        ['label' => 'Admission', 'icon' => 'fa-hospital-user', 'color' => 'bg-green-100 text-green-700', 'route' => 'admissions.create', 'query' => $query],
        ['label' => 'Surgery', 'icon' => 'fa-procedures', 'color' => 'bg-red-100 text-red-700', 'route' => 'surgeries.create', 'query' => $query],
        ['label' => 'Transplant Services', 'icon' => 'fa-cut', 'color' => 'bg-purple-100 text-purple-700', 'route' => 'transplant-service-records.create', 'query' => $transplantServiceQuery],
    ];

    $makeActionUrl = null;
    if ($mode === 'button') {
        $makeActionUrl = route('transplant-doctor.consultation-actions', array_filter([
            'source' => ! empty($transplantAppointmentId) ? 'transplant' : 'general',
            'appointment_id' => $transplantAppointmentId ?? $appointmentId,
        ]));
    }
@endphp

@if($mode === 'button')
    <a href="{{ $makeActionUrl }}"
       class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg shadow hover:bg-blue-700">
        <i class="fas fa-bolt mr-2"></i>Make Action
    </a>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach($links as $link)
            <a href="{{ route($link['route'], $link['query']) }}"
               class="flex items-center gap-4 p-4 border border-gray-200 rounded-xl hover:border-blue-300 hover:bg-blue-50/40 transition">
                <span class="flex h-12 w-12 items-center justify-center rounded-full {{ $link['color'] }}">
                    <i class="fas {{ $link['icon'] }} text-lg"></i>
                </span>
                <span class="font-semibold text-gray-900">{{ $link['label'] }}</span>
                <i class="fas fa-chevron-right ml-auto text-gray-400 text-sm"></i>
            </a>
        @endforeach
    </div>
@endif
