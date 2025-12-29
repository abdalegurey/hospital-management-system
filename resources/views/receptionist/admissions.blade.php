@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Admission Billing Management</h1>
                <p class="text-gray-500 mt-1">Manage inpatient admissions and process payments</p>
            </div>
            <a href="{{ route('admissions.create') }}" class="px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>New Admission
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-semibold">Active Admissions</h3>
                    <i class="fas fa-hospital-user text-2xl opacity-80"></i>
                </div>
                <p class="text-3xl font-bold">{{ $activeAdmissions }}</p>
                <p class="text-sm opacity-90 mt-1">Currently admitted</p>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-semibold">Outstanding Balance</h3>
                    <i class="fas fa-exclamation-circle text-2xl opacity-80"></i>
                </div>
                <p class="text-3xl font-bold">₹{{ number_format($totalOutstanding, 2) }}</p>
                <p class="text-sm opacity-90 mt-1">Total unpaid</p>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-semibold">Today's Income</h3>
                    <i class="fas fa-calendar-day text-2xl opacity-80"></i>
                </div>
                <p class="text-3xl font-bold">₹{{ number_format($todayIncome, 2) }}</p>
                <p class="text-sm opacity-90 mt-1">Admission payments</p>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-semibold">Monthly Income</h3>
                    <i class="fas fa-calendar-alt text-2xl opacity-80"></i>
                </div>
                <p class="text-3xl font-bold">₹{{ number_format($monthlyIncome, 2) }}</p>
                <p class="text-sm opacity-90 mt-1">{{ now()->format('F Y') }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-6 p-4">
            <form method="GET" action="{{ route('receptionist.admissions') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Status Filter</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected($statusFilter === 'all')>All Status</option>
                        <option value="admitted" @selected($statusFilter === 'admitted')>Currently Admitted</option>
                        <option value="discharged" @selected($statusFilter === 'discharged')>Discharged</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Filter</label>
                    <select name="payment" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected($paymentFilter === 'all')>All Payment Status</option>
                        <option value="paid" @selected($paymentFilter === 'paid')>Paid</option>
                        <option value="partial" @selected($paymentFilter === 'partial')>Partial</option>
                        <option value="unpaid" @selected($paymentFilter === 'unpaid')>Unpaid</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Admissions Table -->
        <div class="bg-white rounded-lg shadow border border-gray-100">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-xl font-bold text-gray-900">Admission Records</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Ward/Bed</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Admitted</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Nights</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($admissions as $admission)
                        @php
                            $billing = $admission->billing;
                            $paymentBadge = match($billing['payment_status']) {
                                'Paid' => ['bg-green-100 text-green-800', 'fa-check-circle'],
                                'Partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half'],
                                default => ['bg-red-100 text-red-800', 'fa-exclamation-circle'],
                            };
                            $statusBadge = match($admission->status) {
                                'Admitted', 'Under Observation' => ['bg-blue-100 text-blue-800', 'fa-hospital-user'],
                                'Discharged' => ['bg-gray-100 text-gray-800', 'fa-sign-out-alt'],
                                default => ['bg-purple-100 text-purple-800', 'fa-info-circle'],
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">{{ $admission->patient->patient_id }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                {{ $admission->ward->name ?? 'N/A' }}<br>
                                <span class="text-xs">Bed {{ $admission->bed_number ?? 'N/A' }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                {{ $admission->admission_date->format('M d, Y') }}<br>
                                <span class="text-xs text-gray-500">{{ $admission->admission_date->format('h:i A') }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-center">
                                {{ $billing['nights'] }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                    <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $admission->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-bold text-blue-600">
                                ₹{{ number_format($billing['total_amount'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                ₹{{ number_format($billing['amount_paid'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-bold {{ $billing['balance'] > 0 ? 'text-red-600' : 'text-gray-600' }}">
                                ₹{{ number_format($billing['balance'], 2) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $paymentBadge[0] }}">
                                    <i class="fas {{ $paymentBadge[1] }} mr-1"></i>{{ $billing['payment_status'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <a href="{{ route('admissions.billing', $admission) }}" class="inline-flex items-center px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 transition">
                                    <i class="fas fa-file-invoice-dollar mr-1"></i>Bill
                                </a>
                                @if($billing['balance'] > 0)
                                <a href="{{ route('admissions.payment', $admission) }}" class="inline-flex items-center px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 transition">
                                    <i class="fas fa-money-bill mr-1"></i>Pay
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-hospital-user text-5xl mb-4"></i>
                                <p class="text-lg">No admissions found</p>
                                <p class="text-sm">Try adjusting your filters or create a new admission</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($admissions->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $admissions->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection















