@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Payment Details</h1>
            <a href="{{ route('lab-tests.payments.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Payments
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <!-- Payment Information -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="bg-green-600 text-white px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold">Payment Receipt</h2>
                        <p class="text-sm text-green-100">Receipt #{{ $payment->id }}</p>
                    </div>
                    <div class="text-right">
                        <span class="px-3 py-1 bg-white text-green-600 rounded-full text-sm font-bold">PAID</span>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <!-- Payment Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-medium text-gray-500 uppercase mb-4">Payment Information</h3>
                        <div class="space-y-3">
                            <div>
                                <p class="text-xs text-gray-500">Amount Paid</p>
                                <p class="text-2xl font-bold text-green-600">${{ number_format($payment->amount, 2) }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Payment Method</p>
                                <p class="text-base font-semibold">{{ $payment->payment_method }}</p>
                            </div>
                            @if($payment->transaction_id)
                            <div>
                                <p class="text-xs text-gray-500">Transaction ID</p>
                                <p class="text-base font-mono">{{ $payment->transaction_id }}</p>
                            </div>
                            @endif
                            <div>
                                <p class="text-xs text-gray-500">Payment Date</p>
                                <p class="text-base">{{ $payment->paid_at->format('F d, Y h:i A') }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Processed By</p>
                                <p class="text-base">{{ $payment->receptionist->name ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-medium text-gray-500 uppercase mb-4">Patient & Test Details</h3>
                        <div class="space-y-3">
                            <div>
                                <p class="text-xs text-gray-500">Patient Name</p>
                                <p class="text-base font-semibold">{{ $payment->patient->first_name }} {{ $payment->patient->last_name }}</p>
                                <p class="text-xs text-gray-400">ID: #{{ $payment->patient->id }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Test Name</p>
                                <p class="text-base font-semibold text-blue-600">{{ $payment->labTest->test_name }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Requested By</p>
                                <p class="text-base">Dr. {{ $payment->labTest->doctor->first_name ?? '' }} {{ $payment->labTest->doctor->last_name ?? '' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Request Date</p>
                                <p class="text-base">{{ $payment->labTest->requested_at->format('F d, Y') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if($payment->notes)
                <div class="mb-6 p-4 bg-gray-50 rounded">
                    <p class="text-xs text-gray-500 uppercase font-medium mb-1">Payment Notes</p>
                    <p class="text-base">{{ $payment->notes }}</p>
                </div>
                @endif

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 pt-6 border-t">
                    @can('lab_test.payment.pdf')
                    <a href="{{ route('lab-tests.payments.receipt', $payment) }}" 
                       class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Download Receipt (PDF)
                    </a>
                    @endcan

                    @can('lab_test.payment.edit')
                    <a href="{{ route('lab-tests.payments.edit', $payment) }}" 
                       class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-edit mr-2"></i>Edit Payment
                    </a>
                    @endcan

                    @can('lab_test.payment.delete')
                    <form action="{{ route('lab-tests.payments.destroy', $payment) }}" method="POST" class="inline"
                          onsubmit="return confirm('Are you sure you want to delete this payment? The lab test will be marked as unpaid.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i>Delete Payment
                        </button>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        <!-- Test Status Information -->
        <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">Lab Test Status</h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p><strong>Payment Status:</strong> <span class="font-bold text-green-600">{{ $payment->labTest->payment_status }}</span></p>
                        <p><strong>Test Status:</strong> <span class="font-bold">{{ $payment->labTest->status }}</span></p>
                        <p class="mt-2 text-xs">This test is now visible to lab technicians for processing. Once the lab technician completes the test and submits results, the doctor will be notified.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection






