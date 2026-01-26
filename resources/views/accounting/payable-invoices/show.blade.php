@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Payable Invoice Details</h1>
                <p class="text-gray-600 mt-1">Invoice #{{ $payableInvoice->invoice_number }}</p>
            </div>
            <div class="flex gap-2">
                @if(!$payableInvoice->isFullyPaid())
                <a href="{{ route('payable-invoices.payment', $payableInvoice) }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-money-check-alt mr-2"></i>Record Payment
                </a>
                @endif
                <a href="{{ route('payable-invoices.edit', $payableInvoice) }}" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('payable-invoices.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        @if(session('success'))
        <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
            <p class="text-green-700">{{ session('success') }}</p>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
            <p class="text-red-700">{{ session('error') }}</p>
        </div>
        @endif

        <!-- Invoice Information -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <!-- Company Information -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Company/Supplier</h2>
                <div class="space-y-2">
                    <div>
                        <span class="text-sm font-medium text-gray-500">Name:</span>
                        <span class="ml-2 font-semibold">{{ $payableInvoice->company_supplier_name }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Service:</span>
                        <span class="ml-2">{{ $payableInvoice->service_description }}</span>
                    </div>
                </div>
            </div>

            <!-- Invoice Status -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Invoice Status</h2>
                <div class="space-y-3">
                    <div>
                        <span class="text-sm font-medium text-gray-500">Status:</span>
                        @php
                            $statusColors = [
                                'Unpaid' => 'bg-red-100 text-red-800',
                                'Partial' => 'bg-yellow-100 text-yellow-800',
                                'Paid' => 'bg-green-100 text-green-800',
                            ];
                        @endphp
                        <span class="ml-2 px-3 py-1 rounded text-sm font-bold {{ $statusColors[$payableInvoice->payment_status] ?? 'bg-gray-100' }}">
                            {{ $payableInvoice->payment_status }}
                        </span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Invoice Date:</span>
                        <span class="ml-2">{{ $payableInvoice->invoice_date->format('M d, Y') }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-500">Due Date:</span>
                        <span class="ml-2 {{ $payableInvoice->due_date->isPast() && !$payableInvoice->isFullyPaid() ? 'text-red-600 font-semibold' : '' }}">
                            {{ $payableInvoice->due_date->format('M d, Y') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Financial Summary</h2>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-sm font-medium text-gray-500">Total Amount:</span>
                        <span class="font-bold">₹{{ number_format($payableInvoice->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-green-600">
                        <span class="text-sm font-medium">Amount Paid:</span>
                        <span class="font-bold">₹{{ number_format($payableInvoice->amount_paid, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-red-600 border-t pt-2">
                        <span class="text-sm font-medium font-bold">Remaining Balance:</span>
                        <span class="font-bold">₹{{ number_format($payableInvoice->remaining_balance, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Payment History</h2>
            @if($payableInvoice->payments->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Recorded By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($payableInvoice->payments as $payment)
                        <tr>
                            <td class="px-6 py-4">{{ $payment->payment_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 font-semibold text-green-600">₹{{ number_format($payment->payment_amount, 2) }}</td>
                            <td class="px-6 py-4">{{ $payment->financialAccount->account_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">{{ $payment->recordedBy->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">{{ $payment->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-gray-500 text-center py-8">No payments recorded yet.</p>
            @endif
        </div>

        <!-- Notes -->
        @if($payableInvoice->notes)
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Notes</h2>
            <p class="text-gray-700">{{ $payableInvoice->notes }}</p>
        </div>
        @endif
    </div>
</div>
@endsection





































