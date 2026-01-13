@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-ambulance text-red-600 mr-2"></i>Emergency Billing Details
            </h1>
            <p class="text-gray-600 mt-1">Billing ID: #{{ $emergencyBilling->id }}</p>
        </div>
        <div class="flex space-x-2">
            <a href="{{ route('emergency-billings.pdf', $emergencyBilling) }}" 
               class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                <i class="fas fa-download mr-2"></i>Download PDF
            </a>
            <a href="{{ route('emergency-billings.print', $emergencyBilling) }}" 
               target="_blank"
               class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                <i class="fas fa-print mr-2"></i>Print
            </a>
            @can('update', $emergencyBilling)
            <a href="{{ route('emergency-billings.edit', $emergencyBilling) }}" 
               class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700">
                <i class="fas fa-edit mr-2"></i>Edit Payment
            </a>
            @endcan
            <a href="{{ route('emergency-billings.index') }}" 
               class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    <!-- Patient Information -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold mb-4 text-blue-600">
            <i class="fas fa-user mr-2"></i>Patient Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Patient Name</label>
                <p class="mt-1 text-gray-900 font-semibold">
                    {{ $emergencyBilling->patient->first_name ?? '' }} {{ $emergencyBilling->patient->last_name ?? '' }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Patient ID</label>
                <p class="mt-1 text-gray-900">{{ $emergencyBilling->patient->id ?? 'N/A' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Phone</label>
                <p class="mt-1 text-gray-900">{{ $emergencyBilling->patient->phone ?? 'N/A' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <p class="mt-1 text-gray-900">{{ $emergencyBilling->patient->email ?? 'N/A' }}</p>
            </div>
        </div>
    </div>

    <!-- Emergency Services -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold mb-4 text-red-600">
            <i class="fas fa-ambulance mr-2"></i>Emergency Services
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service Name</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($emergencyBilling->services as $service)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $service->service_name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                            ${{ number_format($service->pivot->service_price ?? $service->price, 2) }}
                        </td>
                    </tr>
                    @endforeach
                    <tr class="bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">Subtotal</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 text-right">
                            ${{ number_format($emergencyBilling->subtotal ?? 0, 2) }}
                        </td>
                    </tr>
                    @if($emergencyBilling->discount > 0)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">Discount</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 text-right">
                            -${{ number_format($emergencyBilling->discount ?? 0, 2) }}
                        </td>
                    </tr>
                    @endif
                    <tr class="bg-green-50 border-t-2 border-green-500">
                        <td class="px-6 py-4 whitespace-nowrap text-lg font-bold text-gray-900">Total Amount</td>
                        <td class="px-6 py-4 whitespace-nowrap text-lg font-bold text-green-600 text-right">
                            ${{ number_format($emergencyBilling->total_amount ?? 0, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Information -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold mb-4 text-green-600">
            <i class="fas fa-money-bill-wave mr-2"></i>Payment Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Payment Status</label>
                <p class="mt-1">
                    @if($emergencyBilling->payment_status === 'Paid')
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                            <i class="fas fa-check-circle mr-1"></i>Paid
                        </span>
                    @elseif($emergencyBilling->payment_status === 'Partial')
                        <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-semibold">
                            <i class="fas fa-exclamation-circle mr-1"></i>Partial
                        </span>
                    @else
                        <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                            <i class="fas fa-times-circle mr-1"></i>Unpaid
                        </span>
                    @endif
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Amount Paid</label>
                <p class="mt-1 text-gray-900 font-semibold text-lg">
                    ${{ number_format($emergencyBilling->amount_paid ?? 0, 2) }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Remaining Balance</label>
                <p class="mt-1 text-gray-900 font-semibold text-lg @if($emergencyBilling->remaining_balance > 0) text-red-600 @else text-green-600 @endif">
                    ${{ number_format($emergencyBilling->remaining_balance ?? 0, 2) }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Payment Date</label>
                <p class="mt-1 text-gray-900">
                    {{ $emergencyBilling->payment_date ? \Carbon\Carbon::parse($emergencyBilling->payment_date)->format('M d, Y') : 'N/A' }}
                </p>
            </div>
            @if($emergencyBilling->financialAccount)
            <div>
                <label class="block text-sm font-medium text-gray-700">Financial Account</label>
                <p class="mt-1 text-gray-900">
                    {{ $emergencyBilling->financialAccount->account_name }} 
                    ({{ $emergencyBilling->financialAccount->account_type }})
                </p>
            </div>
            @endif
            @if($emergencyBilling->collectedBy)
            <div>
                <label class="block text-sm font-medium text-gray-700">Collected By</label>
                <p class="mt-1 text-gray-900">{{ $emergencyBilling->collectedBy->name ?? 'N/A' }}</p>
            </div>
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-700">Billing Date</label>
                <p class="mt-1 text-gray-900">
                    {{ $emergencyBilling->created_at ? $emergencyBilling->created_at->format('M d, Y h:i A') : 'N/A' }}
                </p>
            </div>
            @if($emergencyBilling->notes)
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Notes</label>
                <p class="mt-1 text-gray-900 bg-gray-50 p-3 rounded">{{ $emergencyBilling->notes }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Edit Logs (if any) -->
    @if($emergencyBilling->editLogs && $emergencyBilling->editLogs->count() > 0)
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold mb-4 text-yellow-600">
            <i class="fas fa-history mr-2"></i>Edit History
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Edited By</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Old Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">New Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account Change</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($emergencyBilling->editLogs as $log)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $log->edited_at ? \Carbon\Carbon::parse($log->edited_at)->format('M d, Y h:i A') : 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $log->user->name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                            ${{ number_format($log->old_amount ?? 0, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                            ${{ number_format($log->new_amount ?? 0, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            @if($log->old_account_id != $log->new_account_id)
                                <span class="text-yellow-600 font-semibold">Account Changed</span>
                            @else
                                <span class="text-gray-500">Same Account</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            {{ $log->notes ?? 'N/A' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Action Buttons -->
    @if(in_array($emergencyBilling->payment_status, ['Unpaid', 'Partial']) && in_array(auth()->user()->role, ['Receptionist', 'Admin']))
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-blue-900">Payment Pending</h3>
                <p class="text-blue-700">Remaining balance: ${{ number_format($emergencyBilling->remaining_balance ?? 0, 2) }}</p>
            </div>
            @can('update', $emergencyBilling)
            <a href="{{ route('emergency-billings.collect-payment', $emergencyBilling) }}" 
               class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold">
                <i class="fas fa-money-bill-wave mr-2"></i>Collect Payment
            </a>
            @endcan
        </div>
    </div>
    @endif
</div>
@endsection

