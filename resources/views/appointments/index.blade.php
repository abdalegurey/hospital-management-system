@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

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
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('appointments.index') }}" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, reason, daily 2, #2, Global Code..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- Department Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                    <select name="department_id" id="department_filter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Doctor Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Doctor</label>
                    <select name="doctor_id" id="doctor_filter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Doctors</option>
                        @foreach($doctors as $doctor)
                            @php
                                // Use department from doctor model
                                $department = $doctor->department;
                            @endphp
                            <option value="{{ $doctor->id }}" 
                                    data-department-id="{{ $doctor->department_id ?? '' }}"
                                    @selected(($filters['doctor_id'] ?? '') == $doctor->id)>
                                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                @if($department)
                                    ({{ $department->name }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') == $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Payment Status Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                    <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Payment Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') == 'Paid')>Paid</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') == 'Unpaid')>Unpaid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') == 'Partial')>Partial</option>
                        <option value="Free" @selected(($filters['payment_status'] ?? '') == 'Free')>Free</option>
                    </select>
                </div>

                <!-- Appointment Type Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                    <select name="appointment_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="new_appointment" @selected(($filters['appointment_type'] ?? '') == 'new_appointment')>New Appointments</option>
                        <option value="follow_up" @selected(($filters['appointment_type'] ?? '') == 'follow_up')>Follow-Ups</option>
                    </select>
                </div>

                <!-- Start Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- Action Buttons -->
                <div class="flex items-end gap-2 lg:col-span-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('appointments.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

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

        @if(session('error'))
            <div class="mt-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
        @endif

        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <!-- Appointments Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Daily #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Global Code</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Follow-Up</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Services</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Financial Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($appointments as $appointment)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $appointment->patient?->fullname ?? 'N/A' }} 
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $appointment->patient?->phone ?? 'N/A' }}
                                </td>
                                <!-- Appointment Type Badge -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($appointment->appointment_type === 'follow_up' || $appointment->is_follow_up)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <i class="fas fa-redo mr-1"></i> Follow-Up
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <i class="fas fa-calendar-plus mr-1"></i> New
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}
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
                                <!-- Follow-Up Information -->
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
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
                                                    Valid ({{ $followUpStatus['days_remaining'] }}d left)
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fas fa-times-circle mr-1"></i>
                                                    Expired ({{ abs($followUpStatus['days_remaining']) }}d ago)
                                                </span>
                                            @endif
                                            <div class="text-xs text-gray-500 mt-1">
                                                From: <span class="font-semibold text-blue-600">{{ $followUpStatus['action_type'] }}</span>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                Due: {{ $followUpStatus['follow_up_date']->format('M d, Y') }}
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">No follow-up</span>
                                    @endif
                                </td>
                                <!-- Services Provided -->
                                <td class="px-6 py-4 text-sm">
                                    @php
                                        // Count services for THIS SPECIFIC APPOINTMENT only
                                        $prescriptionsCount = \App\Models\Prescription::where('appointment_id', $appointment->id)->count();
                                        $labRequestsCount = \App\Models\LabRequest::where('appointment_id', $appointment->id)->count();
                                        $radiologyRequestsCount = \App\Models\RadiologyRequest::where('appointment_id', $appointment->id)->count();
                                        $surgeriesCount = \App\Models\Surgery::where('appointment_id', $appointment->id)->count();
                                        // Count ONLY admissions directly linked to this specific appointment
                                        $admissionsCount = \App\Models\Admission::where('appointment_id', $appointment->id)->count();
                                        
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
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $appointment->getPaymentStatusColor() }}">
                                        {{ $appointment->payment_status ?? 'Unpaid' }}
                                    </span>
                                    @if($appointment->payment_status === 'Partial')
                                        <div class="text-xs text-gray-500 mt-1">
                                            Paid: ${{ number_format($appointment->amount_paid ?? 0, 2) }} / 
                                            Total: ${{ number_format($appointment->consultation_fee ?? 0, 2) }}
                                        </div>
                                    @elseif($appointment->payment_status === 'Paid')
                                        <div class="text-xs text-gray-500 mt-1">
                                            ${{ number_format($appointment->amount_paid ?? $appointment->consultation_fee ?? 0, 2) }}
                                        </div>
                                    @elseif($appointment->payment_status === 'Unpaid' && $appointment->consultation_fee > 0)
                                        <div class="text-xs text-red-600 mt-1 font-semibold">
                                            Due: ${{ number_format($appointment->consultation_fee ?? 0, 2) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @if(in_array($appointment->payment_status, ['Paid', 'Partial']) && $appointment->financialAccount)
                                        <div class="font-medium text-gray-900">{{ $appointment->financialAccount->account_name }}</div>
                                        @if($appointment->financialAccount->account_number)
                                            <div class="text-xs text-gray-500">#{{ $appointment->financialAccount->account_number }}</div>
                                        @endif
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $appointment])
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="space-y-2">
                                        <div class="flex flex-wrap gap-2">
                                            @can('appointment.view')
                                            <a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600 hover:text-blue-900 text-xs">
                                                View
                                            </a>
                                            @endcan
                                            @can('appointment.edit')
                                                @if($appointment->status !== 'Completed' && $appointment->status !== 'Cancelled')
                                                    <a href="{{ route('appointments.edit', $appointment) }}" class="text-green-600 hover:text-green-900 text-xs">
                                                        Edit
                                                    </a>
                                                @endif
                                            @endcan
                                            @can('appointment.pdf')
                                            <a href="{{ route('appointments.pdf', $appointment) }}" class="text-red-600 hover:text-red-900 text-xs" title="Download PDF">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                            @endcan
                                        </div>

                                        <!-- Payment Form for Unpaid Appointments -->
                                        @if($appointment->payment_status === 'Unpaid')
                                            @can('is_receptionist')
                                            <div class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg space-y-2">
                                                <form action="{{ route('appointments.update-payment-status', $appointment) }}" method="POST" class="space-y-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="text-xs font-semibold text-yellow-800 mb-2">Update Payment Status</div>
                                                    <div class="flex gap-2 items-end">
                                                        <!-- <div class="flex-1">
                                                            <label class="text-xs text-gray-600 mb-1 block">Payment Status</label>
                                                            <select name="payment_status" class="w-full px-2 py-1 text-xs border border-gray-300 rounded" required>
                                                                <option value="Unpaid" @selected($appointment->payment_status === 'Unpaid')>Unpaid</option>
                                                                <option value="Paid" @selected($appointment->payment_status === 'Paid')>Paid</option>
                                                                <option value="Partial" @selected($appointment->payment_status === 'Partial')>Partial</option>
                                                                <option value="Free" @selected($appointment->payment_status === 'Free')>Free</option>
                                                            </select>
                                                        </div> -->
                                                        <!-- <button type="submit" class="px-3 py-1 bg-green-600 text-white text-xs font-semibold rounded hover:bg-green-700 whitespace-nowrap">
                                                            Update
                                                        </button> -->
                                                    </div>
                                                    @if($appointment->doctor)
                                                        <div class="text-xs text-gray-500 mt-1">
                                                            Doctor Fee: ${{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}
                                                        </div>
                                                    @endif
                                                </form>
                                                
                                                <!-- Print PDF Invoice Button -->
                                                <!-- <div class="mt-2 pt-2 border-t border-yellow-300">
                                                    <a href="{{ route('appointments.invoice-pdf', $appointment) }}" target="_blank"
                                                       class="inline-flex items-center justify-center w-full px-3 py-2 bg-red-600 text-white text-xs font-semibold rounded hover:bg-red-700 transition">
                                                        <i class="fas fa-file-pdf mr-2"></i>Print PDF Invoice
                                                    </a>
                                                </div> -->
                                            </div>
                                            @endcan
                                        @endif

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
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-8 text-center text-gray-500">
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const departmentFilter = document.getElementById('department_filter');
    const doctorFilter = document.getElementById('doctor_filter');
    
    // Get all doctors data from backend
    const doctorsByDepartment = @json($doctorsByDepartment ?? []);
    const allDoctors = @json($doctors ?? []);
    const selectedDoctorId = @json($filters['doctor_id'] ?? '');
    const selectedDepartmentId = @json($filters['department_id'] ?? '');
    
    // Store original doctor options
    const originalDoctorOptions = Array.from(doctorFilter.options);
    
    // Function to update doctor dropdown based on selected department
    function updateDoctorDropdown(selectedDeptId) {
        // Clear current options except "All Doctors"
        doctorFilter.innerHTML = '<option value="">All Doctors</option>';
        
        if (!selectedDeptId || selectedDeptId === '') {
            // If no department selected, show all doctors
            allDoctors.forEach(doctor => {
                const option = document.createElement('option');
                option.value = doctor.id;
                option.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name + 
                    (doctor.department ? ' (' + doctor.department.name + ')' : '');
                option.setAttribute('data-department-id', doctor.department_id || '');
                
                if (selectedDoctorId && selectedDoctorId == doctor.id) {
                    option.selected = true;
                }
                
                doctorFilter.appendChild(option);
            });
        } else {
            // Filter doctors by selected department
            const deptId = parseInt(selectedDeptId);
            const doctorsInDept = doctorsByDepartment[deptId] || [];
            
            if (doctorsInDept.length === 0) {
                // No doctors in this department
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No doctors in this department';
                option.disabled = true;
                doctorFilter.appendChild(option);
            } else {
                // Add doctors from selected department
                doctorsInDept.forEach(doctor => {
                    const option = document.createElement('option');
                    option.value = doctor.id;
                    option.textContent = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name;
                    option.setAttribute('data-department-id', doctor.department_id);
                    
                    if (selectedDoctorId && selectedDoctorId == doctor.id) {
                        option.selected = true;
                    }
                    
                    doctorFilter.appendChild(option);
                });
            }
        }
    }
    
    // Listen for department filter changes
    if (departmentFilter) {
        departmentFilter.addEventListener('change', function() {
            const selectedDeptId = this.value;
            updateDoctorDropdown(selectedDeptId);
        });
        
        // Initialize on page load if department is already selected
        if (selectedDepartmentId) {
            updateDoctorDropdown(selectedDepartmentId);
        }
    }
});
</script>
@endsection
