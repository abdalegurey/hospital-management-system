@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Radiology Payments</h1>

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

    <!-- Revenue Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <!-- Today's Revenue -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Today's Revenue</p>
                    <p class="text-3xl font-bold mt-2">${{ number_format($todayRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-green-200">{{ $todayCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-day text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- This Month's Revenue -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">This Month</p>
                    <p class="text-3xl font-bold mt-2">${{ number_format($monthRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-blue-200">{{ $monthCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-alt text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- This Year's Revenue -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">This Year</p>
                    <p class="text-3xl font-bold mt-2">${{ number_format($yearRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-200">{{ $yearCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Pending Payments -->
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Pending Payments</p>
                    <p class="text-3xl font-bold mt-2">${{ number_format($pendingAmount, 2) }}</p>
                    <p class="text-xs mt-2 text-orange-200">{{ $pendingCount }} requests</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-hourglass-half text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('radiology.payments.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                    <option value="">All Statuses</option>
                    <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="Partial" {{ ($filters['payment_status'] ?? '') === 'Partial' ? 'selected' : '' }}>Partial</option>
                    <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">Showing Unpaid, Partial, and Pending Payment requests</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="Requested" {{ ($filters['status'] ?? '') === 'Requested' ? 'selected' : '' }}>Requested</option>
                    <option value="Scheduled" {{ ($filters['status'] ?? '') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="Pending Payment" {{ ($filters['status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                    <option value="In Progress" {{ ($filters['status'] ?? '') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="Report Ready" {{ ($filters['status'] ?? '') === 'Report Ready' ? 'selected' : '' }}>Report Ready</option>
                    <option value="Completed" {{ ($filters['status'] ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                    <option value="Cancelled" {{ ($filters['status'] ?? '') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                       placeholder="Patient name, phone, test..." 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-end gap-2 md:col-span-5">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('radiology.payments.index') }}" 
                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>

        <!-- Filtered Results Summary -->
        @if(!empty($filters['from_date']) || !empty($filters['to_date']) || !empty($filters['payment_status']))
        <div class="mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <p class="text-sm font-medium text-blue-800">
                <i class="fas fa-info-circle mr-2"></i>
                Filtered Results: <strong>{{ $filteredCount }} payments</strong> totaling 
                <strong>${{ number_format($filteredRevenue, 2) }}</strong>
            </p>
        </div>
        @endif
    </div>

    <!-- Manual journal entry invoices (on account) -->
    @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

    <!-- Radiology Payments Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($radiologyRequests as $radiologyRequest)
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
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">
                                    @if($radiologyRequest->radiologyTest)
                                        {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                @if($radiologyRequest->radiologyTest && $radiologyRequest->radiologyTest->department)
                                    <div class="text-xs text-gray-500 mt-1">
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                            {{ $radiologyRequest->radiologyTest->department->name }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{-- Display source and created by info --}}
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
                                @if(in_array($radiologyRequest->payment_status, ['Partial', 'Unpaid', 'Pending Payment']))
                                    @php
                                        $totalAfterDiscount = ($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->discount ?? 0);
                                        $balance = max(0, $totalAfterDiscount - ($radiologyRequest->amount_paid ?? 0));
                                    @endphp
                                    <div class="text-xs text-red-600">
                                        Balance: ${{ number_format($balance, 2) }}
                                    </div>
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
                                    $statusClasses = [
                                        'Requested' => 'bg-gray-100 text-gray-800',
                                        'Scheduled' => 'bg-gray-100 text-gray-800',
                                        'Pending Payment' => 'bg-orange-100 text-orange-800',
                                        'In Progress' => 'bg-blue-100 text-blue-800',
                                        'Report Ready' => 'bg-purple-100 text-purple-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                    ];
                                    // Support old status formats
                                    if (in_array($status, ['cancelled', 'Cancelled'])) {
                                        $status = 'Cancelled';
                                    } elseif (in_array($status, ['Pending', 'pending'])) {
                                        $status = 'Requested';
                                    }
                                    $statusClass = $statusClasses[$status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                @if($status === 'Cancelled')
                                    <div class="space-y-1">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                        @if($radiologyRequest->cancelledBy)
                                            <div class="text-xs text-gray-600 mt-1">
                                                <i class="fas fa-user-times mr-1"></i>By: {{ $radiologyRequest->cancelledBy->name }}
                                            </div>
                                        @endif
                                        @if($radiologyRequest->cancelled_at)
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-calendar-times mr-1"></i>{{ $radiologyRequest->cancelled_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                        {{ $status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $radiologyRequest])
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    @if($radiologyRequest->id && in_array(strtolower(auth()->user()->role), ['receptionist', 'admin', 'accountant']))
                                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900" title="Print PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    @endif
                                    {{-- Don't show payment actions for cancelled requests --}}
                                    @if($radiologyRequest->status !== 'Cancelled' && $radiologyRequest->status !== 'cancelled')
                                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && !in_array($radiologyRequest->payment_status, ['Paid', 'paid']))
                                        <a href="{{ route('radiology.requests.edit', $radiologyRequest) }}" 
                                           class="text-blue-600 hover:text-blue-900" title="Edit Request">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        @endif
                                        @if(in_array($radiologyRequest->payment_status, ['Unpaid', 'Partial', 'Pending Payment']) && in_array(auth()->user()->role, ['Receptionist', 'Admin']))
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
                                        
                                        {{-- Cancel button - Only for Receptionist, only if can be cancelled --}}
                                        @if(auth()->user()->role === 'Receptionist' && $radiologyRequest->canBeCancelled())
                                        <button onclick="openCancelModal({{ $radiologyRequest->id }}, 'radiology-request')" 
                                                class="text-red-600 hover:text-red-900" title="Cancel Request">
                                            <i class="fas fa-times-circle"></i> Cancel
                                        </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                <p class="text-lg font-semibold">No radiology requests found</p>
                                <p class="text-sm mt-2">No radiology requests match your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($radiologyRequests->hasPages())
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                {{ $radiologyRequests->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Cancel Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>Cancel Radiology Request
                </h3>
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
                    <p class="mt-1 text-xs text-gray-500">Reason is required</p>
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
function openCancelModal(requestId, requestType) {
    document.getElementById('cancelRequestId').value = requestId;
    document.getElementById('cancelRequestType').value = requestType;
    const form = document.getElementById('cancelForm');
    
    if (requestType === 'radiology-request') {
        form.action = "{{ url('/radiology/requests') }}/" + requestId + "/cancel";
    }
    
    document.getElementById('cancelModal').classList.remove('hidden');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
    document.getElementById('cancelForm').reset();
}

window.onclick = function(event) {
    const cancelModal = document.getElementById('cancelModal');
    if (event.target === cancelModal) {
        closeCancelModal();
    }
}
</script>
@endsection

