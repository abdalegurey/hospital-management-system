@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold">Lab Request #{{ $labRequest->id }}</h1>
                <p class="text-gray-600 mt-1">Detailed view of lab test request</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('lab-requests.index') }}" 
                   class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
                @if(auth()->user()->role === 'Receptionist' && $labRequest->canBeCancelled())
                    <button onclick="openCancelModal({{ $labRequest->id }}, 'lab-request')" 
                            class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                        <i class="fas fa-times-circle mr-2"></i>Cancel Request
                    </button>
                @endif
                <a href="{{ route('lab-requests.request-pdf', $labRequest) }}" target="_blank"
                   class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 shadow">
                    <i class="fas fa-eye mr-2"></i>View PDF
                </a>
                <a href="{{ route('lab-requests.request-pdf', ['labRequest' => $labRequest, 'download' => 1]) }}" 
                   class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                    <i class="fas fa-download mr-2"></i>Download PDF
                </a>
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

        @php
            $user = auth()->user();
            $hasSpatieTop = method_exists($user, 'hasRole');
            $isLabTechTop = in_array($user->role, ['Lab Technician','Lab_Technician'], true)
                || ($hasSpatieTop && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
            $canViewTransactionsTop =
                in_array($user->role, ['Admin','Receptionist','Accountant','Finance'], true) ||
                ($hasSpatieTop && ($user->hasRole('Admin') || $user->hasRole('Receptionist') || $user->hasRole('Accountant') || $user->hasRole('Finance')));
            // Force-hide prices for lab technicians even if they hold additional roles
            if ($isLabTechTop) {
                $canViewTransactionsTop = false;
            }
        @endphp

        <!-- Status Banner -->
        <div class="mb-6">
            @if($labRequest->status === 'Pending Payment')
                <div class="bg-yellow-100 border-l-4 border-yellow-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-clock text-3xl text-yellow-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-yellow-900">Pending Payment</h3>
                            <p class="text-yellow-800">This request is awaiting payment confirmation from the Receptionist.</p>
                        </div>
                    </div>
                </div>
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_IN_PROGRESS)
                <div class="bg-blue-100 border-l-4 border-blue-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-blue-900">In Progress</h3>
                            <p class="text-blue-800">Lab Technician is currently working on this request.</p>
                        </div>
                    </div>
                </div>
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_CANCELLED)
                <div class="bg-red-100 border-l-4 border-red-500 p-6 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-ban text-3xl text-red-600 mr-4 mt-1"></i>
                        <div class="flex-1">
                            <h3 class="font-bold text-lg text-red-900 mb-3">⚠️ Request Cancelled</h3>
                            <div class="space-y-2 text-sm">
                                @if($labRequest->cancelledBy)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-user-times mr-2"></i>Cancelled by:</strong> 
                                        {{ $labRequest->cancelledBy->name }} (Receptionist)
                                    </p>
                                @endif
                                @if($labRequest->cancelled_at)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-calendar-times mr-2"></i>Cancelled on:</strong> 
                                        {{ $labRequest->cancelled_at->format('M d, Y h:i A') }}
                                    </p>
                                @endif
                                @if($labRequest->cancellation_reason)
                                    <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                        <p class="text-red-900 font-semibold mb-1">
                                            <i class="fas fa-comment-alt mr-2"></i>Cancellation Reason:
                                        </p>
                                        <p class="text-red-800">{{ $labRequest->cancellation_reason }}</p>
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
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_SCHEDULED)
                <div class="bg-purple-100 border-l-4 border-purple-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-3xl text-purple-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-purple-900">Scheduled</h3>
                            <p class="text-purple-800">This lab request is scheduled and awaiting payment or processing.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-green-100 border-l-4 border-green-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-3xl text-green-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-green-900">Completed</h3>
                            <p class="text-green-800">All test results have been submitted and are ready for review.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Patient, Doctor & Receptionist Info -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Patient Card -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="font-bold text-xl mb-4 text-blue-600 flex items-center">
                    <i class="fas fa-user-injured mr-2"></i>Patient Information
                </h2>
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Name:</span>
                        <span class="font-bold">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Patient ID:</span>
                        <span class="font-bold">#{{ $labRequest->patient->id }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Gender:</span>
                        <span class="font-bold">{{ $labRequest->patient->gender }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Contact:</span>
                        <span class="font-bold">{{ $labRequest->patient->phone }}</span>
                    </div>
                </div>
            </div>

            <!-- Doctor Card (only show if doctor_id is not null) -->
            @if($labRequest->doctor_id)
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="font-bold text-xl mb-4 text-green-600 flex items-center">
                    <i class="fas fa-user-md mr-2"></i>Doctor Information
                </h2>
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Name:</span>
                        <span class="font-bold">
                            @if($labRequest->doctor)
                                Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                            @elseif($labRequest->doctor_name)
                                Dr. {{ $labRequest->doctor_name }}
                            @else
                                —
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Specialization:</span>
                        <span class="font-bold">{{ optional($labRequest->doctor)->specialization ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Requested On:</span>
                        <span class="font-bold">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</span>
                    </div>
                    @if($labRequest->creator)
                        <div class="flex justify-between border-b pb-2">
                            <span class="text-gray-600 font-medium">Created By:</span>
                            <span class="font-bold text-gray-800">{{ $labRequest->creator->name }} ({{ $labRequest->creator->role }})</span>
                        </div>
                    @endif
                    @if($labRequest->completed_at)
                        <div class="flex justify-between border-b pb-2">
                            <span class="text-gray-600 font-medium">Completed On:</span>
                            <span class="font-bold text-green-600">{{ $labRequest->completed_at->format('M d, Y h:i A') }}</span>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Receptionist Card (only show if receptionist_id is not null) -->
            @if($labRequest->receptionist_id)
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="font-bold text-xl mb-4 text-purple-600 flex items-center">
                    <i class="fas fa-user-tie mr-2"></i>Receptionist Information
                </h2>
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Name:</span>
                        <span class="font-bold">
                            @if($labRequest->receptionist)
                                {{ $labRequest->receptionist->name }}
                            @elseif($labRequest->receptionist_name)
                                {{ $labRequest->receptionist_name }}
                            @else
                                —
                            @endif
                        </span>
                    </div>
                    @if($labRequest->submitted_at)
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Submitted At:</span>
                        <span class="font-bold text-sm">{{ $labRequest->submitted_at->format('M d, Y h:i A') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Requested On:</span>
                        <span class="font-bold text-sm">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Clinical Notes -->
        @if($labRequest->doctor_notes)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-purple-600 flex items-center">
                    <i class="fas fa-notes-medical mr-2"></i>Clinical Notes
                </h2>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <p class="text-gray-800">{{ $labRequest->doctor_notes }}</p>
                </div>
            </div>
        @endif

        <!-- Tests Requested -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="font-bold text-xl mb-4 text-blue-600 flex items-center">
                <i class="fas fa-flask mr-2"></i>Tests Requested
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            @if($canViewTransactionsTop)
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Price</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($labRequest->tests as $test)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $test->test_name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @if(property_exists($test, 'category') && $test->category)
                                        <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded-full text-xs font-semibold">
                                            {{ $test->category }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">Custom</span>
                                    @endif
                                </td>
                                @if($canViewTransactionsTop)
                                    <td class="px-6 py-4 text-sm text-right font-bold text-green-600">₹{{ number_format($test->price ?? $labRequest->total_amount, 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewTransactionsTop ? 3 : 2 }}" class="px-6 py-4 text-sm text-gray-500">
                                    No predefined tests selected. Custom test: <strong>{{ $labRequest->custom_test_name }}</strong>
                                </td>
                            </tr>
                        @endforelse
                        @if($canViewTransactionsTop)
                            <tr class="bg-green-50 font-bold">
                                <td colspan="2" class="px-6 py-4 text-right text-gray-900">Total Amount:</td>
                                <td class="px-6 py-4 text-right text-green-600 text-lg">₹{{ number_format($labRequest->total_amount, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Details (restricted visibility) -->
        @php
            $hasSpatie = method_exists($user, 'hasRole');
            $isLabTech = in_array($user->role, ['Lab Technician','Lab_Technician'], true)
                || ($hasSpatie && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
            $canViewTransactions =
                in_array($user->role, ['Admin','Receptionist','Accountant','Finance'], true) ||
                ($hasSpatie && ($user->hasRole('Admin') || $user->hasRole('Receptionist') || $user->hasRole('Accountant') || $user->hasRole('Finance')));
            if ($isLabTech) {
                $canViewTransactions = false;
            }
        @endphp
        @if($canViewTransactions)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-orange-600 flex items-center">
                    <i class="fas fa-receipt mr-2"></i>Payment Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-orange-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-orange-900">Payment Status</p>
                        @php
                            $paymentStatusColors = [
                                'Paid' => 'text-green-600',
                                'Partial' => 'text-orange-600',
                                'Unpaid' => 'text-red-600',
                                'Unpaid Allowed' => 'text-purple-600',
                                'Pending Payment' => 'text-yellow-600',
                            ];
                            $paymentStatusColor = $paymentStatusColors[$labRequest->payment_status] ?? 'text-gray-600';
                            $paymentStatusLabels = [
                                'Paid' => 'Paid',
                                'Partial' => 'Partial Payment',
                                'Unpaid' => 'Unpaid',
                                'Unpaid Allowed' => 'Unpaid Allowed (Debt Approved)',
                                'Pending Payment' => 'Pending Payment',
                            ];
                            $paymentStatusLabel = $paymentStatusLabels[$labRequest->payment_status] ?? $labRequest->payment_status;
                        @endphp
                        <p class="text-lg font-bold {{ $paymentStatusColor }}">
                            {{ $paymentStatusLabel }}
                        </p>
                        @if($labRequest->approved_unpaid)
                            <p class="text-xs text-purple-700 mt-2 font-semibold">
                                <i class="fas fa-check-circle"></i> Approved by Receptionist - Invoice Open
                            </p>
                        @endif
                        @if($labRequest->paid_at)
                            <p class="text-xs text-orange-700 mt-2">Paid on {{ $labRequest->paid_at->format('M d, Y h:i A') }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Payment Method</p>
                        <p class="text-lg font-bold text-gray-900">{{ $labRequest->payment_method ?? '—' }}</p>
                        @if($labRequest->receptionist)
                            <p class="text-xs text-gray-500 mt-2"><i class="fas fa-user mr-1"></i>Handled by {{ $labRequest->receptionist->name }}</p>
                        @elseif($labRequest->paymentReceiver)
                            <p class="text-xs text-gray-500 mt-2"><i class="fas fa-user mr-1"></i>Collected by {{ $labRequest->paymentReceiver->name }}</p>
                        @endif
                        @if($labRequest->payment_date)
                            <p class="text-xs text-gray-500 mt-1"><i class="fas fa-clock mr-1"></i>{{ $labRequest->payment_date->format('M d, Y h:i A') }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Total Amount</p>
                        <p class="text-lg font-bold text-gray-900">₹{{ number_format($labRequest->total_amount, 2) }}</p>
                        @if($labRequest->discount > 0)
                            <p class="text-xs text-gray-500 mt-1">Discount: ₹{{ number_format($labRequest->discount, 2) }}</p>
                            @php
                                $finalAmount = $labRequest->total_amount - $labRequest->discount;
                            @endphp
                            <p class="text-xs text-gray-700 mt-1 font-semibold">After Discount: ₹{{ number_format($finalAmount, 2) }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Amount Paid</p>
                        <p class="text-lg font-bold text-green-600">₹{{ number_format($labRequest->paid_amount ?? 0, 2) }}</p>
                        @php
                            $finalAmount = $labRequest->total_amount - ($labRequest->discount ?? 0);
                            $amountPaid = $labRequest->paid_amount ?? 0;
                            $remainingBalance = max(0, $finalAmount - $amountPaid);
                        @endphp
                        @if($remainingBalance > 0.01)
                            @if($labRequest->payment_status === 'Partial')
                                <p class="text-xs text-orange-600 mt-2 font-semibold">Balance: ₹{{ number_format($remainingBalance, 2) }}</p>
                            @elseif($labRequest->payment_status === 'Unpaid Allowed')
                                <p class="text-xs text-purple-600 mt-2 font-semibold">Debt: ₹{{ number_format($remainingBalance, 2) }}</p>
                                <p class="text-xs text-purple-500 mt-1 italic">Invoice Open - To be collected</p>
                            @elseif($labRequest->payment_status === 'Unpaid')
                                <p class="text-xs text-red-600 mt-2 font-semibold">Due: ₹{{ number_format($remainingBalance, 2) }}</p>
                                <p class="text-xs text-red-500 mt-1 italic">Not Approved</p>
                            @else
                                <p class="text-xs text-red-600 mt-2 font-semibold">Due: ₹{{ number_format($remainingBalance, 2) }}</p>
                            @endif
                        @else
                            <p class="text-xs text-green-600 mt-2 font-semibold">✓ Fully Paid</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Payment Notes</p>
                        <p class="text-sm text-gray-600">{{ $labRequest->payment_notes ?? '—' }}</p>
                    </div>
                </div>
                
                <!-- Edit Payment Button -->
                @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && ($labRequest->paid_amount ?? 0) > 0)
                <div class="mt-4 flex justify-end">
                    <a href="{{ route('payments.edit-lab-request', $labRequest) }}" 
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                        <i class="fas fa-edit mr-2"></i>Edit Payment
                    </a>
                </div>
                @endif
                
                <!-- Approval Status -->
                @if($labRequest->payment_status === 'Paid' || $labRequest->payment_status === 'Partial')
                <div class="mt-4 bg-{{ $labRequest->approval_status === 'Approved' ? 'green' : ($labRequest->approval_status === 'Rejected' ? 'red' : 'yellow') }}-50 border-l-4 border-{{ $labRequest->approval_status === 'Approved' ? 'green' : ($labRequest->approval_status === 'Rejected' ? 'red' : 'yellow') }}-500 p-4 rounded">
                    <h4 class="font-semibold text-{{ $labRequest->approval_status === 'Approved' ? 'green' : ($labRequest->approval_status === 'Rejected' ? 'red' : 'yellow') }}-800 mb-2">
                        Approval Status: {{ $labRequest->approval_status ?? 'Pending Approval' }}
                    </h4>
                    @if($labRequest->approved_by)
                        <p class="text-sm text-{{ $labRequest->approval_status === 'Approved' ? 'green' : ($labRequest->approval_status === 'Rejected' ? 'red' : 'yellow') }}-700">
                            <i class="fas fa-user-check mr-1"></i>Approved by: {{ $labRequest->approvedBy->name ?? 'N/A' }}
                            @if($labRequest->approved_at)
                                on {{ $labRequest->approved_at->format('M d, Y h:i A') }}
                            @endif
                        </p>
                    @endif
                    @if($labRequest->approval_notes)
                        <p class="text-sm text-{{ $labRequest->approval_status === 'Approved' ? 'green' : ($labRequest->approval_status === 'Rejected' ? 'red' : 'yellow') }}-700 mt-1">
                            <i class="fas fa-comment mr-1"></i>{{ $labRequest->approval_notes }}
                        </p>
                    @endif
                    
                    @if(in_array(auth()->user()->role, ['Admin', 'Accountant']) && ($labRequest->approval_status ?? 'Pending Approval') === 'Pending Approval')
                    <div class="mt-3 flex gap-2">
                        <form action="{{ route('lab-requests.approve', $labRequest) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold text-sm">
                                <i class="fas fa-check mr-1"></i>Approve
                            </button>
                        </form>
                        <button type="button" onclick="showRejectForm()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                            <i class="fas fa-times mr-1"></i>Reject
                        </button>
                    </div>
                    <div id="reject-form" style="display: none;" class="mt-3">
                        <form action="{{ route('lab-requests.reject', $labRequest) }}" method="POST">
                            @csrf
                            <textarea name="approval_notes" rows="3" class="w-full px-3 py-2 border rounded-lg mb-2" placeholder="Rejection reason (required)"></textarea>
                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                                Submit Rejection
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        @endif

        <!-- Lab Results (if completed) -->
        @if($labRequest->status === 'Completed' && $labRequest->labResults->count() > 0)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="font-bold text-xl text-green-600 flex items-center">
                            <i class="fas fa-microscope mr-2"></i>Lab Results
                        </h2>
                        @if($labRequest->isProcessed() && $labRequest->labTechnician)
                            <p class="text-sm text-gray-600 mt-1">
                                <i class="fas fa-user-cog mr-1"></i>Processed by: <strong>{{ $labRequest->labTechnician->name }}</strong>
                                @if($labRequest->processed_date)
                                    on {{ $labRequest->processed_date->format('M d, Y h:i A') }}
                                @endif
                            </p>
                        @endif
                    </div>
                    <a href="{{ route('lab-requests.results-pdf', $labRequest) }}" target="_blank"
                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 shadow text-sm">
                        <i class="fas fa-file-pdf mr-2"></i>Download Results PDF
                    </a>
                </div>
                
                @foreach($labRequest->labResults as $result)
                    <div class="border-2 border-gray-200 rounded-lg p-6 mb-4 last:mb-0">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-bold text-lg text-gray-900">{{ $result->labTest->test_name }}</h3>
                                <p class="text-sm text-gray-500">{{ $result->labTest->category }}</p>
                            </div>
                            @if($result->status)
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $result->status === 'Normal' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $result->status === 'Abnormal' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $result->status === 'Critical' ? 'bg-red-100 text-red-800' : '' }}">
                                    {{ $result->status }}
                                </span>
                            @endif
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <p class="text-sm font-medium text-blue-900 mb-1">Result Value:</p>
                                <p class="font-bold text-lg text-blue-700">{{ $result->result_value }}</p>
                            </div>
                            @if($result->normal_range)
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <p class="text-sm font-medium text-gray-700 mb-1">Normal Range:</p>
                                    <p class="font-bold text-gray-800">{{ $result->normal_range }}</p>
                                </div>
                            @endif
                        </div>
                        
                        @if($result->notes)
                            <div class="bg-yellow-50 p-4 rounded-lg">
                                <p class="text-sm font-medium text-yellow-900 mb-1">Technician Notes:</p>
                                <p class="text-gray-700">{{ $result->notes }}</p>
                            </div>
                        @endif
                        
                        <div class="mt-4 text-xs text-gray-500 flex justify-between">
                            <span>Performed by: {{ $result->technician->name ?? 'Lab Technician' }}</span>
                            <span>{{ $result->created_at->format('M d, Y h:i A') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif(auth()->user()->role === 'Doctor' && $labRequest->isLabPending())
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 mb-6 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-clock text-2xl text-yellow-600 mr-3"></i>
                    <div>
                        <h3 class="font-bold text-lg text-yellow-800">Lab Result Not Processed Yet</h3>
                        <p class="text-sm text-yellow-700 mt-1">The laboratory technician is still processing the test results. Please check back later.</p>
                    </div>
                </div>
            </div>
        @endif

        @if($labRequest->result_summary || $labRequest->result_file_path)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-indigo-600 flex items-center">
                    <i class="fas fa-file-medical-alt mr-2"></i>Technician Summary
                </h2>
                @if($labRequest->result_summary)
                    <div class="bg-indigo-50 p-4 rounded-lg text-gray-700 whitespace-pre-line">
                        {{ $labRequest->result_summary }}
                    </div>
                @endif
                @if($labRequest->result_file_path)
                    <div class="mt-4">
                        <a href="{{ route('lab-results.download-attachment', $labRequest) }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 shadow">
                            <i class="fas fa-download mr-2"></i>Download Attached Report
                        </a>
                        @if($labRequest->result_uploaded_at)
                            <p class="text-xs text-gray-500 mt-2">Uploaded {{ $labRequest->result_uploaded_at->diffForHumans() }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- Doctor's Medical Decisions (After Lab Results Processed) -->
        @if(auth()->user()->role === 'Doctor' && $labRequest->isProcessed())
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-lg p-6 border-2 border-blue-200">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center">
                        <i class="fas fa-stethoscope text-3xl text-blue-600 mr-3"></i>
                        <div>
                            <h2 class="font-bold text-xl text-gray-900">Returned Lab Results - Medical Actions</h2>
                            <p class="text-sm text-gray-600">Lab results have been processed. Take the next medical action based on the results.</p>
                        </div>
                    </div>
                    <div>
                        @php
                            $status = $labRequest->getReturnedLabResultStatus();
                        @endphp
                        <span class="px-4 py-2 rounded-full text-sm font-bold
                            {{ $status === 'served' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                            Status: {{ ucfirst($status) }}
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Prescribe Medicine -->
                    <a href="{{ route('prescriptions.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id, 'returned_lab_result_id' => $labRequest->id]) }}" 
                       class="bg-purple-600 hover:bg-purple-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-prescription-bottle text-3xl mb-2"></i>
                        <p class="font-bold">Prescribe Medicine</p>
                        <p class="text-xs mt-1 opacity-90">Prescribe medication</p>
                    </a>
                    
                    <!-- Create Another Lab Request -->
                    @php
                        $latestAppointment = \App\Models\Appointment::where('patient_id', $labRequest->patient_id)
                            ->orderBy('appointment_date', 'desc')
                            ->first();
                        $createParams = [
                            'patient_id' => $labRequest->patient_id,
                            'doctor_id' => optional($labRequest->doctor)->id,
                            'returned_lab_result_id' => $labRequest->id
                        ];
                        if ($latestAppointment) {
                            $createParams['appointment_id'] = $latestAppointment->id;
                        }
                    @endphp
                    <a href="{{ route('lab-requests.create', $createParams) }}" 
                       class="bg-green-600 hover:bg-green-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-flask text-3xl mb-2"></i>
                        <p class="font-bold">Create Another Lab Request</p>
                        <p class="text-xs mt-1 opacity-90">Order more tests</p>
                    </a>

                    <!-- Create Radiology Request -->
                    @php
                        $createRadiologyParams = [
                            'patient_id' => $labRequest->patient_id,
                            'doctor_id' => optional($labRequest->doctor)->id,
                            'returned_lab_result_id' => $labRequest->id,
                        ];
                        if ($latestAppointment) {
                            $createRadiologyParams['appointment_id'] = $latestAppointment->id;
                        }
                    @endphp
                    <a href="{{ route('radiology.requests.create', $createRadiologyParams) }}"
                       class="bg-teal-600 hover:bg-teal-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-x-ray text-3xl mb-2"></i>
                        <p class="font-bold">Create Radiology Request</p>
                        <p class="text-xs mt-1 opacity-90">Order imaging tests</p>
                    </a>
                    
                    <!-- Order Surgery -->
                    <a href="{{ route('surgeries.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id, 'appointment_id' => $labRequest->appointment_id, 'returned_lab_result_id' => $labRequest->id]) }}" 
                       class="bg-red-600 hover:bg-red-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-procedures text-3xl mb-2"></i>
                        <p class="font-bold">Order Surgery</p>
                        <p class="text-xs mt-1 opacity-90">Plan operation</p>
                    </a>
                    
                    <!-- Create Admission -->
                    <a href="{{ route('admissions.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id, 'appointment_id' => $labRequest->appointment_id, 'returned_lab_result_id' => $labRequest->id]) }}" 
                       class="bg-orange-600 hover:bg-orange-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-hospital-user text-3xl mb-2"></i>
                        <p class="font-bold">Create Admission</p>
                        <p class="text-xs mt-1 opacity-90">In-patient care</p>
                    </a>
                </div>
                
                <!-- Download PDF Button -->
                <div class="mt-4 flex justify-center">
                    <a href="{{ route('lab-requests.complete-pdf', $labRequest) }}" 
                       target="_blank"
                       class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition transform hover:scale-105">
                        <i class="fas fa-file-pdf mr-2"></i>View/Download PDF Lab Result
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>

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
function showRejectForm() {
    document.getElementById('reject-form').style.display = document.getElementById('reject-form').style.display === 'none' ? 'block' : 'none';
}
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

