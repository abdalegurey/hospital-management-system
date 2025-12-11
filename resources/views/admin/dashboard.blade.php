@extends('layouts.app')

@section('content')
<div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Today's Patients -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-100 text-sm font-medium">Today's Patients</p>
                                <p class="text-3xl font-bold">{{ $todayPatients }}</p>
                            </div>
                            <i class="fas fa-user-injured text-4xl opacity-75"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Patients -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-100 text-sm font-medium">Total Patients</p>
                                <p class="text-3xl font-bold">{{ $totalPatients }}</p>
                            </div>
                            <i class="fas fa-users text-4xl opacity-75"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Doctors -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-100 text-sm font-medium">Total Doctors</p>
                                <p class="text-3xl font-bold">{{ $totalDoctors }}</p>
                            </div>
                            <i class="fas fa-user-doctor text-4xl opacity-75"></i>
                        </div>
                    </div>
                </div>

                <!-- Today's Appointments -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-gradient-to-r from-yellow-500 to-yellow-600 text-white rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-yellow-100 text-sm font-medium">Today's Appointments</p>
                                <p class="text-3xl font-bold">{{ $todayAppointments }}</p>
                            </div>
                            <i class="fas fa-calendar-check text-4xl opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Secondary Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Pending Prescriptions -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-prescription text-3xl text-orange-500"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Pending Prescriptions</dt>
                                    <dd class="text-2xl font-bold text-gray-900">{{ $pendingPrescriptions }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Medicines -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-pills text-3xl text-red-500"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Low Stock Medicines</dt>
                                    <dd class="text-2xl font-bold text-gray-900">{{ $lowStockMedicines }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Revenue -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-dollar-sign text-3xl text-green-500"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Monthly Revenue</dt>
                                    <dd class="text-2xl font-bold text-gray-900">${{ number_format($monthlyRevenue, 2) }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Radiology Statistics Section -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-2xl font-bold text-gray-900">☢️ Radiology Statistics</h2>
                    <a href="{{ route('dashboard.radiology-pdf') }}" target="_blank" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Generate PDF Report
                    </a>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg p-4">
                        <p class="text-blue-100 text-sm font-medium">Total Requests</p>
                        <p class="text-2xl font-bold">{{ $totalRadiologyRequests }}</p>
                    </div>
                    <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg p-4">
                        <p class="text-green-100 text-sm font-medium">Completed</p>
                        <p class="text-2xl font-bold">{{ $completedRadiologyRequests }}</p>
                    </div>
                    <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg p-4">
                        <p class="text-orange-100 text-sm font-medium">Pending Payments</p>
                        <p class="text-2xl font-bold">{{ $pendingRadiologyPayments }}</p>
                    </div>
                    <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg p-4">
                        <p class="text-purple-100 text-sm font-medium">Processing</p>
                        <p class="text-2xl font-bold">{{ $processingRadiologyRequests }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Total Results</p>
                        <p class="text-xl font-bold text-gray-900">{{ $totalRadiologyResults }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Final Results</p>
                        <p class="text-xl font-bold text-green-600">{{ $finalRadiologyResults }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Total Revenue</p>
                        <p class="text-xl font-bold text-green-600">${{ number_format($totalRadiologyRevenue, 2) }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Today's Revenue</p>
                        <p class="text-xl font-bold text-blue-600">${{ number_format($todayRadiologyRevenue, 2) }}</p>
                    </div>
                    <div class="bg-green-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Monthly Revenue</p>
                        <p class="text-xl font-bold text-green-600">${{ number_format($monthlyRadiologyRevenue, 2) }}</p>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Monthly Breakdown</p>
                        <a href="{{ route('radiology.payments.index') }}" class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                            View Details <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>

                <!-- Monthly Breakdown Table -->
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Monthly Breakdown (Last 12 Months)</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Month</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Requests</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Results</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($radiologyMonthlyBreakdown as $month)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $month['month'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">{{ $month['requests'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">{{ $month['results'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-green-600 font-semibold">${{ number_format($month['revenue'], 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Lab Revenue Statistics -->
            <div class="bg-gradient-to-r from-purple-500 to-blue-600 rounded-lg shadow-lg p-6 mb-8">
                <h3 class="text-white text-xl font-bold mb-4 flex items-center">
                    <i class="fas fa-flask mr-2"></i>Laboratory Revenue Statistics
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white bg-opacity-20 rounded-lg p-4">
                        <p class="text-white text-sm opacity-90">Total Lab Requests</p>
                        <p class="text-white text-3xl font-bold">{{ $totalLabRequests }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-4">
                        <p class="text-white text-sm opacity-90">Completed</p>
                        <p class="text-white text-3xl font-bold">{{ $completedLabRequests }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-4">
                        <p class="text-white text-sm opacity-90">Pending Payment</p>
                        <p class="text-white text-3xl font-bold">{{ $pendingLabPayments }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-4">
                        <p class="text-white text-sm opacity-90">Processing</p>
                        <p class="text-white text-3xl font-bold">{{ $processingLabRequests }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div class="bg-green-500 bg-opacity-30 rounded-lg p-4 border-2 border-white border-opacity-30">
                        <p class="text-white text-sm opacity-90">Today's Lab Revenue</p>
                        <p class="text-white text-3xl font-bold">${{ number_format($todayLabRevenue, 2) }}</p>
                    </div>
                    <div class="bg-green-500 bg-opacity-30 rounded-lg p-4 border-2 border-white border-opacity-30">
                        <p class="text-white text-sm opacity-90">Monthly Lab Revenue</p>
                        <p class="text-white text-3xl font-bold">${{ number_format($monthlyLabRevenue, 2) }}</p>
                    </div>
                    <div class="bg-green-500 bg-opacity-30 rounded-lg p-4 border-2 border-white border-opacity-30">
                        <p class="text-white text-sm opacity-90">Total Lab Revenue</p>
                        <p class="text-white text-3xl font-bold">${{ number_format($totalLabRevenue, 2) }}</p>
                    </div>
                </div>
            </div>

            <!-- Recent Appointments -->
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Recent Appointments</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($recentAppointments as $appointment)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $appointment->department->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $appointment->appointment_date->format('M d, Y H:i') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $appointment->status === 'Completed' ? 'bg-green-100 text-green-800' : 
                                           ($appointment->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : 
                                           ($appointment->status === 'Cancelled' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800')) }}">
                                        {{ $appointment->status }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No recent appointments</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
