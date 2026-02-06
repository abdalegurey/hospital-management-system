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

        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold">Radiology Request #{{ $request->request_number ?? $request->id }}</h1>
                <p class="text-gray-600 mt-1">Detailed view of radiology test request</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('radiology.requests.index') }}" 
                   class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
                @if($request && isset($request->id))
                    @if(in_array(strtolower(auth()->user()->role), ['receptionist', 'admin', 'accountant']))
                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $request->id]) }}" target="_blank"
                       class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                        <i class="fas fa-file-pdf mr-2"></i>Print Request PDF
                    </a>
                    @elseif(in_array(strtolower(auth()->user()->role), ['doctor', 'transplant_hear_doctor']))
                    <a href="{{ route('radiology.requests.doctor-pdf', ['radiologyRequest' => $request->id]) }}" target="_blank"
                       class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                        <i class="fas fa-file-pdf mr-2"></i>Print Request PDF
                    </a>
                    @endif
                @endif
                @if($request && isset($request->id) && $request->result && $request->result->report_status === 'Final')
                <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $request->id]) }}" target="_blank"
                   class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 shadow">
                    <i class="fas fa-file-medical-alt mr-2"></i>Print Result PDF
                </a>
                @endif
                @if(in_array(strtolower(auth()->user()->role), ['receptionist', 'admin']))
                <a href="{{ route('radiology.requests.edit', $request) }}" 
                   class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 shadow">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                @endif
                {{-- Cancel button - Only for Receptionist, only if can be cancelled --}}
                @if(auth()->user()->role === 'Receptionist' && $request->canBeCancelled())
                <button onclick="openCancelModal({{ $request->id }}, 'radiology-request')" 
                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                    <i class="fas fa-times-circle mr-2"></i>Cancel Request
                </button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" 
                 x-show="show" 
                 x-init="setTimeout(() => show = false, 8000)"
                 class="bg-green-100 border-l-4 border-green-500 text-green-700 px-6 py-4 rounded-lg mb-6 shadow-lg flex items-start justify-between"
                 role="alert">
                <div class="flex items-center flex-1">
                    <i class="fas fa-check-circle text-2xl mr-3 text-green-600"></i>
                    <div>
                        <p class="font-bold text-lg mb-1">✅ Success!</p>
                        <p class="text-sm">{{ session('success') }}</p>
                    </div>
                </div>
                <button @click="show = false" class="text-green-700 hover:text-green-900 ml-4">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        @endif

        <!-- Status Banner -->
        <div class="mb-6">
            @php
                $status = $request->status ?? 'Requested';
                // Support old status formats
                if (in_array($status, ['cancelled', 'Cancelled'])) {
                    $status = 'Cancelled';
                } elseif (in_array($status, ['Pending', 'pending'])) {
                    $status = 'Requested';
                }
            @endphp
            
            @if($status === 'Cancelled')
                <div class="bg-red-100 border-l-4 border-red-500 p-6 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-ban text-3xl text-red-600 mr-4 mt-1"></i>
                        <div class="flex-1">
                            <h3 class="font-bold text-lg text-red-900 mb-3">⚠️ Request Cancelled</h3>
                            <div class="space-y-2 text-sm">
                                @if($request->cancelledBy)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-user-times mr-2"></i>Cancelled by:</strong> 
                                        {{ $request->cancelledBy->name }} (Receptionist)
                                    </p>
                                @endif
                                @if($request->cancelled_at)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-calendar-times mr-2"></i>Cancelled on:</strong> 
                                        {{ $request->cancelled_at->format('M d, Y h:i A') }}
                                    </p>
                                @endif
                                @if($request->cancellation_reason)
                                    <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                        <p class="text-red-900 font-semibold mb-1">
                                            <i class="fas fa-comment-alt mr-2"></i>Cancellation Reason:
                                        </p>
                                        <p class="text-red-800">{{ $request->cancellation_reason }}</p>
                                    </div>
                                @endif
                                @if(auth()->user()->role === 'Doctor')
                                    <p class="text-red-600 text-xs mt-3 italic">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        This request was cancelled by a Receptionist. You cannot edit or reverse this cancellation.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Requested')
                <div class="bg-gray-100 border-l-4 border-gray-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-file-medical text-3xl text-gray-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-gray-900">Requested</h3>
                            <p class="text-gray-800">Request has been created and is awaiting scheduling.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Scheduled')
                <div class="bg-gray-100 border-l-4 border-gray-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-3xl text-gray-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-gray-900">Scheduled</h3>
                            <p class="text-gray-800">Request has been scheduled for radiology.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Pending Payment')
                <div class="bg-orange-100 border-l-4 border-orange-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-clock text-3xl text-orange-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-orange-900">Pending Payment</h3>
                            <p class="text-orange-800">This request is awaiting payment confirmation from the Receptionist.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'In Progress')
                <div class="bg-blue-100 border-l-4 border-blue-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-blue-900">In Progress</h3>
                            <p class="text-blue-800">Radiologist is processing this request.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Report Ready')
                <div class="bg-purple-100 border-l-4 border-purple-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-file-medical-alt text-3xl text-purple-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-purple-900">Report Ready</h3>
                            <p class="text-purple-800">Radiology report has been prepared and is ready for review.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'Completed' || ($request->result && $request->result->report_status === 'Final'))
                <div class="bg-green-100 border-l-4 border-green-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-3xl text-green-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-green-900">Completed</h3>
                            <p class="text-green-800">Radiology results are ready for review.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-gray-100 border-l-4 border-gray-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-3xl text-gray-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-gray-900">Status: {{ $status }}</h3>
                            <p class="text-gray-800">Payment Status: {{ $request->payment_status ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Patient Information Card -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600 flex items-center">
                <i class="fas fa-user-injured mr-2"></i>Patient Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Patient Name</p>
                    <p class="font-bold text-lg">
                        @if($request->patient)
                            {{ $request->patient->first_name }} {{ $request->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Patient ID</p>
                    <p class="font-bold text-lg">#{{ $request->patient_id ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Phone</p>
                    <p class="font-bold text-lg">{{ optional($request->patient)->phone ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Request Details Card -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-teal-600 flex items-center">
                <i class="fas fa-x-ray mr-2"></i>Radiology Test Details
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-gray-500">Test Name</p>
                    <p class="font-bold text-lg">
                        @if($request->radiologyTest)
                            {{ $request->radiologyTest->test_name ?? $request->radiologyTest->name ?? 'N/A' }}
                        @else
                            N/A
                        @endif
                    </p>
                    @if($request->radiologyTest && $request->radiologyTest->department)
                        <p class="text-sm text-gray-600 mt-1">
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">
                                {{ $request->radiologyTest->department->name }}
                            </span>
                        </p>
                    @endif
                </div>
                <div>
                    <p class="text-sm text-gray-500">Request Number</p>
                    <p class="font-bold text-lg">{{ $request->request_number ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Requested By</p>
                    <p class="font-bold text-lg">
                        @if($request->doctor)
                            Dr. {{ optional($request->doctor)->first_name ?? 'N/A' }} {{ optional($request->doctor)->last_name ?? '' }}
                        @elseif($request->receptionist)
                            {{ optional($request->receptionist)->name ?? 'N/A' }} (Receptionist)
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Request Date</p>
                    <p class="font-bold text-lg">{{ $request->requested_at ? $request->requested_at->format('M d, Y h:i A') : 'N/A' }}</p>
                </div>
                @if($request->appointment && $request->appointment->appointment_date)
                <div>
                    <p class="text-sm text-gray-500">Related Appointment</p>
                    <p class="font-bold text-lg">#{{ $request->appointment_id }} - {{ $request->appointment->appointment_date->format('M d, Y') }}</p>
                </div>
                @endif
                <div>
                    <p class="text-sm text-gray-500">Priority</p>
                    <p class="font-bold text-lg">
                        <span class="px-3 py-1 rounded-full text-sm font-semibold
                            {{ $request->priority === 'Emergency' ? 'bg-red-100 text-red-800' : '' }}
                            {{ $request->priority === 'Urgent' ? 'bg-orange-100 text-orange-800' : '' }}
                            {{ $request->priority === 'Routine' ? 'bg-blue-100 text-blue-800' : '' }}">
                            {{ $request->priority }}
                        </span>
                    </p>
                </div>
            </div>

            @if($request->clinical_history)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-500 mb-2">Clinical History</p>
                <p class="text-gray-700">{{ $request->clinical_history }}</p>
            </div>
            @endif

            @if($request->indication)
            <div class="mt-4">
                <p class="text-sm text-gray-500 mb-2">Indication</p>
                <p class="text-gray-700">{{ $request->indication }}</p>
            </div>
            @endif

            @if($request->notes)
            <div class="mt-4">
                <p class="text-sm text-gray-500 mb-2">Notes</p>
                <p class="text-gray-700">{{ $request->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Payment Information Card -->
        @if(auth()->user()->role !== 'Radiologist')
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-green-600 flex items-center">
                <i class="fas fa-dollar-sign mr-2"></i>Payment Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Test Price</p>
                    <p class="font-bold text-lg text-gray-900">${{ number_format($request->test_price ?? 0, 2) }}</p>
                </div>
                @if($request->discount > 0)
                <div>
                    <p class="text-sm text-gray-500">Discount</p>
                    <p class="font-bold text-lg text-orange-600">-${{ number_format($request->discount, 2) }}</p>
                </div>
                @endif
                <div>
                    <p class="text-sm text-gray-500">Total Amount</p>
                    <p class="font-bold text-lg text-green-600">${{ number_format($request->total_amount ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Payment Status</p>
                    <p class="font-bold text-lg">
                        <span class="px-3 py-1 rounded-full text-sm font-semibold
                            {{ $request->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                            {{ $request->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                            {{ $request->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}">
                            {{ $request->payment_status }}
                        </span>
                    </p>
                </div>
                @if($request->amount_paid > 0)
                <div>
                    <p class="text-sm text-gray-500">Amount Paid</p>
                    <p class="font-bold text-lg text-green-600">${{ number_format($request->amount_paid, 2) }}</p>
                </div>
                @endif
                @php
                    $totalAfterDiscount = ($request->total_amount ?? 0) - ($request->discount ?? 0);
                    $hasBalance = ($request->amount_paid ?? 0) > 0 && ($request->amount_paid ?? 0) < $totalAfterDiscount;
                @endphp
                @if($hasBalance)
                <div>
                    <p class="text-sm text-gray-500">Remaining Amount</p>
                    @php
                        $totalAfterDiscount = ($request->total_amount ?? 0) - ($request->discount ?? 0);
                        $balance = max(0, $totalAfterDiscount - ($request->amount_paid ?? 0));
                    @endphp
                    <p class="font-bold text-lg text-red-600">${{ number_format($balance, 2) }}</p>
                </div>
                @endif
                @if($request->payment_date)
                <div>
                    <p class="text-sm text-gray-500">Payment Date</p>
                    <p class="font-bold text-lg">{{ $request->payment_date->format('M d, Y h:i A') }}</p>
                </div>
                @endif
                @if($request->paymentReceivedBy)
                <div>
                    <p class="text-sm text-gray-500">Collected By</p>
                    <p class="font-bold text-lg">
                        <i class="fas fa-user mr-1"></i>{{ $request->paymentReceivedBy->name }}
                    </p>
                </div>
                @endif
            </div>

            @if($request->payment_status === 'Unpaid' && auth()->user()->role === 'Receptionist')
            <div class="mt-6 pt-6 border-t border-gray-200">
                <a href="{{ route('radiology.requests.payment', $request) }}" 
                   class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-medium shadow-lg inline-block">
                    <i class="fas fa-credit-card mr-2"></i>Process Payment
                </a>
            </div>
            @endif

            <!-- Payment History -->
            @if($request->financialTransactions && $request->financialTransactions->count() > 0)
            <div class="mt-6 bg-white rounded-lg shadow-lg p-6">
                <h3 class="font-bold text-xl mb-4 text-green-600 flex items-center">
                    <i class="fas fa-history mr-2"></i>Payment History
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Amount</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Method</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Description</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($request->financialTransactions->sortByDesc('created_at') as $transaction)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                    {{ $transaction->created_at->format('M d, Y') }}
                                    <div class="text-xs text-gray-400">{{ $transaction->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-green-600 text-right">
                                    ${{ number_format($transaction->amount ?? 0, 2) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                    {{ $transaction->account->account_name ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                    {{ $transaction->payment_method ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    {{ $transaction->description ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">
                                    {{ Str::limit($transaction->notes ?? '', 50) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="5" class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Total Paid:</td>
                                <td class="px-4 py-3 text-right text-sm font-bold text-green-600">
                                    ${{ number_format($request->financialTransactions->sum('amount'), 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif

            <!-- Edit Payment Button - Only show if not approved -->
            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && ($request->amount_paid ?? 0) > 0 && !$request->approved)
            <div class="mt-4 pt-4 border-t border-gray-200">
                <a href="{{ route('payments.edit-radiology-request', $request) }}" 
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                    <i class="fas fa-edit mr-2"></i>Edit Payment
                </a>
            </div>
            @endif
            
            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && ($request->amount_paid ?? 0) > 0 && $request->approved)
            <div class="mt-4 pt-4 border-t border-gray-200">
                <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-lock mr-2"></i>
                        <strong>Payment Locked:</strong> This request has been approved. Payment cannot be edited.
                    </p>
                </div>
            </div>
            @endif

            <!-- Approval Status -->
            <div class="mt-4 bg-{{ $request->approved ? 'green' : (($request->approval_status ?? 'Pending Approval') === 'Rejected' ? 'red' : 'yellow') }}-50 border-l-4 border-{{ $request->approved ? 'green' : (($request->approval_status ?? 'Pending Approval') === 'Rejected' ? 'red' : 'yellow') }}-500 p-4 rounded-lg shadow-md">
                <h4 class="font-bold text-lg text-{{ $request->approved ? 'green' : (($request->approval_status ?? 'Pending Approval') === 'Rejected' ? 'red' : 'yellow') }}-800 mb-3 flex items-center">
                    @if($request->approved)
                        <i class="fas fa-check-circle mr-2 text-2xl"></i>
                    @elseif(($request->approval_status ?? 'Pending Approval') === 'Rejected')
                        <i class="fas fa-times-circle mr-2 text-2xl"></i>
                    @else
                        <i class="fas fa-clock mr-2 text-2xl"></i>
                    @endif
                    Approval Status: {{ $request->approved ? '✅ APPROVED' : ($request->approval_status ?? 'Pending Approval') }}
                </h4>
                @if($request->approved)
                    <div class="bg-white rounded-lg p-3 mt-2 border border-{{ $request->approved ? 'green' : 'yellow' }}-200">
                        @if($request->approvedBy)
                            <p class="text-sm font-semibold text-{{ $request->approved ? 'green' : 'yellow' }}-800 mb-1">
                                <i class="fas fa-user-check mr-2"></i>Approved by: <strong>{{ $request->approvedBy->name }}</strong>
                            </p>
                        @endif
                        @if($request->approved_at)
                            <p class="text-sm font-semibold text-{{ $request->approved ? 'green' : 'yellow' }}-800 mb-1">
                                <i class="fas fa-calendar-check mr-2"></i>Approved on: <strong>{{ $request->approved_at->format('M d, Y h:i A') }}</strong>
                            </p>
                        @endif
                        @if($request->approved && $request->status === 'Approved')
                            <p class="text-sm font-bold text-green-700 mt-2 pt-2 border-t border-green-200">
                                <i class="fas fa-check-double mr-2"></i>✅ This request is now visible to the Radiologist and ready for processing.
                            </p>
                        @endif
                    </div>
                @endif
                @if($request->approval_notes ?? null)
                    <p class="text-sm text-{{ ($request->approval_status ?? 'Pending Approval') === 'Approved' ? 'green' : (($request->approval_status ?? 'Pending Approval') === 'Rejected' ? 'red' : 'yellow') }}-700 mt-1">
                        <i class="fas fa-comment mr-1"></i>{{ $request->approval_notes }}
                    </p>
                @endif
                
                @if(auth()->user()->role === 'Receptionist' && !$request->approved)
                <div class="mt-3">
                    <form action="{{ route('radiology.requests.approve', $request) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold text-sm">
                            <i class="fas fa-check-circle mr-1"></i>
                            @if(in_array($request->payment_status, ['Unpaid', 'Partial']))
                                Approve Radiology Request (Unpaid Invoice)
                            @else
                                Approve Radiology Request
                            @endif
                        </button>
                    </form>
                    <p class="text-xs text-gray-600 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        @if(in_array($request->payment_status, ['Unpaid', 'Partial']))
                            <strong>Unpaid Invoice:</strong> Click to approve this request. It will be visible to the Radiologist and tracked as patient debt.
                        @else
                            Click to approve this request. Once approved, it will be visible to the Radiologist.
                        @endif
                    </p>
                </div>
                @endif
                
                @if(in_array(auth()->user()->role, ['Admin', 'Accountant']) && ($request->approval_status ?? 'Pending Approval') === 'Pending Approval')
                <div class="mt-3 flex gap-2">
                    <form action="{{ route('radiology.requests.approve', $request) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold text-sm">
                            <i class="fas fa-check mr-1"></i>Approve
                        </button>
                    </form>
                    <button type="button" onclick="showRejectFormRadiology()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                        <i class="fas fa-times mr-1"></i>Reject
                    </button>
                </div>
                <div id="reject-form-radiology" style="display: none;" class="mt-3">
                    <form action="{{ route('radiology-requests.reject', $request) }}" method="POST">
                        @csrf
                        <textarea name="approval_notes" rows="3" class="w-full px-3 py-2 border rounded-lg mb-2" placeholder="Rejection reason (required)"></textarea>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                            Submit Rejection
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Radiology Results Section -->
        @if($request->result)
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-green-500">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-green-600 flex items-center">
                    <i class="fas fa-file-medical mr-2"></i>Radiology Results
                </h2>
                <div class="flex items-center gap-3">
                    @php
                        $status = $request->result->report_status ?? 'Draft';
                        $statusClass = match($status) {
                            'Final' => 'bg-green-100 text-green-800',
                            'Preliminary' => 'bg-orange-100 text-orange-800',
                            'Draft' => 'bg-gray-100 text-gray-800',
                            default => 'bg-blue-100 text-blue-800',
                        };
                    @endphp
                    <span class="px-3 py-1 rounded-full text-sm font-bold {{ $statusClass }}">
                        {{ $status }}
                    </span>
                    @if($request && isset($request->id) && in_array($status, ['Final', 'Preliminary']))
                    <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $request->id]) }}" target="_blank"
                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 font-medium shadow">
                        <i class="fas fa-file-pdf mr-2"></i>Print Result PDF
                    </a>
                    @endif
                </div>
            </div>

            <div class="mb-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">Findings</p>
                <div class="bg-gray-50 p-4 rounded-lg">
                    @if($request->result->findings)
                        <p class="text-gray-800 whitespace-pre-wrap">{{ $request->result->findings }}</p>
                    @else
                        <p class="text-gray-400 italic">No findings entered yet.</p>
                    @endif
                </div>
            </div>

            <div class="mb-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">Impression</p>
                <div class="bg-blue-50 p-4 rounded-lg">
                    @if($request->result->impression)
                        <p class="text-gray-800 whitespace-pre-wrap">{{ $request->result->impression }}</p>
                    @else
                        <p class="text-gray-400 italic">No impression entered yet.</p>
                    @endif
                </div>
            </div>

            @if($request->result->recommendation)
            <div class="mb-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">Recommendation</p>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <p class="text-gray-800 whitespace-pre-wrap">{{ $request->result->recommendation }}</p>
                </div>
            </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6 pt-6 border-t border-gray-200">
                @if($request->result && $request->result->radiologist)
                <div>
                    <p class="text-sm text-gray-500">Radiologist</p>
                    <p class="font-bold text-lg">Dr. {{ $request->result->radiologist->first_name }} {{ $request->result->radiologist->last_name }}</p>
                </div>
                @endif
                @if($request->result && $request->result->technician)
                <div>
                    <p class="text-sm text-gray-500">Technician</p>
                    <p class="font-bold text-lg">{{ $request->result->technician->name ?? 'N/A' }}</p>
                </div>
                @endif
                @if($request->result && $request->result->reported_at)
                <div>
                    <p class="text-sm text-gray-500">Reported At</p>
                    <p class="font-bold text-lg">{{ $request->result->reported_at->format('M d, Y h:i A') }}</p>
                </div>
                @endif
                @if($request->result && $request->result->equipment)
                <div>
                    <p class="text-sm text-gray-500">Equipment Used</p>
                    <p class="font-bold text-lg">{{ $request->result->equipment->name ?? 'N/A' }}</p>
                </div>
                @endif
                @if($request->result && $request->result->technical_notes)
                <div class="md:col-span-3">
                    <p class="text-sm text-gray-500 mb-2">Technical Notes</p>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-800 whitespace-pre-wrap">{{ $request->result->technical_notes }}</p>
                    </div>
                </div>
                @endif
            </div>

            <!-- Radiology Images -->
            @if($request->result && $request->result->images && $request->result->images->count() > 0)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-sm font-semibold text-gray-700 mb-4">Radiology Images</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach($request->result->images as $image)
                    <div class="border rounded-lg overflow-hidden shadow hover:shadow-md transition">
                        @php
                            // Use route to serve image (works without storage symlink)
                            $imageUrl = route('radiology.images.serve', $image->id);
                            
                            $isPdf = pathinfo($image->original_filename ?? '', PATHINFO_EXTENSION) === 'pdf';
                        @endphp
                        <a href="{{ $imageUrl }}" target="_blank" class="block">
                            @if($isPdf)
                                <div class="w-full h-32 bg-red-100 flex items-center justify-center">
                                    <i class="fas fa-file-pdf text-4xl text-red-600"></i>
                                </div>
                            @else
                                <img src="{{ $imageUrl }}" 
                                     alt="{{ $image->original_filename ?? 'Radiology Image' }}" 
                                     class="w-full h-32 object-cover"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\'%3E%3Crect fill=\'%23ddd\' width=\'100\' height=\'100\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\'%3EImage%3C/text%3E%3C/svg%3E'">
                            @endif
                        </a>
                        <p class="text-xs text-center py-2 bg-gray-100 truncate px-2">{{ $image->original_filename ?? 'Image' }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @elseif($request->result)
            <!-- Show placeholder when result exists but no images -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-sm font-semibold text-gray-700 mb-4">Radiology Images</p>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-info-circle mr-2"></i>No images have been uploaded for this radiology result yet.
                    </p>
                </div>
            </div>
            @endif

        @else
        <!-- No Results Message - Only show if result doesn't exist -->
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-6 rounded-lg mb-6">
            <div class="flex items-center">
                <i class="fas fa-clock text-2xl mr-3"></i>
                <div>
                    <h2 class="font-bold text-xl">Radiology Result Not Available Yet</h2>
                    <p class="text-sm mt-1">The radiologist is still processing the results for this request. Please check back later.</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Doctor's Medical Decisions (After Radiology Results Processed) -->
        @if(auth()->user()->role === 'Doctor' && $request->result && in_array($request->result->report_status ?? '', ['Final', 'Preliminary']))
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-lg p-6 border-2 border-blue-200 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center">
                        <i class="fas fa-stethoscope text-3xl text-blue-600 mr-3"></i>
                        <div>
                            <h2 class="font-bold text-xl text-gray-900">Returned Radiology Results - Medical Actions</h2>
                            <p class="text-sm text-gray-600">Radiology results have been processed. Take the next medical action based on the results.</p>
                        </div>
                    </div>
                    <div>
                        @php
                            // Check if any action has been taken based on this radiology result
                            $hasAction = false;
                            if ($request->result) {
                                // Check if prescription, surgery, admission, lab request, or another radiology request was created from this result
                                $hasAction = \App\Models\Prescription::where('returned_radiology_result_id', $request->result->id)->exists() ||
                                            \App\Models\Surgery::where('returned_radiology_result_id', $request->result->id)->exists() ||
                                            \App\Models\Admission::where('returned_radiology_result_id', $request->result->id)->exists() ||
                                            \App\Models\LabRequest::where('returned_lab_result_id', $request->id)->exists() ||
                                            \App\Models\RadiologyRequest::where('returned_radiology_result_id', $request->result->id)->exists();
                            }
                            $status = $hasAction ? 'served' : 'unserved';
                        @endphp
                        <span class="px-4 py-2 rounded-full text-sm font-bold
                            {{ $status === 'served' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                            Status: {{ ucfirst($status) }}
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Prescribe Medicine -->
                    <a href="{{ route('prescriptions.create', ['patient_id' => $request->patient_id, 'doctor_id' => optional($request->doctor)->id, 'returned_radiology_result_id' => $request->result->id]) }}" 
                       class="bg-purple-600 hover:bg-purple-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-prescription-bottle text-3xl mb-2"></i>
                        <p class="font-bold">Prescribe Medicine</p>
                        <p class="text-xs mt-1 opacity-90">Prescribe medication</p>
                    </a>
                    
                    <!-- Create Lab Request -->
                    @php
                        $latestAppointment = \App\Models\Appointment::where('patient_id', $request->patient_id)
                            ->orderBy('appointment_date', 'desc')
                            ->first();
                        $createLabParams = [
                            'patient_id' => $request->patient_id,
                            'doctor_id' => optional($request->doctor)->id,
                            'returned_radiology_result_id' => $request->result->id
                        ];
                        if ($latestAppointment) {
                            $createLabParams['appointment_id'] = $latestAppointment->id;
                        }
                    @endphp
                    <a href="{{ route('lab-requests.create', $createLabParams) }}" 
                       class="bg-green-600 hover:bg-green-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-flask text-3xl mb-2"></i>
                        <p class="font-bold">Create Lab Request</p>
                        <p class="text-xs mt-1 opacity-90">Order more tests</p>
                    </a>
                    
                    <!-- Order Surgery -->
                    <a href="{{ route('surgeries.create', ['patient_id' => $request->patient_id, 'doctor_id' => optional($request->doctor)->id, 'returned_radiology_result_id' => $request->result->id]) }}" 
                       class="bg-red-600 hover:bg-red-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-procedures text-3xl mb-2"></i>
                        <p class="font-bold">Order Surgery</p>
                        <p class="text-xs mt-1 opacity-90">Plan operation</p>
                    </a>
                    
                    <!-- Create Admission -->
                    <a href="{{ route('admissions.create', ['patient_id' => $request->patient_id, 'doctor_id' => optional($request->doctor)->id, 'appointment_id' => $request->appointment_id, 'returned_radiology_result_id' => $request->result->id]) }}" 
                       class="bg-orange-600 hover:bg-orange-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-hospital-user text-3xl mb-2"></i>
                        <p class="font-bold">Create Admission</p>
                        <p class="text-xs mt-1 opacity-90">In-patient care</p>
                    </a>
                </div>
                
                <!-- Additional Action: Create Another Radiology Request -->
                <div class="mt-3 flex justify-center">
                    @php
                        $createRadiologyParams = [
                            'patient_id' => $request->patient_id,
                            'doctor_id' => optional($request->doctor)->id,
                            'returned_radiology_result_id' => $request->result->id
                        ];
                        if ($latestAppointment) {
                            $createRadiologyParams['appointment_id'] = $latestAppointment->id;
                        }
                    @endphp
                    <a href="{{ route('radiology.requests.create', $createRadiologyParams) }}" 
                       class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg shadow-lg transition transform hover:scale-105">
                        <i class="fas fa-x-ray mr-2"></i>Create Another Radiology Request
                    </a>
                </div>
                
                <!-- Download PDF Button -->
                <div class="mt-4 flex justify-center">
                    <a href="{{ route('radiology.requests.result-pdf', $request) }}" 
                       target="_blank"
                       class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition transform hover:scale-105">
                        <i class="fas fa-file-pdf mr-2"></i>View/Download PDF Radiology Result
                    </a>
                </div>
            </div>
        @endif
        </div>
    </div>
</div>

<script>
function showRejectFormRadiology() {
    const form = document.getElementById('reject-form-radiology');
    if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
}
</script>
@endsection

