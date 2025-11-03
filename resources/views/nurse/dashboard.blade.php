@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold mb-6">Ward Management Dashboard</h1>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Beds</div>
                <div class="text-3xl font-bold text-blue-600">{{ $totalBeds }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Occupied Beds</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $occupiedBeds }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Available Beds</div>
                <div class="text-3xl font-bold text-green-600">{{ $availableBeds }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Active Wards</div>
                <div class="text-3xl font-bold text-purple-600">{{ $activeWards }} / {{ $totalWards }}</div>
            </div>
        </div>

        <!-- Occupancy Progress -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-bold mb-4">Bed Occupancy</h3>
            <div class="w-full bg-gray-200 rounded-full h-8">
                <div class="bg-blue-600 h-8 rounded-full flex items-center justify-center text-white font-bold"
                     style="width: {{ $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100) : 0 }}%">
                    {{ $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100) : 0 }}%
                </div>
            </div>
            <p class="text-sm text-gray-600 mt-2">{{ $occupiedBeds }} of {{ $totalBeds }} beds occupied</p>
        </div>

        <!-- Admitted Patients -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 p-6 flex justify-between items-center">
                <h2 class="text-xl font-bold">Admitted Patients</h2>
                <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-900">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ward</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bed</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Admission Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($admittedPatients as $admission)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    Dr. {{ $admission->doctor->first_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $admission->ward->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $admission->bed_number ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $admission->admission_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        @if($admission->status === 'Under Observation') bg-yellow-100 text-yellow-800
                                        @elseif($admission->status === 'Recovering') bg-blue-100 text-blue-800
                                        @elseif($admission->status === 'Ready for Discharge') bg-green-100 text-green-800
                                        @else bg-gray-100 text-gray-800 @endif">
                                        {{ $admission->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="{{ route('admissions.edit', $admission) }}" class="text-blue-600 hover:text-blue-900">Update</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">No admitted patients</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

















