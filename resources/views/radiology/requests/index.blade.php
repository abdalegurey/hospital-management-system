@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Radiology Requests</h1>
            <p class="text-gray-600 mt-1">Current radiology requests with status & payment overview.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('radiology.requests.history') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-history mr-2"></i>History
            </a>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-home mr-2"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                <div class="flex-1">
                    <span class="font-bold text-lg block">{{ session('success') }}</span>
                </div>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-xl" role="alert">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-4 text-red-500 text-2xl"></i>
                <div class="flex-1">
                    <span class="font-bold text-lg block">{{ session('error') }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('radiology.requests.index') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="Partial" {{ ($filters['payment_status'] ?? '') === 'Partial' ? 'selected' : '' }}>Partial</option>
                    <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                    <option value="Paid" {{ ($filters['payment_status'] ?? '') === 'Paid' ? 'selected' : '' }}>Paid</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    @foreach(($statusOptions ?? []) as $value => $label)
                        <option value="{{ $label }}" {{ ($filters['status'] ?? '') === $label ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Source</label>
                <select name="source" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Sources</option>
                    <option value="appointment" {{ ($filters['source'] ?? '') === 'appointment' ? 'selected' : '' }}>Appointment</option>
                    <option value="walk-in" {{ ($filters['source'] ?? '') === 'walk-in' ? 'selected' : '' }}>Walk-in</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Created By</label>
                <select name="created_by" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="doctor" {{ ($filters['created_by'] ?? '') === 'doctor' ? 'selected' : '' }}>Doctor</option>
                    <option value="receptionist" {{ ($filters['created_by'] ?? '') === 'receptionist' ? 'selected' : '' }}>Receptionist</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Patient name, phone, test..."
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-end gap-2 md:col-span-7">
                <button type="submit"
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('radiology.requests.index') }}"
                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Source / Created By</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Approval</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($requests as $radiologyRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $radiologyRequest->id }}</span>
                                @if($radiologyRequest->request_number)
                                    <div class="text-xs text-gray-500">{{ $radiologyRequest->request_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if($radiologyRequest->patient)
                                        {{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">ID: #{{ $radiologyRequest->patient_id ?? 'N/A' }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ optional($radiologyRequest->patient)->phone ?? 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{-- Display source and doctor/receptionist info --}}
                                @if($radiologyRequest->appointment_id)
                                    {{-- From Appointment --}}
                                    <div class="font-semibold text-gray-900">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <i class="fas fa-calendar-check mr-1"></i>Appointment
                                        </span>
                                    </div>
                                    @if($radiologyRequest->doctor_id && $radiologyRequest->doctor)
                                        <div class="text-xs text-gray-600 mt-1">Dr. {{ $radiologyRequest->doctor->first_name }} {{ $radiologyRequest->doctor->last_name }}</div>
                                    @endif
                                @elseif($radiologyRequest->receptionist_id)
                                    {{-- Walk-in (Receptionist) --}}
                                    <div class="font-semibold text-gray-900">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <i class="fas fa-walking mr-1"></i>Walk-in
                                        </span>
                                    </div>
                                    @if($radiologyRequest->receptionist)
                                        <div class="text-xs text-gray-600 mt-1">{{ $radiologyRequest->receptionist->name }}</div>
                                    @endif
                                @elseif($radiologyRequest->doctor_id)
                                    {{-- Doctor without appointment --}}
                                    @if($radiologyRequest->doctor)
                                        <div class="font-semibold text-gray-900">Dr. {{ $radiologyRequest->doctor->first_name }} {{ $radiologyRequest->doctor->last_name }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    // Get all tests - prefer multi-test relationship, fallback to single test
                                    $tests = $radiologyRequest->radiologyTests->count() > 0 
                                        ? $radiologyRequest->radiologyTests 
                                        : ($radiologyRequest->radiologyTest ? collect([$radiologyRequest->radiologyTest]) : collect());
                                @endphp
                                
                                @if($tests->count() > 0)
                                    @foreach($tests as $index => $test)
                                        <div class="text-sm font-medium text-gray-900 {{ $index > 0 ? 'mt-2' : '' }}">
                                            {{ $test->test_name ?? $test->name ?? 'N/A' }}
                                        </div>
                                    @endforeach
                                    
                                    @if($tests->count() > 1)
                                        <div class="text-xs text-gray-500 mt-2 font-semibold">
                                            <i class="fas fa-list mr-1"></i>{{ $tests->count() }} tests
                                        </div>
                                    @endif
                                @else
                                    <div class="text-sm font-medium text-gray-900">N/A</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($radiologyRequest->requested_at)
                                    <div class="font-medium">{{ $radiologyRequest->requested_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $radiologyRequest->requested_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-900">${{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</div>
                                @if($radiologyRequest->discount > 0)
                                    <div class="text-xs text-orange-600">Discount: ${{ number_format($radiologyRequest->discount, 2) }}</div>
                                @endif
                                @if($radiologyRequest->amount_paid > 0)
                                    <div class="text-xs text-green-600">Paid: ${{ number_format($radiologyRequest->amount_paid, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Pending Payment' ? 'bg-yellow-100 text-yellow-800' : '' }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $status = $radiologyRequest->status ?? 'Requested';
                                    if (in_array($status, ['cancelled', 'Cancelled'])) {
                                        $status = 'Cancelled';
                                    } elseif (in_array($status, ['Pending', 'pending'])) {
                                        $status = 'Requested';
                                    }
                                    
                                    // Status badge classes
                                    $statusClasses = [
                                        'Requested' => 'bg-gray-100 text-gray-800',
                                        'Approved' => 'bg-green-100 text-green-800 border-2 border-green-500', // Approved status
                                        'Scheduled' => 'bg-blue-100 text-blue-800',
                                        'Pending Payment' => 'bg-orange-100 text-orange-800',
                                        'In Progress' => 'bg-blue-100 text-blue-800',
                                        'Report Ready' => 'bg-purple-100 text-purple-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                    ];
                                    $statusClass = $statusClasses[$status] ?? 'bg-gray-100 text-gray-800';
                                    $statusLabel = $status;
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                    @if($radiologyRequest->approved)
                                        <i class="fas fa-check-circle mr-1"></i>
                                    @endif
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($radiologyRequest->approved)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800 border-2 border-green-500">
                                        <i class="fas fa-check-circle mr-1"></i>Approved
                                    </span>
                                    @if($radiologyRequest->approvedBy)
                                        <div class="text-xs text-gray-600 mt-1 font-semibold">
                                            <i class="fas fa-user-check mr-1"></i>By: {{ $radiologyRequest->approvedBy->name }}
                                        </div>
                                    @endif
                                    @if($radiologyRequest->approved_at)
                                        <div class="text-xs text-gray-600 mt-1">
                                            <i class="fas fa-calendar-check mr-1"></i>{{ $radiologyRequest->approved_at->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock mr-1"></i>Pending Approval
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-3">
                                    {{-- View details (Doctor & Receptionist) --}}
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}"
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>

                                    {{-- PDF (Receptionist, Admin, Accountant only) --}}
                                    @if($radiologyRequest->id && in_array(strtolower(auth()->user()->role), ['receptionist', 'admin', 'accountant']))
                                        <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}"
                                           target="_blank"
                                           class="text-red-600 hover:text-red-900" title="Print Request PDF">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    @endif

                                    {{-- Pay (Receptionist/Admin, only if still unpaid/partial/pending and not cancelled) --}}
                                    @if(in_array(auth()->user()->role, ['Receptionist', 'Admin'])
                                        && $status !== 'Cancelled'
                                        && in_array($radiologyRequest->payment_status, ['Unpaid', 'Partial', 'Pending Payment']))
                                        <a href="{{ route('radiology.requests.payment', $radiologyRequest) }}"
                                           class="text-green-600 hover:text-green-900" title="Process Payment">
                                            <i class="fas fa-credit-card"></i> Pay
                                        </a>
                                    @endif

                                    {{-- Approve button: Show when status IN (Requested, Pending Payment) AND payment_status IN (Paid, Unpaid, Pending Payment) - EXCLUDE Partial --}}
                                    @if(auth()->user()->role === 'Receptionist' 
                                        && !$radiologyRequest->approved
                                        && in_array($radiologyRequest->status, [\App\Models\RadiologyRequest::STATUS_REQUESTED, \App\Models\RadiologyRequest::STATUS_PENDING_PAYMENT])
                                        && in_array($radiologyRequest->payment_status, ['Paid', 'Unpaid', 'Pending Payment']))
                                        <form action="{{ route('radiology.requests.approve', $radiologyRequest) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-900 font-medium" title="Approve Request">
                                                <i class="fas fa-check-circle"></i> Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                <p class="text-lg font-semibold">No radiology requests found</p>
                                <p class="text-sm mt-2">No radiology requests match your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection


