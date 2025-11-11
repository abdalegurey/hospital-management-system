@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Appointments</h1>
            @can('is_receptionist')
                <!-- <a href="{{ route('appointments.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-calendar-plus mr-2"></i>Schedule Appointment
                </a> -->
            @endcan
        </div>

        <!-- Search & Filter Component -->
        <x-search-filter 
            :route="route('appointments.index')" 
            :filters="$filters"
            :statusOptions="$statusOptions"
            :placeholders="['search' => 'Patient name, reason...']"
        />

        @if(session('success'))
            <div class="mt-4 bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div class="mt-4 bg-blue-100 border-l-4 border-blue-500 text-blue-700 px-4 py-3 rounded">
                <i class="fas fa-info-circle mr-2"></i>{{ session('info') }}
            </div>
        @endif

        <!-- Appointments Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($appointments as $appointment)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div>{{ $appointment->appointment_date->format('M d, Y') }}</div>
                                    <div class="text-gray-500">{{ $appointment->appointment_date->format('H:i') }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ Str::limit($appointment->reason ?? 'General Checkup', 30) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        @if($appointment->status === 'Scheduled') bg-blue-100 text-blue-800
                                        @elseif($appointment->status === 'In Progress') bg-yellow-100 text-yellow-800
                                        @elseif($appointment->status === 'Completed') bg-green-100 text-green-800
                                        @elseif($appointment->status === 'Cancelled') bg-red-100 text-red-800
                                        @elseif($appointment->status === 'Pending Payment') bg-purple-100 text-purple-800
                                        @else bg-gray-100 text-gray-800 @endif">
                                        {{ $appointment->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                    @can('appointment.view')
                                    <a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600 hover:text-blue-900">
                                        View
                                    </a>
                                    @endcan
                                    @can('appointment.edit')
                                        @if($appointment->status !== 'Completed' && $appointment->status !== 'Cancelled')
                                            <a href="{{ route('appointments.edit', $appointment) }}" class="text-green-600 hover:text-green-900">
                                                Edit
                                            </a>
                                        @endif
                                    @endcan
                                    @can('appointment.pdf')
                                    <a href="{{ route('appointments.pdf', $appointment) }}" class="text-red-600 hover:text-red-900" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    @endcan

                                    @can('appointment.update_status')
                                        <form action="{{ route('appointments.status', $appointment) }}" method="POST" class="mt-3 flex items-center gap-2">
                                            @csrf
                                            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Status</label>
                                            <select name="status" class="px-2 py-1 text-xs border border-gray-300 rounded">
                                                @foreach($statusOptions as $value => $label)
                                                    <option value="{{ $value }}" @selected($appointment->status === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700">
                                                Update
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-calendar-times text-3xl mb-3 block opacity-50"></i>
                                    No appointments found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="p-6 border-t border-gray-200">
                {{ $appointments->appends($filters)->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
