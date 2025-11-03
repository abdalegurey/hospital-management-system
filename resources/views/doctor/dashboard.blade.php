@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-gray-900">Doctor Dashboard</h1>
                <p class="text-gray-600 mt-2">Welcome Dr. {{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</p>
            </div>
            @php
                $unreadCount = \App\Models\Notification::unreadCount(Auth::id());
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('notifications.index') }}" 
                   class="flex items-center bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg shadow-lg transition">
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
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-blue-800 mb-2">
                            <i class="fas fa-bell mr-2"></i>New Notifications ({{ $unreadNotifications->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($unreadNotifications as $notification)
                                <div class="bg-white p-3 rounded shadow-sm">
                                    <p class="text-sm text-gray-800">{{ $notification->message }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="ml-4 text-blue-600 hover:text-blue-800 font-medium">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        @endif

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Today's Appointments</p>
                        <p class="text-3xl font-bold text-blue-600">{{ $todayAppointments ?? 0 }}</p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-full">
                        <i class="fas fa-calendar text-blue-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Pending Appointments</p>
                        <p class="text-3xl font-bold text-orange-600">{{ $pendingAppointments ?? 0 }}</p>
                    </div>
                    <div class="bg-orange-100 p-3 rounded-full">
                        <i class="fas fa-hourglass-half text-orange-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Lab Requests (Month)</p>
                        <p class="text-3xl font-bold text-teal-600">{{ $labRequestStats['total_month'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ $labRequestStats['completed'] ?? 0 }} completed
                        </p>
                    </div>
                    <div class="bg-teal-100 p-3 rounded-full">
                        <i class="fas fa-flask text-teal-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Active Admissions</p>
                        <p class="text-3xl font-bold text-green-600">{{ $myAdmissions->where('status', '!=', 'Discharged')->count() ?? 0 }}</p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-hospital-user text-green-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Prescriptions</p>
                        <p class="text-3xl font-bold text-purple-600">{{ $myPrescriptions->count() ?? 0 }}</p>
                    </div>
                    <div class="bg-purple-100 p-3 rounded-full">
                        <i class="fas fa-prescription-bottle text-purple-600 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('appointments.index') }}" class="bg-blue-600 hover:bg-blue-700 text-white p-4 rounded-lg shadow transition text-center">
                <i class="fas fa-calendar text-2xl mb-2"></i>
                <p class="font-semibold">View Appointments</p>
            </a>
            
            <a href="{{ route('prescriptions.create') }}" class="bg-purple-600 hover:bg-purple-700 text-white p-4 rounded-lg shadow transition text-center">
                <i class="fas fa-prescription-bottle text-2xl mb-2"></i>
                <p class="font-semibold">Create Prescription</p>
            </a>
            
            <a href="{{ route('lab-requests.create') }}" class="bg-green-600 hover:bg-green-700 text-white p-4 rounded-lg shadow transition text-center">
                <i class="fas fa-flask text-2xl mb-2"></i>
                <p class="font-semibold">Request Lab Test</p>
            </a>
            
            <a href="{{ route('admissions.create') }}" class="bg-orange-600 hover:bg-orange-700 text-white p-4 rounded-lg shadow transition text-center">
                <i class="fas fa-hospital-user text-2xl mb-2"></i>
                <p class="font-semibold">Admit Patient</p>
            </a>

            <a href="{{ route('surgeries.create') }}" class="bg-red-600 hover:bg-red-700 text-white p-4 rounded-lg shadow transition text-center">
                <i class="fas fa-procedures text-2xl mb-2"></i>
                <p class="font-semibold">Schedule Surgery</p>
            </a>
        </div>

        <!-- Tabs Section -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200">
                <div class="flex space-x-8 px-6" role="tablist">
                    <button class="tab-button active py-4 px-2 border-b-2 border-blue-500 text-blue-600 font-medium" data-tab="appointments">
                        📅 Appointments
                    </button>
                    <button class="tab-button py-4 px-2 border-b-2 border-transparent text-gray-600 hover:text-gray-900" data-tab="prescriptions">
                        💊 Prescriptions
                    </button>
                    <button class="tab-button py-4 px-2 border-b-2 border-transparent text-gray-600 hover:text-gray-900" data-tab="labs">
                        🧪 Lab Tests
                    </button>
                    <button class="tab-button py-4 px-2 border-b-2 border-transparent text-gray-600 hover:text-gray-900" data-tab="lab-results">
                        ✅ Returned Lab Results
                    </button>
                    <button class="tab-button py-4 px-2 border-b-2 border-transparent text-gray-600 hover:text-gray-900" data-tab="admissions">
                        🏥 Admissions
                    </button>
                    <button class="tab-button py-4 px-2 border-b-2 border-transparent text-gray-600 hover:text-gray-900" data-tab="surgeries">
                        🔪 Surgeries
                    </button>
                </div>
            </div>

            <!-- Appointments Tab -->
            <div id="appointments" class="tab-content p-6 active">
                <h2 class="text-xl font-semibold mb-4">Today's Appointments</h2>
                @forelse($todayAppointmentsList ?? [] as $appointment)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</p>
                                <p class="text-sm text-gray-600">{{ $appointment->reason }}</p>
                                <p class="text-xs text-gray-500">{{ $appointment->appointment_date->format('h:i A') }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-medium
                                @if($appointment->status === 'Scheduled') bg-blue-100 text-blue-800
                                @elseif($appointment->status === 'Completed') bg-green-100 text-green-800
                                @elseif($appointment->status === 'Cancelled') bg-red-100 text-red-800
                                @else bg-yellow-100 text-yellow-800
                                @endif">
                                {{ $appointment->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No appointments today</p>
                @endforelse
            </div>

            <!-- Prescriptions Tab -->
            <div id="prescriptions" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Recent Prescriptions</h2>
                    <a href="{{ route('prescriptions.create') }}" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                        + New Prescription
                    </a>
                </div>
                @forelse($myPrescriptions ?? [] as $prescription)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</p>
                                <p class="text-sm text-gray-600">{{ $prescription->diagnosis }}</p>
                                <p class="text-xs text-gray-500">{{ $prescription->medicines->count() }} medicines - Created {{ $prescription->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="text-right">
                                <span class="px-3 py-1 rounded-full text-sm font-medium
                                    @if($prescription->status === 'Pending') bg-yellow-100 text-yellow-800
                                    @elseif($prescription->status === 'Dispensed') bg-green-100 text-green-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ $prescription->status }}
                                </span>
                                <a href="{{ route('prescriptions.show', $prescription) }}" class="block text-blue-600 text-sm mt-1 hover:underline">View</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No prescriptions yet</p>
                @endforelse
            </div>

            <!-- Lab Tests Tab -->
            <div id="labs" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Lab Test Requests</h2>
                    <a href="{{ route('lab-tests.create') }}" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                        + Request Test
                    </a>
                </div>
                @forelse($myLabTests ?? [] as $test)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $test->patient->first_name }} {{ $test->patient->last_name }}</p>
                                <p class="text-sm text-gray-600">{{ $test->test_name }}</p>
                                <p class="text-xs text-gray-500">Requested {{ optional($test->requested_at)->diffForHumans() }}
                                    @if($test->status === 'Completed') · Completed {{ optional($test->completed_at)->format('M d, Y H:i') }} by {{ $test->technicianUser->name ?? 'Lab' }} @endif
                                </p>
                                @if($test->results)
                                    <p class="text-xs text-gray-700 mt-1">Result: {{ Str::limit($test->results, 120) }}</p>
                                @endif
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-medium
                                @if($test->status === 'Requested') bg-yellow-100 text-yellow-800
                                @elseif($test->status === 'Completed') bg-green-100 text-green-800
                                @else bg-blue-100 text-blue-800
                                @endif">
                                {{ $test->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No lab tests requested</p>
                @endforelse
            </div>

            <!-- Returned Lab Results Tab -->
            <div id="lab-results" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Returned Lab Results</h2>
                </div>
                @forelse($returnedLabTests ?? [] as $labRequest)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="font-semibold text-gray-900">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</p>
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        Completed
                                    </span>
                                </div>
                                
                                <p class="text-sm text-gray-600 mb-2">
                                    <i class="fas fa-flask text-blue-500 mr-1"></i>
                                    {{ $labRequest->labResults->count() }} Test(s): 
                                    {{ $labRequest->labResults->pluck('test_name')->take(3)->implode(', ') }}
                                    @if($labRequest->labResults->count() > 3)
                                        <span class="text-gray-500">+{{ $labRequest->labResults->count() - 3 }} more</span>
                                    @endif
                                </p>
                                
                                <p class="text-xs text-gray-500">
                                    <i class="fas fa-calendar-check mr-1"></i>
                                    Completed {{ optional($labRequest->completed_at)->format('M d, Y h:i A') }}
                                </p>
                                
                                @if($labRequest->labResults->isNotEmpty())
                                    <div class="mt-2 space-y-1">
                                        @foreach($labRequest->labResults->take(2) as $result)
                                            <div class="text-xs bg-gray-50 p-2 rounded">
                                                <span class="font-medium text-gray-700">{{ $result->test_name }}:</span>
                                                <span class="text-gray-600">{{ Str::limit($result->result_value, 60) }}</span>
                                                @if($result->status)
                                                    <span class="ml-2 px-2 py-0.5 rounded text-xs font-bold
                                                        @if($result->status === 'Normal') bg-green-100 text-green-700
                                                        @elseif($result->status === 'Abnormal') bg-yellow-100 text-yellow-700
                                                        @elseif($result->status === 'Critical') bg-red-100 text-red-700
                                                        @endif">
                                                        {{ $result->status }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="text-right ml-4 space-y-2">
                                <a class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 text-sm inline-block w-full" 
                                   href="{{ route('lab-requests.show', $labRequest) }}">
                                    <i class="fas fa-eye mr-1"></i>View Full Results
                                </a>
                                <a class="block text-center bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 text-sm" 
                                   href="{{ route('lab-requests.results-pdf', $labRequest) }}" target="_blank">
                                    <i class="fas fa-file-pdf mr-1"></i>Download PDF
                                </a>
                                
                                <!-- Quick Actions Dropdown -->
                                <div class="relative inline-block w-full">
                                    <button onclick="toggleDropdown({{ $labRequest->id }})" 
                                            class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white px-4 py-2 rounded hover:from-purple-700 hover:to-indigo-700 text-sm font-medium shadow-lg">
                                        <i class="fas fa-stethoscope mr-1"></i>Take Action
                                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                                    </button>
                                    <div id="dropdown-{{ $labRequest->id }}" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl z-50 border border-gray-200">
                                        <div class="py-2">
                                            <a href="{{ route('prescriptions.create', ['patient_id' => $labRequest->patient_id, 'appointment_id' => $labRequest->appointment_id]) }}" 
                                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-purple-50 hover:text-purple-700">
                                                <i class="fas fa-prescription-bottle w-5 mr-2"></i>Write Prescription
                                            </a>
                                            <a href="{{ route('lab-requests.create', ['patient_id' => $labRequest->patient_id, 'appointment_id' => $labRequest->appointment_id]) }}" 
                                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700">
                                                <i class="fas fa-flask w-5 mr-2"></i>Request Lab Test
                                            </a>
                                            <a href="{{ route('surgeries.create', ['patient_id' => $labRequest->patient_id, 'appointment_id' => $labRequest->appointment_id]) }}" 
                                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700">
                                                <i class="fas fa-procedures w-5 mr-2"></i>Schedule Surgery
                                            </a>
                                            <a href="{{ route('admissions.create', ['patient_id' => $labRequest->patient_id, 'appointment_id' => $labRequest->appointment_id]) }}" 
                                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-orange-700">
                                                <i class="fas fa-hospital-user w-5 mr-2"></i>Admit Patient
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No returned results yet</p>
                @endforelse
            </div>

            <!-- Admissions Tab -->
            <div id="admissions" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Patient Admissions</h2>
                    <a href="{{ route('admissions.create') }}" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                        + Admit Patient
                    </a>
                </div>
                @forelse($myAdmissions ?? [] as $admission)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</p>
                                <p class="text-sm text-gray-600">{{ $admission->ward->name ?? 'N/A' }} - Bed {{ $admission->bed_number }}</p>
                                <p class="text-xs text-gray-500">Admitted {{ $admission->admission_date->diffForHumans() }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-medium
                                @if($admission->status === 'Admitted') bg-blue-100 text-blue-800
                                @elseif($admission->status === 'Discharged') bg-green-100 text-green-800
                                @else bg-yellow-100 text-yellow-800
                                @endif">
                                {{ $admission->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No active admissions</p>
                @endforelse
            </div>

            <!-- Surgeries Tab -->
            <div id="surgeries" class="tab-content p-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Surgery Schedules</h2>
                    <a href="{{ route('surgeries.create') }}" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                        + Schedule Surgery
                    </a>
                </div>
                @forelse($mySurgeries ?? [] as $surgery)
                    <div class="border border-gray-200 rounded-lg p-4 mb-3 hover:shadow-lg transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</p>
                                <p class="text-sm text-gray-600">{{ $surgery->surgery_type }}</p>
                                <p class="text-xs text-gray-500">Scheduled {{ $surgery->scheduled_date->format('M d, Y H:i') }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-medium
                                @if($surgery->status === 'Scheduled') bg-blue-100 text-blue-800
                                @elseif($surgery->status === 'Completed') bg-green-100 text-green-800
                                @elseif($surgery->status === 'In Progress') bg-orange-100 text-orange-800
                                @else bg-red-100 text-red-800
                                @endif">
                                {{ $surgery->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-8">No surgeries scheduled</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
// Tab switching
document.querySelectorAll('.tab-button').forEach(button => {
    button.addEventListener('click', function() {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.add('hidden');
        });
        
        // Remove active state from all buttons
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('active', 'border-b-2', 'border-blue-500', 'text-blue-600', 'font-medium');
            btn.classList.add('border-transparent', 'text-gray-600');
        });
        
        // Show selected tab
        const tabName = this.getAttribute('data-tab');
        document.getElementById(tabName).classList.remove('hidden');
        
        // Mark button as active
        this.classList.add('active', 'border-b-2', 'border-blue-500', 'text-blue-600', 'font-medium');
        this.classList.remove('border-transparent', 'text-gray-600');
    });
});

// Dropdown toggle for medical actions
function toggleDropdown(id) {
    const dropdown = document.getElementById('dropdown-' + id);
    // Close all other dropdowns
    document.querySelectorAll('[id^="dropdown-"]').forEach(d => {
        if (d.id !== 'dropdown-' + id) {
            d.classList.add('hidden');
        }
    });
    // Toggle current dropdown
    dropdown.classList.toggle('hidden');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('[onclick^="toggleDropdown"]') && !event.target.closest('[id^="dropdown-"]')) {
        document.querySelectorAll('[id^="dropdown-"]').forEach(d => {
            d.classList.add('hidden');
        });
    }
});
</script>

<style>
.tab-content {
    transition: opacity 0.3s ease;
}

.tab-content.hidden {
    display: none;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.Echo && {{ auth()->id() }}) {
        window.Echo.private('App.Models.User.' + {{ auth()->id() }})
            .listen('.lab-test.completed', () => {
                // Simple approach: refresh to fetch latest results list
                window.location.reload();
            });
    }
});
</script>
@endsection
