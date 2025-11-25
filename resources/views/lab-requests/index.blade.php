@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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
                        <h3 class="text-sm font-medium text-green-800">Lab Technician View - Paid Requests Only</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>You are viewing <strong>PAID lab requests only</strong>. Requests that have not been paid are hidden from this view.</p>
                            <p class="mt-1">All requests shown here are ready for processing. You can perform the tests and submit results.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('lab-requests.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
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
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 shadow">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('lab-requests.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">Reset</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-600 to-blue-700">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Patient</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Doctor</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Tests</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Total</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Requested</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($requests as $request)
                            <tr class="hover:bg-blue-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold">#{{ $request->id }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-gray-900">{{ $request->patient->first_name }} {{ $request->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $request->patient->id }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @if($request->doctor)
                                        Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="font-bold text-green-600 text-lg">₹{{ number_format($request->total_amount, 2) }}</span>
                                    @if($request->paid_amount > 0)
                                        <div class="text-xs text-blue-600 mt-1">Paid: ₹{{ number_format($request->paid_amount, 2) }}</div>
                                    @endif
                                    @if($request->discount > 0)
                                        <div class="text-xs text-gray-600 mt-1">Discount: ₹{{ number_format($request->discount, 2) }}</div>
                                    @endif
                                    @php
                                        $remainingBalance = $request->total_amount - ($request->paid_amount ?? 0) - ($request->discount ?? 0);
                                    @endphp
                                    @if($remainingBalance > 0.01 && $request->payment_status !== 'Unpaid')
                                        <div class="text-xs text-red-600 mt-1">Due: ₹{{ number_format($remainingBalance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $request->requested_at->format('M d, Y') }}
                                    <div class="text-xs">{{ $request->requested_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $statusClasses = [
                                            \App\Models\LabRequest::STATUS_PENDING_PAYMENT => 'bg-yellow-100 text-yellow-800',
                                            \App\Models\LabRequest::STATUS_IN_PROGRESS => 'bg-blue-100 text-blue-800',
                                            \App\Models\LabRequest::STATUS_COMPLETED => 'bg-green-100 text-green-800',
                                            \App\Models\LabRequest::STATUS_CANCELLED => 'bg-red-100 text-red-800',
                                            \App\Models\LabRequest::STATUS_SCHEDULED => 'bg-purple-100 text-purple-800',
                                        ];

                                        $statusIcons = [
                                            \App\Models\LabRequest::STATUS_PENDING_PAYMENT => 'fa-clock',
                                            \App\Models\LabRequest::STATUS_IN_PROGRESS => 'fa-spinner',
                                            \App\Models\LabRequest::STATUS_COMPLETED => 'fa-check-circle',
                                            \App\Models\LabRequest::STATUS_CANCELLED => 'fa-ban',
                                            \App\Models\LabRequest::STATUS_SCHEDULED => 'fa-calendar-alt',
                                        ];
                                        $statusClass = $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-800';
                                        $statusIcon = $statusIcons[$request->status] ?? 'fa-circle';
                                        
                                        // Payment status badges
                                        $paymentStatusClasses = [
                                            'Paid' => 'bg-green-100 text-green-800',
                                            'Partial' => 'bg-orange-100 text-orange-800',
                                            'Unpaid' => 'bg-red-100 text-red-800',
                                            'Pending Payment' => 'bg-yellow-100 text-yellow-800',
                                        ];
                                        $paymentStatusIcons = [
                                            'Paid' => 'fa-check-circle',
                                            'Partial' => 'fa-exclamation-circle',
                                            'Unpaid' => 'fa-times-circle',
                                            'Pending Payment' => 'fa-clock',
                                        ];
                                        $paymentStatusClass = $paymentStatusClasses[$request->payment_status] ?? 'bg-gray-100 text-gray-800';
                                        $paymentStatusIcon = $paymentStatusIcons[$request->payment_status] ?? 'fa-circle';
                                    @endphp
                                    <div class="space-y-1">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                            <i class="fas {{ $statusIcon }}"></i> {{ $request->status }}
                                        </span>
                                        <div>
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $paymentStatusClass }}">
                                                <i class="fas {{ $paymentStatusIcon }}"></i> {{ $request->payment_status }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium mr-3">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    
                                    @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && in_array($request->payment_status, ['Unpaid', 'Pending Payment', 'Partial']))
                                        <button onclick="openPaymentModal({{ $request->id }}, {{ $request->total_amount }}, {{ $request->paid_amount ?? 0 }}, {{ $request->discount ?? 0 }})" 
                                                class="text-blue-600 hover:text-blue-900 font-medium mr-2">
                                            <i class="fas fa-money-bill-wave"></i> Collect Payment
                                        </button>
                                        <a href="{{ route('lab-requests.invoice-pdf', $request) }}" target="_blank"
                                           class="text-red-600 hover:text-red-900 font-medium">
                                            <i class="fas fa-file-pdf"></i> Invoice PDF
                                        </a>
                                    @endif
                                    
                                    @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']) && $request->status === \App\Models\LabRequest::STATUS_IN_PROGRESS)
                                        <a href="{{ route('lab-results.create', $request) }}" 
                                           class="text-purple-600 hover:text-purple-900 font-medium">
                                            <i class="fas fa-flask"></i> Add Results
                                        </a>
                                    @endif

                                    @can('lab_request.update_status')
                                        <form method="POST" action="{{ route('lab-requests.status', $request) }}" class="mt-3 space-y-2 text-left">
                                            @csrf
                                            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Update Status</label>
                                            <div class="flex items-center gap-2">
                                                <select name="status" class="px-2 py-1 text-sm border border-gray-300 rounded">
                                                    @foreach(($statusOptions ?? \App\Models\LabRequest::statusOptionsForSelect()) as $value => $label)
                                                        <option value="{{ $value }}" @selected($request->status === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded hover:bg-blue-700">
                                                    Update
                                                </button>
                                            </div>
                                        </form>
                                    @endcan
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
                </div>

                <!-- Payment Method -->
                <div class="mb-4">
                    <label for="modal_payment_method" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" 
                            id="modal_payment_method" 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select Payment Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Credit/Debit Card</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Insurance">Insurance</option>
                    </select>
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
    document.getElementById('modal_payment_notes').value = '';

    // Set form action
    const formAction = '{{ url("lab-requests") }}/' + requestId + '/payment';
    document.getElementById('paymentForm').action = formAction;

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
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target === modal) {
        closePaymentModal();
    }
}
</script>





