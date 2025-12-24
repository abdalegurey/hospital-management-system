@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🩺 Surgeries</h1>
                <p class="text-gray-600 mt-1">Manage surgeries and payments</p>
            </div>
            <a href="{{ route('surgeries.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                <i class="fas fa-plus mr-2"></i>Create
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgeries.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Name, patient...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        @php
                            $user = auth()->user();
                            $hasSpatie = method_exists($user, 'hasRole');
                            $canViewMoney = in_array($user->role, ['Admin','Finance','Accountant'], true)
                                || ($hasSpatie && ($user->hasRole('Admin') || $user->hasRole('Finance') || $user->hasRole('Accountant')));
                        @endphp
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            @if($canViewMoney)
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Surgery Cost</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $surgery->surgery_type }}</td>
                            <td class="px-6 py-4">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</td>
                            <td class="px-6 py-4">Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                            @if($canViewMoney)
                                <td class="px-6 py-4 text-right">
                                    <span class="font-semibold">${{ number_format($surgery->cost ?? $surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</span>
                                    @if($surgery->discount > 0)
                                        <div class="text-xs text-gray-500">
                                            <span class="line-through">${{ number_format($surgery->surgery_cost ?? $surgery->cost ?? 0, 2) }}</span>
                                            <span class="text-green-600">- ${{ number_format($surgery->discount, 2) }}</span>
                                        </div>
                                        <div class="text-xs text-blue-600 font-medium mt-1">
                                            Final: ${{ number_format(($surgery->surgery_cost ?? $surgery->cost ?? 0) - ($surgery->discount ?? 0), 2) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="font-semibold {{ $surgery->amount_paid > 0 ? 'text-green-600' : 'text-gray-500' }}">
                                        ${{ number_format($surgery->amount_paid ?? 0, 2) }}
                                    </span>
                                    @if($surgery->amount_paid > 0 && $surgery->amount_paid < (($surgery->surgery_cost ?? $surgery->cost ?? 0) - ($surgery->discount ?? 0)))
                                        <div class="text-xs text-orange-600">
                                            Balance: ${{ number_format((($surgery->surgery_cost ?? $surgery->cost ?? 0) - ($surgery->discount ?? 0)) - ($surgery->amount_paid ?? 0), 2) }}
                                        </div>
                                    @endif
                                </td>
                            @endif
                            <td class="px-6 py-4">
                                @php 
                                    $paymentStatusMap = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'paid' => 'bg-green-100 text-green-800',
                                        'partially_paid' => 'bg-orange-100 text-orange-800'
                                    ];
                                    $paymentStatus = $surgery->payment_status ?? 'pending';
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $paymentStatusMap[$paymentStatus] ?? 'bg-gray-100 text-gray-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @php 
                                    $map = [
                                        'scheduled' => 'bg-blue-100 text-blue-800',
                                        'in_progress' => 'bg-orange-100 text-orange-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800'
                                    ]; 
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $map[$surgery->status] ?? 'bg-gray-100 text-gray-800' }}">
                                    {{ ucfirst(str_replace('_',' ', $surgery->status)) }}
                                </span>
                                @if($surgery->status === 'cancelled')
                                    @php
                                        $cancelledByUser = $surgery->cancelledBy ?? null;
                                    @endphp
                                    @if($cancelledByUser)
                                        <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                            <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">{{ $cancelledByUser->name }}</span>
                                        </div>
                                    @elseif($surgery->cancelled_by)
                                        <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                            <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">User ID #{{ $surgery->cancelled_by }}</span>
                                        </div>
                                    @else
                                        <div class="text-xs text-gray-600 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-gray-400">
                                            <i class="fas fa-user-times mr-1"></i><strong>Cancelled by:</strong> <span class="italic">Unknown</span>
                                        </div>
                                    @endif
                                    @if($surgery->cancelled_at)
                                        <div class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-calendar-times mr-1"></i>{{ $surgery->cancelled_at->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('surgeries.show', $surgery) }}" class="text-blue-600 hover:text-blue-800" title="View"><i class="fas fa-eye"></i></a>
                                    @if($surgery->status !== 'cancelled')
                                        <a href="{{ route('surgeries.edit', $surgery) }}" class="text-green-600 hover:text-green-800" title="Edit"><i class="fas fa-edit"></i></a>
                                    @endif
                                    <a href="{{ route('surgeries.letter-print', $surgery) }}" target="_blank" class="text-indigo-600 hover:text-indigo-800" title="Print Letter"><i class="fas fa-file-alt"></i></a>
                                    <a href="{{ route('surgeries.invoice-print', $surgery) }}" target="_blank" class="text-red-600 hover:text-red-800" title="Invoice PDF"><i class="fas fa-file-pdf"></i></a>
                                    @if(in_array(strtolower(auth()->user()->role), ['receptionist', 'admin', 'doctor']))
                                    <a href="{{ route('surgeries.receptionist-invoice-print', $surgery) }}" target="_blank" class="text-purple-600 hover:text-purple-800" title="Receptionist Invoice"><i class="fas fa-receipt"></i></a>
                                    <a href="{{ route('surgeries.receptionist-consent-form', $surgery) }}" target="_blank" class="text-teal-600 hover:text-teal-800" title="Consent Form"><i class="fas fa-file-contract"></i></a>
                                    @endif
                                    @if(($surgery->status !== 'completed' && $surgery->status !== 'cancelled') && (auth()->user()->role === 'Receptionist' || auth()->user()->role === 'Admin'))
                                        <form method="POST" action="{{ route('surgeries.confirmPayment', $surgery) }}">
                                            @csrf
                                            <button type="submit" class="text-purple-600 hover:text-purple-800" title="Confirm Payment"><i class="fas fa-money-bill-wave"></i></button>
                                        </form>
                                    @endif
                                    @if(auth()->user()->role === 'Receptionist' && $surgery->canBeCancelled())
                                        <button onclick="openCancelModal({{ $surgery->id }}, 'surgery')" 
                                                class="text-red-600 hover:text-red-800" 
                                                title="Cancel Surgery">
                                            <i class="fas fa-times-circle"></i>
                                        </button>
                                    @endif
                                    <form method="POST" action="{{ route('surgeries.destroy', $surgery) }}" onsubmit="return confirm('Delete this surgery?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No surgeries found</td></tr>
                        @endforelse
                    </tbody>
                    @if($surgeries->count() > 0)
                    @if($canViewMoney)
                    <tfoot class="bg-gray-100 border-t-2 border-gray-300">
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold text-gray-700">
                                <span class="text-sm uppercase">Total Revenue Summary:</span>
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-gray-700">
                                <span class="text-sm">Total Cost:</span><br>
                                <span class="text-lg">${{ number_format($surgeries->sum(function($s) { return $s->cost ?? $s->surgery_cost ?? $s->price ?? 0; }), 2) }}</span>
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-green-700">
                                <span class="text-sm">Total Paid:</span><br>
                                <span class="text-lg">${{ number_format($surgeries->sum('amount_paid'), 2) }}</span>
                            </td>
                            <td colspan="3" class="px-6 py-3 text-right font-bold text-blue-700">
                                <span class="text-sm">Total Revenue (Surgery Income):</span><br>
                                <span class="text-lg">${{ number_format($surgeries->where('status', 'completed')->sum('amount_paid'), 2) }}</span>
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                    @endif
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
                              minlength="10"
                              maxlength="1000"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Please provide a detailed reason for cancellation (minimum 10 characters)..."></textarea>
                    <p class="mt-1 text-xs text-gray-500">Minimum 10 characters required</p>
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

@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Surgeries</h1>
            @can('is_doctor')
                <a href="{{ route('surgeries.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Schedule Surgery
                </a>
            @endcan
        </div>

        <!-- Search & Filter Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgeries.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient, surgery type..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @if(isset($statusOptions) && !empty($statusOptions))
                            @foreach($statusOptions as $key => $label)
                                <option value="{{ $key }}" @selected(($filters['status'] ?? '') == $key)>{{ $label }}</option>
                            @endforeach
                        @else
                            <option value="Scheduled" @selected(($filters['status'] ?? '') == 'Scheduled')>Scheduled</option>
                            <option value="In Progress" @selected(($filters['status'] ?? '') == 'In Progress')>In Progress</option>
                            <option value="Completed" @selected(($filters['status'] ?? '') == 'Completed')>Completed</option>
                            <option value="Cancelled" @selected(($filters['status'] ?? '') == 'Cancelled')>Cancelled</option>
                        @endif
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
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('surgeries.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Surgeries Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Surgery Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Scheduled</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">
                                @if($surgery->patient)
                                    {{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">{{ $surgery->surgery_type ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($surgery->doctor)
                                    Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($surgery->scheduled_date)
                                    {{ $surgery->scheduled_date->format('M d, Y H:i') }}
                                @elseif($surgery->surgery_date)
                                    {{ \Carbon\Carbon::parse($surgery->surgery_date)->format('M d, Y H:i') }}
                                @else
                                    <span class="text-gray-400">Not scheduled</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                    @if($surgery->status === 'scheduled') bg-blue-100 text-blue-800
                                    @elseif($surgery->status === 'in_progress') bg-orange-100 text-orange-800
                                    @elseif($surgery->status === 'completed') bg-green-100 text-green-800
                                    @elseif($surgery->status === 'cancelled') bg-red-100 text-red-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ ucfirst(str_replace('_', ' ', $surgery->status)) }}
                                </span>
                                @if($surgery->status === 'cancelled')
                                    @php
                                        $cancelledByUser = $surgery->cancelledBy ?? null;
                                    @endphp
                                    @if($cancelledByUser)
                                        <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                            <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">{{ $cancelledByUser->name }}</span>
                                        </div>
                                    @elseif($surgery->cancelled_by)
                                        <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                            <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">User ID #{{ $surgery->cancelled_by }}</span>
                                        </div>
                                    @else
                                        <div class="text-xs text-gray-600 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-gray-400">
                                            <i class="fas fa-user-times mr-1"></i><strong>Cancelled by:</strong> <span class="italic">Unknown</span>
                                        </div>
                                    @endif
                                    @if($surgery->cancelled_at)
                                        <div class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-calendar-times mr-1"></i>{{ $surgery->cancelled_at->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('surgeries.show', $surgery) }}" class="text-blue-600 hover:text-blue-900">View</a>
                                    @if(auth()->user()->role === 'Receptionist' || auth()->user()->role === 'Admin')
                                        @if($surgery->canBeCancelled())
                                            <button onclick="openCancelModal({{ $surgery->id }}, 'surgery')" 
                                                    class="text-red-600 hover:text-red-900" 
                                                    title="Cancel Surgery">
                                                <i class="fas fa-times-circle"></i> Cancel
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No surgeries found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $surgeries->links() }}
        </div>
    </div>
</div>
@endsection

















