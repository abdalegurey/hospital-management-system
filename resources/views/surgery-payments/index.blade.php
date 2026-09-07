@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Surgery Payments</h1>
                <p class="text-gray-600 mt-1">Collect payments for surgeries awaiting payment</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('surgery-payments.history') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-history mr-2"></i>Payment History
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        <!-- Filtered Count Box -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Filtered Count</p>
                    <p class="text-3xl font-bold text-orange-600">{{ $filteredCount ?? 0 }}</p>
                </div>
                <div class="bg-orange-100 p-4 rounded-full">
                    <i class="fas fa-hashtag text-orange-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgery-payments.index') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Surgery, patient...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Doctor</label>
                    <select name="doctor_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Doctors</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(($filters['doctor_id'] ?? '') == $doctor->id)>
                                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Scheduled" @selected(($filters['status'] ?? '') === 'Scheduled')>Scheduled</option>
                        <option value="Pending Payment" @selected(($filters['status'] ?? '') === 'Pending Payment')>Pending Payment</option>
                        <option value="In Progress" @selected(($filters['status'] ?? '') === 'In Progress')>In Progress</option>
                        <option value="Completed" @selected(($filters['status'] ?? '') === 'Completed')>Completed</option>
                        <option value="Cancelled" @selected(($filters['status'] ?? '') === 'Cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="pending" @selected(($filters['payment_status'] ?? '') === 'pending')>Unpaid</option>
                        <option value="partially_paid" @selected(($filters['payment_status'] ?? '') === 'partially_paid')>Partial</option>
                        <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>Paid</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <!-- Surgeries Awaiting Payment -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Financial Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        @php
                            $finalAmount = ($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0);
                            $amountPaid = $surgery->amount_paid ?? 0;
                            $balanceDue = max(0, $finalAmount - $amountPaid);
                            $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                            $statusBadge = match($paymentStatus) {
                                'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                'partially_paid' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $surgery->surgery_type }}</div>
                                @if($surgery->description)
                                    <div class="text-sm text-gray-500">{{ Str::limit($surgery->description, 40) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $surgery->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-bold text-gray-900">Total: ${{ number_format($finalAmount, 2) }}</div>
                                @if($amountPaid > 0)
                                    <div class="text-sm text-green-600 font-semibold">Paid: ${{ number_format($amountPaid, 2) }}</div>
                                @endif
                                @if($balanceDue > 0.01)
                                    <div class="text-sm text-red-600 font-semibold">Due: ${{ number_format($balanceDue, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $status = $surgery->status ?? 'Pending Payment';
                                    $statusClasses = [
                                        'Pending Payment' => 'bg-orange-100 text-orange-800',
                                        'In Progress' => 'bg-blue-100 text-blue-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                        'Scheduled' => 'bg-gray-100 text-gray-800',
                                    ];
                                    // Support old status formats
                                    if (in_array($status, ['cancelled', 'Cancelled'])) {
                                        $status = 'Cancelled';
                                    } elseif (in_array($status, ['awaiting_payment', 'pending_payment'])) {
                                        $status = 'Pending Payment';
                                    } elseif (in_array($status, ['in_progress'])) {
                                        $status = 'In Progress';
                                    } elseif (in_array($status, ['completed'])) {
                                        $status = 'Completed';
                                    } elseif (in_array($status, ['scheduled'])) {
                                        $status = 'Scheduled';
                                    }
                                    $statusClass = $statusClasses[$status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                @if($status === 'Cancelled')
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                        @if($surgery->cancelledBy)
                                            <div class="text-xs text-gray-600 mt-1">
                                                <i class="fas fa-user-times mr-1"></i>By: {{ $surgery->cancelledBy->name }}
                                            </div>
                                        @endif
                                        @if($surgery->cancelled_at)
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-calendar-times mr-1"></i>{{ $surgery->cancelled_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                        {{ $status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                    <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if(in_array($paymentStatus, ['paid', 'partially_paid']) && $surgery->financialAccount)
                                    <div class="font-medium text-gray-900">{{ $surgery->financialAccount->account_name }}</div>
                                    @if($surgery->financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $surgery->financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $surgery])
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $surgery->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex items-center gap-2 justify-center">
                                    @if($status !== 'Cancelled')
                                        <a href="{{ route('surgery-payments.show', $surgery) }}" 
                                           class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                            <i class="fas fa-money-bill-wave mr-1"></i>{{ $paymentStatus === 'paid' ? 'View' : 'Collect Payment' }}
                                        </a>
                                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                                            <a href="{{ route('surgeries.edit', $surgery) }}" 
                                               class="px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                                               title="Edit Surgery">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('surgeries.patient-letter-pdf', $surgery) }}" 
                                           target="_blank"
                                           class="px-3 py-2 bg-green-600 text-white rounded hover:bg-green-700"
                                           title="Patient Letter (With Signatures)">
                                            <i class="fas fa-user-check"></i>
                                        </a>
                                        <a href="{{ route('surgeries.receptionist-invoice-pdf', $surgery) }}" 
                                           target="_blank"
                                           class="px-3 py-2 bg-purple-600 text-white rounded hover:bg-purple-700"
                                           title="Receptionist Invoice">
                                            <i class="fas fa-receipt"></i>
                                        </a>
                                        @if(auth()->user()->role === 'Receptionist' && $surgery->canBeCancelled())
                                            <button onclick="openCancelModal('{{ $surgery->uuid }}', 'surgery')" 
                                                    class="px-3 py-2 bg-orange-600 text-white rounded hover:bg-orange-700"
                                                    title="Cancel Surgery Request">
                                                <i class="fas fa-times-circle"></i>
                                            </button>
                                        @endif
                                    @else
                                        <span class="px-3 py-2 bg-gray-400 text-white rounded cursor-not-allowed" title="Cancelled">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-check-circle text-4xl mb-2 text-green-500"></i>
                                <div>No surgeries awaiting payment</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($surgeries->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $surgeries->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Cancel Request Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-red-900">⚠️ Cancel Surgery Request</h3>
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
                    <p class="mt-1 text-xs text-gray-500">Reason is required, no minimum length.</p>
                </div>
                
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 mb-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Warning:</strong> This action cannot be undone. The surgery will be marked as cancelled.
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
    
    if (requestType === 'lab-request') {
        form.action = "{{ url('/lab-requests') }}/" + requestId + "/cancel";
    } else if (requestType === 'surgery') {
        // Use UUID for surgery routes
        form.action = "{{ url('/surgeries') }}/" + requestId + "/cancel";
    } else if (requestType === 'surgery') {
        form.action = "{{ url('/surgeries') }}/" + requestId + "/cancel";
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


