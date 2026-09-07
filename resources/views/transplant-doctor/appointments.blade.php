@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Appointments</h1>
                <p class="text-sm text-gray-500">Click <strong>Open</strong> for details, or <strong>Make Action</strong> to choose a service.</p>
            </div>
            <a href="{{ route('transplant-doctor.dashboard') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                Back to Dashboard
            </a>
        </div>

        <div class="bg-white shadow rounded-xl">
            <div class="overflow-x-auto overflow-y-visible">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($appointments as $appointment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $appointment->patient->first_name ?? '' }} {{ $appointment->patient->last_name ?? '' }}
                                    </div>
                                    @if(!empty($appointment->patient?->phone))
                                        <div class="text-xs text-gray-500">{{ $appointment->patient->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($appointment->appointment_date)
                                        <div>{{ $appointment->appointment_date->format('M d, Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $appointment->appointment_date->format('H:i') }}</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if(($appointment->appointment_source ?? 'transplant') === 'general' && !empty($appointment->global_appointment_code))
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-rose-100 text-rose-800">
                                            {{ $appointment->global_appointment_code }}
                                        </span>
                                    @elseif(!empty($appointment->daily_number))
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                            #{{ $appointment->daily_number }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @php
                                        $status = strtolower((string) ($appointment->status ?? 'scheduled'));
                                        $statusLabel = str_replace('_', ' ', ucfirst($status));
                                        $statusClass = match (true) {
                                            in_array($status, ['scheduled', 'pending payment'], true) => 'bg-blue-100 text-blue-800',
                                            in_array($status, ['in progress', 'in_progress'], true) => 'bg-yellow-100 text-yellow-800',
                                            in_array($status, ['completed'], true) => 'bg-green-100 text-green-800',
                                            in_array($status, ['cancelled', 'canceled'], true) => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if(($appointment->appointment_source ?? 'transplant') === 'general')
                                            <a href="{{ route('appointments.show', $appointment) }}"
                                               class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 font-medium text-gray-700">
                                                Open
                                            </a>
                                            @include('transplant-doctor.partials.consultation-action-links', [
                                                'mode' => 'button',
                                                'patientId' => $appointment->patient_id,
                                                'doctorId' => $appointment->doctor_id,
                                                'appointmentId' => $appointment->id,
                                            ])
                                        @else
                                            <a href="{{ route('transplant-appointments.show', $appointment) }}"
                                               class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 font-medium text-gray-700">
                                                Open
                                            </a>
                                            @include('transplant-doctor.partials.consultation-action-links', [
                                                'mode' => 'button',
                                                'patientId' => $appointment->patient_id,
                                                'doctorId' => optional(auth()->user()->doctor)->id,
                                                'transplantAppointmentId' => $appointment->id,
                                            ])
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No appointments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $appointments->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


