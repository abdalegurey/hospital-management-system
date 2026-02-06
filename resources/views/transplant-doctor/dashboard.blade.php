@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">💇 Transplant Hair Doctor Dashboard</h1>
            <p class="text-gray-600 mt-1">Welcome, {{ Auth::user()->name }} - Your private dashboard</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Appointments</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['total_appointments'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Scheduled</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['scheduled_appointments'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">In Progress</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['in_progress_appointments'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Completed</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['completed_appointments'] }}</div>
            </div>
        </div>

        <!-- Quick Access -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <a href="{{ route('transplant-doctor.appointments') }}" class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">My Appointments</div>
                        <div class="text-2xl font-bold mt-2">{{ $stats['total_appointments'] }}</div>
                    </div>
                    <i class="fas fa-calendar text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('transplant-doctor.patients') }}" class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">My Patients</div>
                        <div class="text-2xl font-bold mt-2">{{ $stats['total_patients'] }}</div>
                    </div>
                    <i class="fas fa-users text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('transplant-doctor.service-records') }}" class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Service Records</div>
                        <div class="text-2xl font-bold mt-2">{{ $stats['total_service_records'] }}</div>
                    </div>
                    <i class="fas fa-procedures text-4xl opacity-75"></i>
                </div>
            </a>
        </div>

        <!-- Recent Appointments -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold">Recent Appointments</h2>
                <a href="{{ route('transplant-doctor.appointments') }}" class="text-blue-600 hover:text-blue-800">View All →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Daily No</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($appointments as $appointment)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</div>
                            </td>
                            <td class="px-6 py-4">
                                {{ $appointment->appointment_date->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-6 py-4">
                                @if(!empty($appointment->daily_number))
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                        {{ $appointment->daily_number }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                    @if($appointment->status === 'scheduled') bg-yellow-100 text-yellow-800
                                    @elseif($appointment->status === 'in_progress') bg-blue-100 text-blue-800
                                    @elseif($appointment->status === 'completed') bg-green-100 text-green-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('transplant-appointments.show', $appointment) }}" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-calendar-times text-4xl mb-4"></i>
                                <p>No appointments found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection


