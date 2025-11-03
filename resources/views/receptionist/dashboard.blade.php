@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">📋 Receptionist Dashboard</h1>
            @php
                $unreadCount = \App\Models\Notification::unreadCount(Auth::id());
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('notifications.index') }}" 
                   class="flex items-center bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-3 rounded-lg shadow-lg transition">
                    <i class="fas fa-bell mr-2 text-xl"></i>
                    <span class="font-bold">{{ $unreadCount }} New Notification{{ $unreadCount > 1 ? 's' : '' }}</span>
                </a>
            @endif
        </div>
        
        <!-- Notification Alerts -->
        @php
            $unreadNotifications = \App\Models\Notification::where('user_id', Auth::id())
                ->where('status', 'unread')
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();
        @endphp
        
        @if($unreadNotifications->count() > 0)
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-yellow-800 mb-2">
                            <i class="fas fa-bell mr-2"></i>New Lab Payment Requests ({{ $unreadNotifications->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($unreadNotifications as $notification)
                                <div class="bg-white p-3 rounded shadow-sm">
                                    <p class="text-sm text-gray-800">{{ $notification->message }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                    @if($notification->data && isset($notification->data['lab_request_id']))
                                        <a href="{{ route('lab-requests.show', $notification->data['lab_request_id']) }}" 
                                           class="text-xs text-blue-600 hover:text-blue-800 font-medium mt-1 inline-block">
                                            <i class="fas fa-arrow-right mr-1"></i>Process Payment
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="ml-4 text-yellow-600 hover:text-yellow-800 font-medium">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        @endif
        
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <a href="{{ route('patients.index') }}" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-user-injured text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Manage Patients</h3>
                <p class="text-sm opacity-90 mt-1">Create, Edit, View, Delete</p>
            </a>
            <a href="{{ route('appointments.index') }}" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-calendar-check text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Appointments</h3>
                <p class="text-sm opacity-90 mt-1">Schedule & Manage</p>
            </a>
            <a href="{{ route('lab-requests.index') }}" class="bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-flask text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Lab Payments</h3>
                <p class="text-sm opacity-90 mt-1">Process Lab Test Payments</p>
            </a>
            <a href="{{ route('patients.create') }}" class="bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-plus-circle text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">New Patient</h3>
                <p class="text-sm opacity-90 mt-1">Register New Patient</p>
            </a>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Today's Patients</p>
                        <p class="text-4xl font-bold text-blue-600 mt-2">{{ $todayPatients }}</p>
                    </div>
                    <i class="fas fa-users text-5xl text-blue-200"></i>
                </div>
            </div>
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Today's Appointments</p>
                        <p class="text-4xl font-bold text-green-600 mt-2">{{ $todayAppointments }}</p>
                    </div>
                    <i class="fas fa-calendar-day text-5xl text-green-200"></i>
                </div>
            </div>
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Pending Lab Payments</p>
                        <p class="text-4xl font-bold text-yellow-600 mt-2">{{ $pendingLabPayments ?? 0 }}</p>
                    </div>
                    <i class="fas fa-clock text-5xl text-yellow-200"></i>
                </div>
            </div>
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Today's Lab Revenue</p>
                        <p class="text-3xl font-bold text-purple-600 mt-2">${{ number_format($todayLabRevenue ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-dollar-sign text-5xl text-purple-200"></i>
                </div>
            </div>
        </div>
        
        <!-- Monthly Revenue Filter & Summary -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-900">📊 Monthly Revenue Summary</h2>
                
                <!-- Month Filter Form -->
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div>
                        <select name="month" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <select name="year" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                            @for($y = 2023; $y <= \Carbon\Carbon::now()->year + 1; $y++)
                                <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                        <i class="fas fa-search mr-2"></i>View
                    </button>
                </form>
            </div>

            <!-- Revenue Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Patient Income -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm font-medium">💼 Patient Income</p>
                            <p class="text-4xl font-bold mt-2">₹{{ number_format($monthlyPatientRevenue, 2) }}</p>
                            <p class="text-xs mt-2 text-purple-200">
                                <i class="fas fa-user mr-1"></i>{{ $monthlyPatientCount }} paying patients
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-user-md text-3xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Lab Income -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-100 text-sm font-medium">🔬 Lab Test Income</p>
                            <p class="text-4xl font-bold mt-2">₹{{ number_format($monthlyLabRevenue, 2) }}</p>
                            <p class="text-xs mt-2 text-orange-200">
                                <i class="fas fa-flask mr-1"></i>{{ $monthlyLabCount }} paid tests
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-vial text-3xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Revenue -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm font-medium">💰 Total Revenue</p>
                            <p class="text-4xl font-bold mt-2">₹{{ number_format($monthlyTotalRevenue, 2) }}</p>
                            @if($revenueGrowth != 0)
                                <p class="text-xs mt-2 {{ $revenueGrowth > 0 ? 'text-green-200' : 'text-red-200' }}">
                                    <i class="fas fa-{{ $revenueGrowth > 0 ? 'arrow-up' : 'arrow-down' }} mr-1"></i>
                                    {{ abs($revenueGrowth) }}% vs previous month
                                </p>
                            @else
                                <p class="text-xs mt-2 text-green-200">No previous data</p>
                            @endif
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-money-bill-wave text-3xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Breakdown Text -->
            <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                <h3 class="text-lg font-bold text-blue-900 mb-2">
                    {{ \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->format('F Y') }} Revenue Summary
                </h3>
                <div class="text-sm text-blue-800 space-y-1">
                    <p><strong>Patient Income:</strong> ₹{{ number_format($monthlyPatientRevenue, 2) }} ({{ $monthlyPatientCount }} patients)</p>
                    <p><strong>Lab Income:</strong> ₹{{ number_format($monthlyLabRevenue, 2) }} ({{ $monthlyLabCount }} tests)</p>
                    <hr class="my-2 border-blue-300">
                    <p class="text-lg font-bold"><strong>Total Revenue:</strong> ₹{{ number_format($monthlyTotalRevenue, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Pending Appointments -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Pending Appointments</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($pendingAppointments as $appointment)
                        <tr>
                            <td class="px-6 py-4 text-sm">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</td>
                            <td class="px-6 py-4 text-sm">Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}</td>
                            <td class="px-6 py-4 text-sm">{{ $appointment->appointment_date->format('M d, Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="px-6 py-4 text-center">No pending appointments</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
