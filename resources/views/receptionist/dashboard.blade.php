@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">📋 Receptionist Dashboard</h1>
            @php
                // Direct query for receptionist notifications (bypass forRole to ensure it works)
                $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
                    ->where('is_read', false)
                    ->whereIn('type', [
                        \App\Models\Notification::TYPE_LAB_REQUEST_CREATED,
                        \App\Models\Notification::TYPE_SURGERY_PAYMENT,
                        \App\Models\Notification::TYPE_PAYMENT,
                    ])
                    ->count();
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
            // Only show lab request payment and surgery payment notifications for receptionists
            // Direct query to ensure surgery_payment notifications are included
            $unreadNotifications = \App\Models\Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->whereIn('type', [
                    \App\Models\Notification::TYPE_LAB_REQUEST_CREATED,
                    \App\Models\Notification::TYPE_SURGERY_PAYMENT,
                    \App\Models\Notification::TYPE_PAYMENT,
                ])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
        @endphp
        
        @if($unreadNotifications->count() > 0)
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-yellow-800 mb-3">
                            <i class="fas fa-bell mr-2"></i>New Payment Requests ({{ $unreadNotifications->count() }})
                        </h3>
                        <div class="space-y-3">
                            @foreach($unreadNotifications as $notification)
                                <div class="bg-white p-4 rounded-lg shadow-sm border-l-4 {{ $notification->type === 'lab_request_created' ? 'border-purple-400' : 'border-red-400' }} hover:shadow-md transition">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                @if($notification->type === 'lab_request_created')
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                                        <i class="fas fa-flask mr-1"></i>Lab Request
                                                    </span>
                                                @elseif($notification->type === 'surgery_payment')
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                        <i class="fas fa-stethoscope mr-1"></i>Surgery Payment
                                                    </span>
                                                @endif
                                                @if($notification->priority === 'high' || $notification->priority === 'urgent')
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                        <i class="fas fa-exclamation-circle"></i> {{ ucfirst($notification->priority) }}
                                                    </span>
                                                @endif
                                            </div>
                                            <h4 class="font-bold text-gray-900 mb-1">{{ $notification->title }}</h4>
                                            <p class="text-sm text-gray-700 mb-2">{{ $notification->message }}</p>
                                            <div class="flex items-center gap-4 text-xs text-gray-500">
                                                <span><i class="far fa-clock mr-1"></i>{{ $notification->created_at->diffForHumans() }}</span>
                                                @if($notification->data && isset($notification->data['patient_name']))
                                                    <span><i class="fas fa-user mr-1"></i>{{ $notification->data['patient_name'] }}</span>
                                                @endif
                                                @if($notification->data && isset($notification->data['total_amount']))
                                                    <span><i class="fas fa-dollar-sign mr-1"></i>${{ number_format($notification->data['total_amount'], 2) }}</span>
                                                @elseif($notification->data && isset($notification->data['amount']))
                                                    <span><i class="fas fa-dollar-sign mr-1"></i>${{ number_format($notification->data['amount'], 2) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="ml-4 flex flex-col gap-2">
                                            @if($notification->data && isset($notification->data['lab_request_id']))
                                                <a href="{{ route('lab-requests.show', $notification->data['lab_request_id']) }}" 
                                                   class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-bold py-2 px-4 rounded transition">
                                                    <i class="fas fa-arrow-right mr-1"></i>Process Payment
                                                </a>
                                            @elseif($notification->data && isset($notification->data['surgery_id']))
                                                <a href="{{ route('surgery-payments.show', $notification->data['surgery_id']) }}" 
                                                   class="bg-red-600 hover:bg-red-700 text-white text-sm font-bold py-2 px-4 rounded transition">
                                                    <i class="fas fa-arrow-right mr-1"></i>Process Payment
                                                </a>
                                            @elseif($notification->action_url)
                                                <a href="{{ $notification->action_url }}" 
                                                   class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded transition">
                                                    <i class="fas fa-arrow-right mr-1"></i>View
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="ml-4 text-yellow-600 hover:text-yellow-800 font-medium whitespace-nowrap">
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
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-pink-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Pending Surgery Payments</p>
                        <p class="text-4xl font-bold text-pink-600 mt-2">{{ $pendingSurgeryPayments ?? 0 }}</p>
                    </div>
                    <i class="fas fa-procedures text-5xl text-pink-200"></i>
                </div>
            </div>
        </div>
        
        <!-- Additional Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Today's Surgery Revenue</p>
                        <p class="text-3xl font-bold text-blue-600 mt-2">${{ number_format($todaySurgeryRevenue ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-hospital text-5xl text-blue-200"></i>
                </div>
            </div>
        </div>
        
        <!-- Revenue Filter & Summary -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">📊 Revenue Summary</h2>
                
                <!-- Filters Form -->
                <form method="GET" action="{{ route('dashboard') }}" class="bg-gray-50 p-4 rounded-lg space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <!-- Date Range Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date Range</label>
                            <select name="date_range" id="date_range" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500" onchange="toggleCustomDates()">
                                <option value="daily" {{ ($dateRange ?? 'monthly') === 'daily' ? 'selected' : '' }}>Today</option>
                                <option value="monthly" {{ ($dateRange ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="yearly" {{ ($dateRange ?? 'monthly') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                                <option value="custom" {{ ($dateRange ?? 'monthly') === 'custom' ? 'selected' : '' }}>Custom Range</option>
                            </select>
                        </div>
                        
                        <!-- Month (shown when monthly selected) -->
                        <div id="month_filter" style="display: {{ ($dateRange ?? 'monthly') === 'monthly' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                            <select name="month" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ ($selectedMonth ?? now()->month) == $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        
                        <!-- Year -->
                        <div id="year_filter" style="display: {{ in_array($dateRange ?? 'monthly', ['monthly', 'yearly']) ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                            <select name="year" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                                @for($y = 2023; $y <= \Carbon\Carbon::now()->year + 1; $y++)
                                    <option value="{{ $y }}" {{ ($selectedYear ?? now()->year) == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        
                        <!-- Custom Date Range (shown when custom selected) -->
                        <div id="custom_dates" style="display: {{ ($dateRange ?? 'monthly') === 'custom' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                            <input type="date" name="start_date" value="{{ $startDate ?? '' }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div id="custom_dates_end" style="display: {{ ($dateRange ?? 'monthly') === 'custom' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ $endDate ?? '' }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <!-- Status Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Filter By</label>
                            <select name="status_filter" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                                <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Sources</option>
                                <option value="patient" {{ ($statusFilter ?? 'all') === 'patient' ? 'selected' : '' }}>Patient Income</option>
                                <option value="lab" {{ ($statusFilter ?? 'all') === 'lab' ? 'selected' : '' }}>Lab Request</option>
                                <option value="surgery" {{ ($statusFilter ?? 'all') === 'surgery' ? 'selected' : '' }}>Surgery Payment</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex gap-2">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                            <i class="fas fa-search mr-2"></i>Apply Filters
                        </button>
                        <a href="{{ route('dashboard') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Revenue Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Patient Income -->
                @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'patient')
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm font-medium">💼 Patient Income</p>
                            <p class="text-4xl font-bold mt-2">${{ number_format($monthlyPatientRevenue ?? 0, 2) }}</p>
                            <p class="text-xs mt-2 text-purple-200">
                                <i class="fas fa-user mr-1"></i>{{ $monthlyPatientCount ?? 0 }} consultations
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-user-md text-3xl"></i>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Lab Income -->
                @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'lab')
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-100 text-sm font-medium">🔬 Lab Test Income</p>
                            <p class="text-4xl font-bold mt-2">${{ number_format($monthlyLabRevenue ?? 0, 2) }}</p>
                            <p class="text-xs mt-2 text-orange-200">
                                <i class="fas fa-flask mr-1"></i>{{ $monthlyLabCount ?? 0 }} paid tests
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-vial text-3xl"></i>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Surgery Income -->
                @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'surgery')
                <div class="bg-gradient-to-br from-pink-500 to-pink-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-pink-100 text-sm font-medium">🩺 Surgery Income</p>
                            <p class="text-4xl font-bold mt-2">${{ number_format($monthlySurgeryRevenue ?? 0, 2) }}</p>
                            <p class="text-xs mt-2 text-pink-200">
                                <i class="fas fa-procedures mr-1"></i>{{ $monthlySurgeryCount ?? 0 }} surgeries paid
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-hospital text-3xl"></i>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Total Revenue -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm font-medium">💰 Total Revenue</p>
                            <p class="text-4xl font-bold mt-2">${{ number_format($monthlyTotalRevenue ?? 0, 2) }}</p>
                            @if(($revenueGrowth ?? 0) != 0)
                                <p class="text-xs mt-2 {{ ($revenueGrowth ?? 0) > 0 ? 'text-green-200' : 'text-red-200' }}">
                                    <i class="fas fa-{{ ($revenueGrowth ?? 0) > 0 ? 'arrow-up' : 'arrow-down' }} mr-1"></i>
                                    {{ abs($revenueGrowth ?? 0) }}% vs previous period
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
                    @php
                        $periodLabel = 'Revenue Summary';
                        if(($dateRange ?? 'monthly') === 'daily') {
                            $periodLabel = today()->format('F d, Y') . ' Revenue Summary';
                        } elseif(($dateRange ?? 'monthly') === 'monthly') {
                            $periodLabel = \Carbon\Carbon::create($selectedYear ?? now()->year, $selectedMonth ?? now()->month, 1)->format('F Y') . ' Revenue Summary';
                        } elseif(($dateRange ?? 'monthly') === 'yearly') {
                            $periodLabel = ($selectedYear ?? now()->year) . ' Revenue Summary';
                        } else {
                            $periodLabel = 'Custom Period Revenue Summary';
                        }
                    @endphp
                    {{ $periodLabel }}
                </h3>
                <div class="text-sm text-blue-800 space-y-1">
                    @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'patient')
                    <p><strong>Patient Income:</strong> ${{ number_format($monthlyPatientRevenue ?? 0, 2) }} ({{ $monthlyPatientCount ?? 0 }} appointments)</p>
                    @endif
                    @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'lab')
                    <p><strong>Lab Income:</strong> ${{ number_format($monthlyLabRevenue ?? 0, 2) }} ({{ $monthlyLabCount ?? 0 }} tests)</p>
                    @endif
                    @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'surgery')
                    <p><strong>Surgery Income:</strong> ${{ number_format($monthlySurgeryRevenue ?? 0, 2) }} ({{ $monthlySurgeryCount ?? 0 }} surgeries)</p>
                    @endif
                    <hr class="my-2 border-blue-300">
                    <p class="text-lg font-bold"><strong>Total Revenue:</strong> ${{ number_format($monthlyTotalRevenue ?? 0, 2) }}</p>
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

<script>
    function toggleCustomDates() {
        const dateRange = document.getElementById('date_range').value;
        const monthFilter = document.getElementById('month_filter');
        const yearFilter = document.getElementById('year_filter');
        const customDates = document.getElementById('custom_dates');
        const customDatesEnd = document.getElementById('custom_dates_end');
        
        if (dateRange === 'custom') {
            monthFilter.style.display = 'none';
            yearFilter.style.display = 'none';
            customDates.style.display = 'block';
            customDatesEnd.style.display = 'block';
        } else if (dateRange === 'yearly') {
            monthFilter.style.display = 'none';
            yearFilter.style.display = 'block';
            customDates.style.display = 'none';
            customDatesEnd.style.display = 'none';
        } else if (dateRange === 'monthly') {
            monthFilter.style.display = 'block';
            yearFilter.style.display = 'block';
            customDates.style.display = 'none';
            customDatesEnd.style.display = 'none';
        } else {
            monthFilter.style.display = 'none';
            yearFilter.style.display = 'none';
            customDates.style.display = 'none';
            customDatesEnd.style.display = 'none';
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        toggleCustomDates();
    });
</script>
@endsection
