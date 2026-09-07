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
            <div>
                <h1 class="text-3xl font-bold">🔬 Lab Requests</h1>
                <p class="text-gray-600 mt-1">
                    @if(auth()->user()->role === 'Doctor')
                        Your lab test requests
                    @elseif(auth()->user()->role === 'Receptionist')
                        Pending payment requests
                    @elseif(auth()->user()->role === 'Lab Technician')
                        Paid requests ready for processing
                    @else
                        All lab test requests
                    @endif
                </p>
            </div>
            <div class="flex gap-3">
                @if(in_array(auth()->user()->role, ['Doctor', 'Admin', 'Receptionist']))
                    <a href="{{ route('lab-requests.create') }}" 
                       class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-medium shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Create Lab Request
                    </a>
                @endif
                @if(in_array(auth()->user()->role, ['Admin', 'Receptionist', 'Accountant']))
                    <a href="{{ route('lab-test-payments.history') }}" 
                       class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-medium shadow-lg">
                        <i class="fas fa-history mr-2"></i>Payment History
                    </a>
                @endif
            </div>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
        @endif

        @if(session('info'))
            <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-info-circle mr-2"></i>{{ session('info') }}
            </div>
        @endif

        @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']))
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-lg">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-green-500 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800">Lab Technician View - Ready for Processing</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>You are viewing <strong>ONLY approved requests</strong> that are ready for processing:</p>
                            <ul class="list-disc list-inside mt-1 space-y-1">
                                <li><strong>✔ Paid:</strong> Fully Paid – Proceed</li>
                                <li><strong>✔ Partial:</strong> Partial Paid – Balance shown – Proceed</li>
                                <li><strong>✔ Unpaid Allowed (Debt Approved):</strong> Approved Unpaid – Allowed by Receptionist – Proceed</li>
                            </ul>
                            <p class="mt-2 font-semibold text-red-700">❌ Regular "Unpaid" requests (without approval) are NOT visible to you and should NOT be processed.</p>
                            <p class="mt-1">All requests shown here are ready for processing. You can perform the tests and submit results.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('lab-requests.index') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-7 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search Patient</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @foreach(($statusOptions ?? []) as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Payment Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') === 'Unpaid')>Unpaid</option>
                        <option value="Unpaid Allowed" @selected(($filters['payment_status'] ?? '') === 'Unpaid Allowed')>Unpaid Allowed (Debt Approved)</option>
                        <option value="Pending Payment" @selected(($filters['payment_status'] ?? '') === 'Pending Payment')>Pending Payment</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Source</label>
                    <select name="source" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Sources</option>
                        <option value="appointment" @selected(($filters['source'] ?? '') === 'appointment')>Appointment</option>
                        <option value="walk-in" @selected(($filters['source'] ?? '') === 'walk-in')>Walk-in</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Created By</label>
                    <select name="created_by" id="created_by" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="doctor" @selected(($filters['created_by'] ?? '') === 'doctor')>Doctor</option>
                        <option value="receptionist" @selected(($filters['created_by'] ?? '') === 'receptionist')>Receptionist</option>
                    </select>
                </div>
                <div style="position: relative;">
                    <div id="doctor_filter_container" style="display: {{ ($filters['created_by'] ?? '') === 'doctor' ? 'block' : 'none' }};">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Doctor</label>
                        <select name="doctor_id" id="doctor_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">All Doctors</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(($filters['doctor_id'] ?? '') == $doctor->id)>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="receptionist_filter_container" style="display: {{ ($filters['created_by'] ?? '') === 'receptionist' ? 'block' : 'none' }};">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Receptionist</label>
                        <select name="receptionist_id" id="receptionist_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">All Receptionists</option>
                            @foreach($receptionists as $receptionist)
                                <option value="{{ $receptionist->id }}" @selected(($filters['receptionist_id'] ?? '') == $receptionist->id)>
                                    {{ $receptionist->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 shadow">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('lab-requests.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">
                        <i class="fas fa-redo mr-2"></i>Reset / Show All
                    </a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <!-- Manual journal entry invoices (on account) -->
        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-600 to-blue-700">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Patient</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Source / Created By</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Receptionist</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Tests</th>
                            @if(!in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']))
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Total</th>
                            @endif
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Requested</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Journal Entry</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($requests as $request)
                            @php
                                $rowBgClass = '';
                                if ($request->payment_status === 'Unpaid Allowed') {
                                    $rowBgClass = 'bg-purple-50';
                                } elseif ($request->payment_status === 'Partial') {
                                    $rowBgClass = 'bg-orange-50';
                                } elseif ($request->payment_status === 'Unpaid' || $request->payment_status === 'Pending Payment') {
                                    $rowBgClass = 'bg-red-50';
                                }
                            @endphp
                            <tr class="hover:bg-blue-50 transition {{ $rowBgClass }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold">
                                    #{{ $request->id }}
                                    @if($request->payment_status === 'Unpaid Allowed' && $request->approved_unpaid)
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded text-xs font-bold bg-purple-600 text-white">
                                                <i class="fas fa-check"></i> APPROVED
                                            </span>
                                        </div>
                                    @elseif($request->payment_status === 'Partial')
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded text-xs font-bold bg-orange-600 text-white">
                                                <i class="fas fa-exclamation"></i> PARTIAL
                                            </span>
                                        </div>
                                    @elseif($request->payment_status === 'Unpaid')
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded text-xs font-bold bg-red-600 text-white">
                                                <i class="fas fa-times"></i> NOT APPROVED
                                            </span>
                                        </div>
                                    @elseif($request->payment_status === 'Pending Payment')
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded text-xs font-bold bg-red-600 text-white">
                                                <i class="fas fa-times"></i> UNPAID
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-gray-900">{{ $request->patient?->first_name ?? 'N/A' }} {{ $request->patient?->last_name ?? '' }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $request->patient_id ?? 'N/A' }}</div>
                                    @if($request->patient?->phone)
                                        <div class="text-xs text-blue-600 mt-1">
                                            <i class="fas fa-phone mr-1"></i>{{ $request->patient->phone }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    {{-- Display source and doctor/receptionist info --}}
                                    @if($request->appointment_id)
                                        {{-- From Appointment --}}
                                        <div class="font-semibold text-gray-900">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <i class="fas fa-calendar-check mr-1"></i>Appointment
                                            </span>
                                        </div>
                                        @if($request->doctor_id && $request->doctor)
                                            <div class="text-xs text-gray-600 mt-1">Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}</div>
                                        @elseif($request->doctor_id && $request->doctor_name)
                                            <div class="text-xs text-gray-600 mt-1">Dr. {{ $request->doctor_name }}</div>
                                        @endif
                                    @elseif($request->receptionist_id)
                                        {{-- Walk-in (Receptionist) --}}
                                        <div class="font-semibold text-gray-900">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <i class="fas fa-walking mr-1"></i>Walk-in
                                            </span>
                                        </div>
                                        @if($request->receptionist)
                                            <div class="text-xs text-gray-600 mt-1">{{ $request->receptionist->name }}</div>
                                        @elseif($request->receptionist_name)
                                            <div class="text-xs text-gray-600 mt-1">{{ $request->receptionist_name }}</div>
                                        @endif
                                    @elseif($request->doctor_id)
                                        {{-- Doctor without appointment --}}
                                        <div class="font-semibold text-gray-900">Dr. {{ $request->doctor->first_name ?? $request->doctor_name ?? 'N/A' }} {{ $request->doctor->last_name ?? '' }}</div>
                                        <div class="text-xs text-gray-500">{{ $request->doctor->specialization ?? 'Doctor' }}</div>
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    {{-- Display receptionist name if receptionist_id is not null --}}
                                    @if($request->receptionist_id && $request->receptionist)
                                        <div class="font-semibold text-gray-900">{{ $request->receptionist->name }}</div>
                                    @elseif($request->receptionist_id && $request->receptionist_name)
                                        <div class="font-semibold text-gray-900">{{ $request->receptionist_name }}</div>
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @php
                                        $testNames = $request->tests->pluck('test_name')->take(2)->implode(', ');
                                    @endphp
                                    <span class="font-medium text-gray-800">{{ $testNames ?: $request->custom_test_name }}</span>
                                    @if($request->tests->count() > 2)
                                        <span class="block text-xs text-blue-600 mt-1">+{{ $request->tests->count() - 2 }} more</span>
                                    @endif
                                </td>
                                @if(!in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']))
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="font-bold text-green-600 text-lg">₹{{ number_format($request->total_amount, 2) }}</span>
                                    @if($request->paid_amount > 0)
                                        <div class="text-xs text-blue-600 mt-1">Paid: ₹{{ number_format($request->paid_amount, 2) }}</div>
                                    @endif
                                    @if($request->discount > 0)
                                        <div class="text-xs text-gray-600 mt-1">Discount: ₹{{ number_format($request->discount, 2) }}</div>
                                    @endif
                                    @php
                                        $finalAmount = $request->total_amount - ($request->discount ?? 0);
                                        $amountPaid = $request->paid_amount ?? 0;
                                        $remainingBalance = max(0, $finalAmount - $amountPaid);
                                    @endphp
                                    @if($remainingBalance > 0.01 && !in_array($request->payment_status, ['Unpaid', 'Unpaid Allowed', 'Pending Payment']))
                                        <div class="text-xs text-red-600 mt-1 font-semibold">Due: ₹{{ number_format($remainingBalance, 2) }}</div>
                                    @endif
                                    @if($request->payment_status === 'Partial')
                                        <div class="text-xs text-orange-600 mt-1 font-semibold">Balance: ₹{{ number_format($remainingBalance, 2) }}</div>
                                    @endif
                                    @if($request->payment_status === 'Unpaid Allowed')
                                        <div class="text-xs text-purple-600 mt-1 font-semibold">Debt: ₹{{ number_format($remainingBalance, 2) }}</div>
                                        <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-purple-200 text-purple-900 border border-purple-400">
                                            <i class="fas fa-check-circle"></i> ✓ APPROVED - Invoice Open
                                        </div>
                                    @endif
                                    @if($request->payment_status === 'Unpaid')
                                        <div class="text-xs text-red-600 mt-1 font-semibold">Due: ₹{{ number_format($remainingBalance, 2) }}</div>
                                        <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-red-200 text-red-900 border border-red-400">
                                            <i class="fas fa-times-circle"></i> NOT APPROVED
                                        </div>
                                    @endif
                                    @if($request->payment_status === 'Pending Payment' && $remainingBalance > 0.01)
                                        <div class="text-xs text-red-600 mt-1 font-semibold">Due: ₹{{ number_format($remainingBalance, 2) }}</div>
                                        <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-red-200 text-red-900 border border-red-400">
                                            <i class="fas fa-times-circle"></i> UNPAID
                                        </div>
                                    @endif
                                    @if($request->payment_status === 'Partial')
                                        <div class="text-xs text-orange-600 mt-1 font-semibold">Balance: ₹{{ number_format($remainingBalance, 2) }}</div>
                                        <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-orange-200 text-orange-900 border border-orange-400">
                                            <i class="fas fa-exclamation-circle"></i> PARTIAL PAYMENT
                                        </div>
                                    @endif
                                </td>
                                @endif
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $request->requested_at->format('M d, Y') }}
                                    <div class="text-xs">{{ $request->requested_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        // Standardized status badge colors
                                        $statusClasses = [
                                            'Pending Payment' => 'bg-orange-100 text-orange-800',
                                            'In Progress' => 'bg-blue-100 text-blue-800',
                                            'Completed' => 'bg-green-100 text-green-800',
                                            'Cancelled' => 'bg-red-100 text-red-800',
                                            'Scheduled' => 'bg-gray-100 text-gray-800',
                                        ];

                                        $statusIcons = [
                                            'Pending Payment' => 'fa-clock',
                                            'In Progress' => 'fa-spinner',
                                            'Completed' => 'fa-check-circle',
                                            'Cancelled' => 'fa-ban',
                                            'Scheduled' => 'fa-calendar-alt',
                                        ];
                                        $statusClass = $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-800';
                                        $statusIcon = $statusIcons[$request->status] ?? 'fa-circle';
                                        
                                        // Payment status badges
                                        $paymentStatusClasses = [
                                            'Paid' => 'bg-green-100 text-green-800',
                                            'Partial' => 'bg-orange-100 text-orange-800',
                                            'Unpaid' => 'bg-red-100 text-red-800',
                                            'Unpaid Allowed' => 'bg-purple-100 text-purple-800',
                                            'Pending Payment' => 'bg-yellow-100 text-yellow-800',
                                        ];
                                        $paymentStatusIcons = [
                                            'Paid' => 'fa-check-circle',
                                            'Partial' => 'fa-exclamation-circle',
                                            'Unpaid' => 'fa-times-circle',
                                            'Unpaid Allowed' => 'fa-check-circle',
                                            'Pending Payment' => 'fa-clock',
                                        ];
                                        $paymentStatusClass = $paymentStatusClasses[$request->payment_status] ?? 'bg-gray-100 text-gray-800';
                                        $paymentStatusIcon = $paymentStatusIcons[$request->payment_status] ?? 'fa-circle';
                                        
                                        // Lab Technician specific status messages
                                        $labTechMessage = '';
                                        if (in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician'], true)) {
                                            $finalAmount = $request->total_amount - ($request->discount ?? 0);
                                            $amountPaid = $request->paid_amount ?? 0;
                                            $balance = max(0, $finalAmount - $amountPaid);
                                            
                                            if ($request->payment_status === 'Paid') {
                                                $labTechMessage = 'Fully Paid – Proceed';
                                            } elseif ($request->payment_status === 'Partial') {
                                                $labTechMessage = 'Partial Paid – Balance: ₹' . number_format($balance, 2) . ' – Proceed';
                                            } elseif ($request->payment_status === 'Unpaid Allowed') {
                                                $labTechMessage = 'Approved Unpaid – Allowed by Receptionist – Proceed';
                                            } elseif ($request->payment_status === 'Unpaid') {
                                                $labTechMessage = 'Not Paid – Do Not Proceed';
                                            }
                                        }
                                    @endphp
                                    <div class="space-y-1">
                                        @if($request->status === \App\Models\LabRequest::STATUS_CANCELLED)
                                            <div class="space-y-1">
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fas fa-ban"></i> Cancelled
                                                </span>
                                                @php
                                                    $cancelledByUser = $request->cancelledByUser ?? ($request->cancelledBy ?? null);
                                                @endphp
                                                @if($cancelledByUser)
                                                    <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                                        <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">{{ $cancelledByUser->name }}</span>
                                                    </div>
                                                @elseif($request->cancelled_by)
                                                    <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                                        <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">User ID #{{ $request->cancelled_by }}</span>
                                                    </div>
                                                @else
                                                    <div class="text-xs text-gray-600 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-gray-400">
                                                        <i class="fas fa-user-times mr-1"></i><strong>Cancelled by:</strong> <span class="italic">Unknown</span>
                                                    </div>
                                                @endif
                                                @if($request->cancelled_at)
                                                    <div class="text-xs text-gray-500">
                                                        <i class="fas fa-calendar-times mr-1"></i>{{ $request->cancelled_at->format('M d, Y h:i A') }}
                                                    </div>
                                                @endif
                                                @if($request->cancellation_reason)
                                                    <div class="text-xs text-gray-600 mt-1 italic">
                                                        <i class="fas fa-comment-alt mr-1"></i>{{ Str::limit($request->cancellation_reason, 50) }}
                                                    </div>
                                                @endif
                                            </div>
                                            {{-- Don't show payment status for cancelled requests --}}
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                                <i class="fas {{ $statusIcon }}"></i> {{ $request->status }}
                                            </span>
                                            {{-- Show payment status only for non-cancelled requests --}}
                                            <div class="mt-1">
                                                <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $paymentStatusClass }}">
                                                    <i class="fas {{ $paymentStatusIcon }}"></i> {{ $request->payment_status }}
                                                </span>
                                                @if($request->payment_status === 'Unpaid Allowed' && $request->approved_unpaid)
                                                    <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-purple-200 text-purple-900 border border-purple-400">
                                                        <i class="fas fa-check-circle"></i> ✓ APPROVED BY RECEPTIONIST
                                                    </div>
                                                @endif
                                                @if($request->payment_status === 'Unpaid')
                                                    <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-red-200 text-red-900 border border-red-400">
                                                        <i class="fas fa-times-circle"></i> NOT APPROVED
                                                    </div>
                                                @endif
                                                @if($request->payment_status === 'Pending Payment')
                                                    <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-red-200 text-red-900 border border-red-400">
                                                        <i class="fas fa-times-circle"></i> UNPAID
                                                    </div>
                                                @endif
                                                @if($request->payment_status === 'Partial')
                                                    <div class="mt-1 px-2 py-1 rounded text-xs font-bold bg-orange-200 text-orange-900 border border-orange-400">
                                                        <i class="fas fa-exclamation-circle"></i> PARTIAL PAYMENT
                                                    </div>
                                                @endif
                                                @if($labTechMessage)
                                                    <div class="mt-1 text-xs font-semibold {{ $paymentStatusClass }} px-2 py-1 rounded">
                                                        {{ $labTechMessage }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $request])
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium mr-3">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    
                                    {{-- Don't show payment actions for cancelled requests --}}
                                    @if($request->status !== \App\Models\LabRequest::STATUS_CANCELLED)
                                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && $request->payment_status !== 'Paid')
                                            <a href="{{ route('lab-requests.edit', $request) }}" 
                                               class="text-green-600 hover:text-green-900 font-medium mr-2">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        @endif
                                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && in_array($request->payment_status, ['Unpaid', 'Pending Payment', 'Partial', 'Unpaid Allowed']))
                                            <button onclick="openPaymentModal({{ $request->id }}, {{ $request->total_amount }}, {{ $request->paid_amount ?? 0 }}, {{ $request->discount ?? 0 }})" 
                                                    class="text-blue-600 hover:text-blue-900 font-medium mr-2">
                                                <i class="fas fa-money-bill-wave"></i> Collect Payment
                                            </button>
                                            <a href="{{ route('lab-requests.invoice-print', $request) }}" target="_blank"
                                               class="text-red-600 hover:text-red-900 font-medium">
                                                <i class="fas fa-file-pdf"></i> Invoice PDF
                                            </a>
                                        @endif
                                    @endif

                                    @if(auth()->user()->role === 'Receptionist' && $request->canBeCancelled())
                                        <button onclick="openCancelModal({{ $request->id }}, 'lab-request')" 
                                                class="text-red-600 hover:text-red-900 font-medium mr-2">
                                            <i class="fas fa-times-circle"></i> Cancel
                                        </button>
                                    @endif
                                    
                                    @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']) && 
                                        ($request->status === \App\Models\LabRequest::STATUS_IN_PROGRESS || 
                                         in_array($request->payment_status, ['Paid', 'Partial', 'Unpaid Allowed'])))
                                        <a href="{{ route('lab-results.create', $request) }}" 
                                           class="text-purple-600 hover:text-purple-900 font-medium">
                                            <i class="fas fa-flask"></i> Add Results
                                        </a>
                                    @endif

                                    @if($request->status !== \App\Models\LabRequest::STATUS_CANCELLED && $request->status !== \App\Models\LabRequest::STATUS_COMPLETED)
                                        @can('lab_request.update_status')
                                            <form method="POST" action="{{ route('lab-requests.status', $request) }}" class="mt-3 space-y-2 text-left">
                                                @csrf
                                                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Update Status</label>
                                                <div class="flex items-center gap-2">
                                                    <select name="status" class="px-2 py-1 text-sm border border-gray-300 rounded">
                                                        @foreach(($statusOptions ?? [
                                                            'Scheduled' => 'Scheduled',
                                                            'Pending Payment' => 'Pending Payment',
                                                            'In Progress' => 'In Progress',
                                                            'Completed' => 'Completed',
                                                            'Cancelled' => 'Cancelled',
                                                        ]) as $value => $label)
                                                            <option value="{{ $value }}" @selected($request->status === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700">
                                                        Update
                                                    </button>
                                                </div>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-clipboard-list text-6xl text-gray-300 mb-4"></i>
                                        <p class="text-gray-500 text-lg">No lab requests found.</p>
                                        @if(auth()->user()->role === 'Doctor')
                                            <a href="{{ route('lab-requests.create') }}" class="mt-4 text-blue-600 hover:underline">
                                                <i class="fas fa-plus mr-1"></i>Create your first lab request
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                {{ $requests->links() }}
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const createdBy = document.getElementById('created_by');
        const doctorContainer = document.getElementById('doctor_filter_container');
        const receptionistContainer = document.getElementById('receptionist_filter_container');
        const doctorSelect = document.getElementById('doctor_id');
        const receptionistSelect = document.getElementById('receptionist_id');

        // Handle "Created By" change
        if (createdBy) {
            createdBy.addEventListener('change', function() {
                if (this.value === 'doctor') {
                    doctorContainer.style.display = 'block';
                    receptionistContainer.style.display = 'none';
                    receptionistSelect.value = ''; // Clear receptionist selection
                } else if (this.value === 'receptionist') {
                    doctorContainer.style.display = 'none';
                    receptionistContainer.style.display = 'block';
                    doctorSelect.value = ''; // Clear doctor selection
                } else {
                    doctorContainer.style.display = 'none';
                    receptionistContainer.style.display = 'none';
                    doctorSelect.value = '';
                    receptionistSelect.value = '';
                }
            });
        }
    });
</script>
@endsection

<!-- Payment Modal -->
<div id="paymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900">💰 Collect Payment</h3>
                <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="paymentForm" method="POST" action="">
                @csrf
                <input type="hidden" name="lab_request_id" id="modal_lab_request_id">

                <!-- Request Info -->
                <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                    <div class="text-sm text-gray-600 mb-2">
                        <span class="font-semibold">Total Amount:</span>
                        <span class="text-lg font-bold text-green-600" id="modal_total_amount">₹0.00</span>
                    </div>
                    <div class="text-sm text-gray-600">
                        <span class="font-semibold">Already Paid:</span>
                        <span class="text-lg font-bold text-blue-600" id="modal_paid_amount">₹0.00</span>
                    </div>
                    <div class="text-sm text-gray-600 mt-2">
                        <span class="font-semibold">Balance Due:</span>
                        <span class="text-lg font-bold text-red-600" id="modal_balance_due">₹0.00</span>
                    </div>
                </div>

                <!-- Discount Input -->
                <div class="mb-4">
                    <label for="modal_discount" class="block text-sm font-medium text-gray-700 mb-1">
                        Discount Amount (Optional)
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-gray-500">₹</span>
                        <input type="number" 
                               name="discount" 
                               id="modal_discount" 
                               step="0.01" 
                               min="0" 
                               value="0"
                               class="w-full pl-8 border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500"
                               placeholder="0.00"
                               oninput="calculatePaymentAmount()">
                    </div>
                </div>

                <!-- Amount to Pay Input -->
                <div class="mb-4">
                    <label for="modal_paid_amount_input" class="block text-sm font-medium text-gray-700 mb-1">
                        Amount to Pay <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-gray-500">₹</span>
                        <input type="number" 
                               name="paid_amount" 
                               id="modal_paid_amount_input" 
                               step="0.01" 
                               min="0" 
                               required
                               class="w-full pl-8 border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500"
                               placeholder="0.00"
                               oninput="checkPaymentAmount()">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Enter the amount being paid now (partial payments allowed)</p>
                    <p class="text-xs text-blue-600 mt-1 font-semibold" id="modalApprovalHint" style="display: none;">
                        <i class="fas fa-info-circle"></i> Set amount to <strong>0</strong> to see the approval checkbox below
                    </p>
                </div>

                <!-- Allow Service Without Payment (Only shown when amount is 0) -->
                <div class="mb-4 p-3 bg-red-50 border-2 border-red-200 rounded-lg" id="modalUnpaidApprovalSection" style="display: none;">
                    <div class="flex items-start">
                        <div class="flex items-center h-5">
                            <input type="checkbox" 
                                   name="allow_service_without_payment" 
                                   id="modal_allow_service_without_payment" 
                                   value="1"
                                   class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500"
                                   onchange="toggleModalUnpaidApproval()">
                        </div>
                        <div class="ml-3">
                            <label for="modal_allow_service_without_payment" class="text-sm font-medium text-red-900 cursor-pointer">
                                Allow this unpaid patient to receive laboratory service (approve unpaid)
                            </label>
                            <p class="text-xs text-red-700 mt-1">
                                <strong>⚠️ Debt Approval:</strong> Check this to allow Lab Technician to proceed without payment. 
                                Status will be <strong>"Unpaid Allowed"</strong> (debt approved). Invoice remains OPEN.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="mb-4" id="modalPaymentMethodSection">
                    <label for="modal_payment_method" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Method <span class="text-red-500" id="modalPaymentMethodRequired">*</span>
                    </label>
                    <select name="payment_method" 
                            id="modal_payment_method" 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Payment Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Credit/Debit Card</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Insurance">Insurance</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1" id="modalPaymentMethodNote">Required when payment amount is greater than 0.</p>
                </div>

                <!-- Select Account -->
                <div class="mb-4" id="modalAccountSection">
                    <label for="modal_financial_account_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Select Account <span class="text-red-500" id="modalAccountRequired">*</span>
                    </label>
                    <select name="financial_account_id" 
                            id="modal_financial_account_id" 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500 @error('financial_account_id') border-red-500 @enderror">
                        <option value="">-- Select Account --</option>
                        @foreach(\App\Models\FinancialAccount::where('status', 'active')->where('account_type', 'Bank and Cash')->orderBy('account_name')->get() as $account)
                            <option value="{{ $account->id }}" 
                                    data-balance="{{ $account->current_balance }}"
                                    @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1" id="modalAccountNote">Select the account where this payment will be deposited.</p>
                    @error('financial_account_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Notes -->
                <div class="mb-4">
                    <label for="modal_payment_notes" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Notes (Optional)
                    </label>
                    <textarea name="payment_notes" 
                              id="modal_payment_notes" 
                              rows="2"
                              class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500"
                              placeholder="Any special notes about this payment..."></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-3">
                    <button type="submit" 
                            class="flex-1 bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 font-medium">
                        <i class="fas fa-check mr-2"></i>Process Payment
                    </button>
                    <button type="button" 
                            onclick="closePaymentModal()"
                            class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700 font-medium">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentTotalAmount = 0;
let currentPaidAmount = 0;
let currentBalanceDue = 0;

function openPaymentModal(requestId, totalAmount, paidAmount, discount) {
    currentTotalAmount = parseFloat(totalAmount);
    currentPaidAmount = parseFloat(paidAmount) || 0;
    currentBalanceDue = currentTotalAmount - currentPaidAmount - (parseFloat(discount) || 0);

    document.getElementById('modal_lab_request_id').value = requestId;
    document.getElementById('modal_total_amount').textContent = '₹' + currentTotalAmount.toFixed(2);
    document.getElementById('modal_paid_amount').textContent = '₹' + currentPaidAmount.toFixed(2);
    document.getElementById('modal_balance_due').textContent = '₹' + currentBalanceDue.toFixed(2);
    document.getElementById('modal_discount').value = discount || 0;
    document.getElementById('modal_paid_amount_input').value = currentBalanceDue.toFixed(2);
    document.getElementById('modal_payment_method').value = '';
    document.getElementById('modal_financial_account_id').value = '';
    document.getElementById('modal_payment_notes').value = '';
    document.getElementById('modal_allow_service_without_payment').checked = false;

    // Set form action
    const formAction = '{{ url("lab-requests") }}/' + requestId + '/payment';
    document.getElementById('paymentForm').action = formAction;

    // Update unpaid approval section visibility (check if balance is 0)
    setTimeout(() => {
        updateModalUnpaidApproval();
    }, 100);

    document.getElementById('paymentModal').classList.remove('hidden');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
}

function calculatePaymentAmount() {
    const discount = parseFloat(document.getElementById('modal_discount').value) || 0;
    const newBalanceDue = currentTotalAmount - currentPaidAmount - discount;
    
    document.getElementById('modal_balance_due').textContent = '₹' + Math.max(0, newBalanceDue).toFixed(2);
    document.getElementById('modal_paid_amount_input').value = Math.max(0, newBalanceDue).toFixed(2);
    
    checkPaymentAmount();
}

function checkPaymentAmount() {
    const paidAmountInput = parseFloat(document.getElementById('modal_paid_amount_input').value) || 0;
    const discount = parseFloat(document.getElementById('modal_discount').value) || 0;
    const maxAmount = currentTotalAmount - currentPaidAmount - discount;
    
    if (paidAmountInput > maxAmount) {
        document.getElementById('modal_paid_amount_input').value = maxAmount.toFixed(2);
        alert('Amount cannot exceed the balance due.');
    }
    
    if (paidAmountInput < 0) {
        document.getElementById('modal_paid_amount_input').value = '0.00';
    }
    
    // Show/hide unpaid approval section
    updateModalUnpaidApproval();
}

function updateModalUnpaidApproval() {
    const paidAmountInput = parseFloat(document.getElementById('modal_paid_amount_input').value) || 0;
    const unpaidApprovalSection = document.getElementById('modalUnpaidApprovalSection');
    const paymentMethodSection = document.getElementById('modalPaymentMethodSection');
    const paymentMethodRequired = document.getElementById('modalPaymentMethodRequired');
    const paymentMethodNote = document.getElementById('modalPaymentMethodNote');
    const paymentMethod = document.getElementById('modal_payment_method');
    const accountSection = document.getElementById('modalAccountSection');
    const accountRequired = document.getElementById('modalAccountRequired');
    const accountNote = document.getElementById('modalAccountNote');
    const accountSelect = document.getElementById('modal_financial_account_id');
    const allowUnpaidCheckbox = document.getElementById('modal_allow_service_without_payment');
    const approvalHint = document.getElementById('modalApprovalHint');
    
    if (paidAmountInput < 0.01) {
        // Show unpaid approval section when amount is 0
        unpaidApprovalSection.style.display = 'block';
        approvalHint.style.display = 'none'; // Hide hint when checkbox is visible
        paymentMethodSection.style.opacity = '0.5';
        paymentMethodRequired.style.display = 'none';
        paymentMethodNote.textContent = 'Not required for unpaid approved service.';
        paymentMethod.removeAttribute('required');
        // Hide account selection for unpaid
        accountSection.style.display = 'none';
        accountSelect.removeAttribute('required');
    } else {
        // Hide unpaid approval section when amount > 0
        unpaidApprovalSection.style.display = 'none';
        approvalHint.style.display = 'block'; // Show hint when checkbox is hidden
        allowUnpaidCheckbox.checked = false;
        paymentMethodSection.style.opacity = '1';
        paymentMethodRequired.style.display = 'inline';
        paymentMethodNote.textContent = 'Required when payment amount is greater than 0.';
        paymentMethod.setAttribute('required', 'required');
        // Show and require account selection for paid/partial payments
        accountSection.style.display = 'block';
        accountRequired.style.display = 'inline';
        accountNote.textContent = 'Select the account where this payment will be deposited.';
        accountSelect.setAttribute('required', 'required');
    }
}

function toggleModalUnpaidApproval() {
    const checkbox = document.getElementById('modal_allow_service_without_payment');
    const paidAmountInput = document.getElementById('modal_paid_amount_input');
    
    if (checkbox.checked) {
        // Ensure paid_amount is 0 when allowing service without payment
        paidAmountInput.value = '0';
        updateModalUnpaidApproval();
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target === modal) {
        closePaymentModal();
    }
}

// Cancel Modal Functions
function openCancelModal(requestId, requestType) {
    document.getElementById('cancelRequestId').value = requestId;
    document.getElementById('cancelRequestType').value = requestType;
    document.getElementById('cancelModal').classList.remove('hidden');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
    document.getElementById('cancelForm').reset();
}

// Close cancel modal when clicking outside
window.onclick = function(event) {
    const paymentModal = document.getElementById('paymentModal');
    const cancelModal = document.getElementById('cancelModal');
    if (event.target === paymentModal) {
        closePaymentModal();
    }
    if (event.target === cancelModal) {
        closeCancelModal();
    }
}
</script>

<!-- Cancel Request Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-red-900">⚠️ Cancel Request</h3>
                <button onclick="closeCancelModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="cancelForm" method="POST" action="" class="space-y-4">
                @csrf
                <input type="hidden" id="cancelRequestId" name="request_id">
                <input type="hidden" id="cancelRequestType" name="request_type">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Cancellation Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="cancellation_reason" 
                              rows="4" 
                              required
                              maxlength="1000"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Please provide a reason for cancellation..."></textarea>
                </div>
                
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 mb-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Warning:</strong> This action cannot be undone. The request will be marked as cancelled.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" 
                            onclick="closeCancelModal()" 
                            class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                        <i class="fas fa-ban mr-2"></i>Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Update cancel form action based on request type
document.getElementById('cancelRequestType').addEventListener('change', function() {
    const requestId = document.getElementById('cancelRequestId').value;
    const requestType = this.value;
    const form = document.getElementById('cancelForm');
    
    if (requestType === 'lab-request') {
        form.action = "{{ url('/lab-requests') }}/" + requestId + "/cancel";
    } else if (requestType === 'surgery') {
        form.action = "{{ url('/surgeries') }}/" + requestId + "/cancel";
    }
});

// Set form action when modal opens
function openCancelModal(requestId, requestType) {
    document.getElementById('cancelRequestId').value = requestId;
    document.getElementById('cancelRequestType').value = requestType;
    const form = document.getElementById('cancelForm');
    
    if (requestType === 'lab-request') {
        form.action = "{{ url('/lab-requests') }}/" + requestId + "/cancel";
    } else if (requestType === 'surgery') {
        form.action = "{{ url('/surgeries') }}/" + requestId + "/cancel";
    }
    
    document.getElementById('cancelModal').classList.remove('hidden');
}
</script>





