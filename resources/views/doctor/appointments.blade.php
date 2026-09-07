@extends('layouts.app')

@section('content')
<div class="py-6" x-data="{ loading:false }">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">My Appointments</h1>
            <div>
                <a href="{{ route('dashboard') }}" class="px-3 py-2 border rounded">Back</a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.appointments') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6" id="doctor-appointments-filter-form">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Quick Date</label>
                    <select name="date_range" class="w-full px-3 py-2 border rounded-md">
                        <option value="">All</option>
                        <option value="today" {{ ($filters['date_range'] ?? '')==='today' ? 'selected' : '' }}>Today</option>
                        <option value="week" {{ ($filters['date_range'] ?? '')==='week' ? 'selected' : '' }}>This Week</option>
                        <option value="month" {{ ($filters['date_range'] ?? '')==='month' ? 'selected' : '' }}>This Month</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                           class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                           class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border rounded-md">
                        <option value="">All</option>
                        @foreach($statusOptions as $v=>$l)
                            <option value="{{ $v }}" {{ ($filters['status'] ?? '')===$v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <div class="relative">
                        <input type="text" 
                               name="search" 
                               value="{{ $filters['search'] ?? '' }}" 
                               placeholder="Search by patient name, phone, email, or ID..." 
                               class="w-full px-10 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        @if($filters['search'] ?? false)
                            <a href="{{ route('doctor.appointments') }}" 
                               class="absolute right-3 top-3 text-gray-400 hover:text-gray-600"
                               title="Clear search">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-2 mt-4">
                <a href="{{ route('doctor.appointments') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
                <a href="{{ route('doctor.appointments.pdf', request()->query()) }}"
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition"
                   target="_blank" rel="noopener">
                    <i class="fas fa-file-pdf mr-1"></i>PDF
                </a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-1"></i>Apply
                </button>
            </div>
        </form>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Daily #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Global Code</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Follow-Up</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Services</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200" id="appointments-body">
                        @forelse($appointments as $appointment)
                            <tr class="hover:bg-gray-50" id="row-{{ $appointment->id }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $appointment->patient?->first_name ?? 'N/A' }} {{ $appointment->patient?->last_name ?? '' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div>{{ $appointment->appointment_date->format('M d, Y') }}</div>
                                    <div class="text-gray-500">{{ $appointment->appointment_date->format('H:i') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if($appointment->daily_appointment_number)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">
                                            #{{ $appointment->daily_appointment_number }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if($appointment->global_appointment_code)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800 font-mono">
                                            {{ $appointment->global_appointment_code }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $appointment->department?->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ Str::limit($appointment->reason ?? 'General Checkup', 30) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <form action="{{ route('appointments.status', $appointment) }}" method="POST" class="inline">
                                        @csrf
                                        <select name="status" class="px-2 py-1 border rounded text-xs" onchange="this.form.submit()">
                                            @foreach($statusOptions as $v=>$l)
                                                <option value="{{ $v }}" {{ $appointment->status===$v ? 'selected' : '' }}>{{ $l }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <!-- Follow-Up Information -->
                                <td class="px-6 py-4 text-sm">
                                    @php
                                        $followUpService = app(\App\Services\FollowUpService::class);
                                        $followUpStatus = $followUpService->getFollowUpStatusForAppointment($appointment);
                                    @endphp
                                    
                                    @if($followUpStatus['has_follow_up'])
                                        <div class="space-y-1">
                                            @if($followUpStatus['is_completed'] ?? false)
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                    <i class="fas fa-check-double mr-1"></i>
                                                    Completed
                                                </span>
                                            @elseif($followUpStatus['is_valid'])
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    <i class="fas fa-check-circle mr-1"></i>
                                                    Valid ({{ $followUpStatus['days_remaining'] }}d)
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fas fa-times-circle mr-1"></i>
                                                    Expired
                                                </span>
                                            @endif
                                            <div class="text-xs text-blue-600 font-semibold mt-1">
                                                {{ $followUpStatus['action_type'] }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                Due: {{ $followUpStatus['follow_up_date']->format('M d') }}
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">None</span>
                                    @endif
                                </td>
                                <!-- Services Provided -->
                                <td class="px-6 py-4 text-sm">
                                    @php
                                        $prescriptionsCount = (int) ($appointment->prescriptions_count ?? 0);
                                        $labRequestsCount = (int) ($appointment->lab_requests_count ?? 0);
                                        $radiologyRequestsCount = (int) ($appointment->radiology_requests_count ?? 0);
                                        $surgeriesCount = (int) ($appointment->surgeries_count ?? 0);
                                        $admissionsCount = (int) ($appointment->admissions_count ?? 0);
                                        $totalServices = $prescriptionsCount + $labRequestsCount + $radiologyRequestsCount + $surgeriesCount + $admissionsCount;
                                    @endphp
                                    
                                    @if($totalServices > 0)
                                        <div class="flex flex-wrap gap-1">
                                            @if($prescriptionsCount > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-indigo-100 text-indigo-800" title="Prescriptions">
                                                    <i class="fas fa-prescription-bottle mr-1"></i>{{ $prescriptionsCount }}
                                                </span>
                                            @endif
                                            @if($labRequestsCount > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-yellow-100 text-yellow-800" title="Lab Requests">
                                                    <i class="fas fa-flask mr-1"></i>{{ $labRequestsCount }}
                                                </span>
                                            @endif
                                            @if($radiologyRequestsCount > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-teal-100 text-teal-800" title="Radiology Requests">
                                                    <i class="fas fa-x-ray mr-1"></i>{{ $radiologyRequestsCount }}
                                                </span>
                                            @endif
                                            @if($surgeriesCount > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-red-100 text-red-800" title="Surgeries">
                                                    <i class="fas fa-procedures mr-1"></i>{{ $surgeriesCount }}
                                                </span>
                                            @endif
                                            @if($admissionsCount > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-green-100 text-green-800" title="Admissions">
                                                    <i class="fas fa-hospital-user mr-1"></i>{{ $admissionsCount }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">No services</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                    <a href="{{ route('appointments.show', $appointment) }}" class="text-indigo-600 hover:text-indigo-900">Start Consultation</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-8 text-center text-gray-500">No appointments found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-6 border-t border-gray-200">
                {{ $appointments->appends($filters)->links() }}
            </div>
        </div>

        <div class="hidden" id="template-row">
            <table><tbody><tr class="hover:bg-gray-50"><td class="px-6 py-4 whitespace-nowrap text-sm font-medium"></td><td class="px-6 py-4 whitespace-nowrap text-sm"></td><td class="px-6 py-4 whitespace-nowrap text-sm"></td><td class="px-6 py-4 text-sm text-gray-600"></td><td class="px-6 py-4 whitespace-nowrap text-sm"></td><td class="px-6 py-4 whitespace-nowrap text-sm space-x-2"></td></tr></tbody></table>
        </div>
    </div>
</div>

<script>
// Real-time: when a new appointment is scheduled for this doctor
document.addEventListener('DOMContentLoaded', function() {
    if (window.Echo && {{ auth()->id() }}) {
        window.Echo.private('App.Models.User.' + {{ auth()->id() }})
            .listen('.appointment.scheduled', (e) => {
                // Simple strategy: refresh to fetch latest list
                // Or append a new row quickly
                try {
                    const tbody = document.getElementById('appointments-body');
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-gray-50';
                    tr.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">${e.patient}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div>${new Date(e.appointment_date).toLocaleDateString()}</div>
                            <div class="text-gray-500">${new Date(e.appointment_date).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">${e.department ?? ''}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">${e.reason ?? 'General Checkup'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="px-2 py-1 border rounded text-xs">${e.status}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                            <a href="/appointments/${e.appointment_id}" class="text-indigo-600 hover:text-indigo-900">Start Consultation</a>
                        </td>`;
                    tbody.prepend(tr);
                } catch (err) {
                    window.location.reload();
                }
            });
    }
});
</script>
@endsection


