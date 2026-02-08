@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📋 Surgery Payment History</h1>
                <p class="text-gray-600 mt-1">View all surgery payments (Paid, Unpaid, Partial)</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('surgery-payments.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Payments
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        @if(isset($totalRevenue) && isset($totalSurgeries))
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Revenue</p>
                        <p class="text-2xl font-bold text-green-600">${{ number_format($totalRevenue ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Surgeries</p>
                        <p class="text-2xl font-bold text-blue-600">{{ $totalSurgeries ?? 0 }}</p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-full">
                        <i class="fas fa-procedures text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Paid Surgeries</p>
                        <p class="text-2xl font-bold text-purple-600">{{ $paidSurgeries ?? 0 }}</p>
                    </div>
                    <div class="bg-purple-100 p-3 rounded-full">
                        <i class="fas fa-check-circle text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Filtered Count</p>
                        <p class="text-2xl font-bold text-orange-600">{{ $filteredCount ?? 0 }}</p>
                    </div>
                    <div class="bg-orange-100 p-3 rounded-full">
                        <i class="fas fa-hashtag text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgery-payments.history') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4">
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') === 'Unpaid')>Unpaid</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Methods</option>
                        <option value="cash" @selected(($filters['payment_method'] ?? '') === 'cash')>Cash</option>
                        <option value="card" @selected(($filters['payment_method'] ?? '') === 'card')>Card</option>
                        <option value="mobile" @selected(($filters['payment_method'] ?? '') === 'mobile')>Mobile</option>
                        <option value="bank_transfer" @selected(($filters['payment_method'] ?? '') === 'bank_transfer')>Bank Transfer</option>
                        <option value="insurance" @selected(($filters['payment_method'] ?? '') === 'insurance')>Insurance</option>
                        <option value="other" @selected(($filters['payment_method'] ?? '') === 'other')>Other</option>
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
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('surgery-payments.history') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">Reset</a>
                </div>
            </form>
        </div>

        <!-- Payment History Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Price</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Method</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Financial Account</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $surgery->surgery_type }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $surgery->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                            <td class="px-6 py-4 text-right">${{ number_format($surgery->surgery_cost ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right">
                                @if($surgery->discount > 0)
                                    <span class="text-red-600">-${{ number_format($surgery->discount, 2) }}</span>
                                @else
                                    <span class="text-gray-400">$0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="font-bold text-green-600">${{ number_format($surgery->amount_paid ?? 0, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @php
                                    $finalAmount = $surgery->final_amount;
                                    $amountPaid = $surgery->amount_paid ?? 0;
                                    $balance = max(0, $finalAmount - $amountPaid);
                                @endphp
                                @if($balance > 0.01)
                                    <span class="text-red-600 font-semibold">${{ number_format($balance, 2) }}</span>
                                @else
                                    <span class="text-gray-400">$0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $badgeMap = [
                                        'paid' => ['label' => 'Paid', 'class' => 'bg-green-100 text-green-800', 'icon' => 'fa-check-circle'],
                                        'partially_paid' => ['label' => 'Partial', 'class' => 'bg-orange-100 text-orange-800', 'icon' => 'fa-exclamation-circle'],
                                        'pending' => ['label' => 'Unpaid', 'class' => 'bg-red-100 text-red-800', 'icon' => 'fa-times-circle'],
                                    ];
                                    $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                                    $badge = $badgeMap[$paymentStatus] ?? ['label' => ucfirst($paymentStatus), 'class' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];
                                @endphp
                                <span class="px-2 py-1 text-xs rounded-full font-semibold {{ $badge['class'] }}">
                                    <i class="fas {{ $badge['icon'] }} mr-1"></i>{{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($surgery->payment_method)
                                <span class="px-2 py-1 text-xs rounded bg-blue-100 text-blue-800">
                                    {{ ucfirst(str_replace('_', ' ', $surgery->payment_method)) }}
                                </span>
                                @else
                                <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @php
                                    $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                                    $isPaidOrPartial = in_array($paymentStatus, ['paid', 'partially_paid']);
                                @endphp
                                @if($isPaidOrPartial && $surgery->financialAccount)
                                    <div class="font-medium text-gray-900">{{ $surgery->financialAccount->account_name }}</div>
                                    @if($surgery->financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $surgery->financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('surgeries.show', $surgery) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('surgeries.patient-letter-pdf', $surgery) }}" target="_blank" class="text-green-600 hover:text-green-800" title="Patient Letter (With Signatures)">
                                        <i class="fas fa-user-check"></i>
                                    </a>
                                    <a href="{{ route('surgeries.receptionist-invoice-pdf', $surgery) }}" target="_blank" class="text-purple-600 hover:text-purple-800" title="Receptionist Invoice">
                                        <i class="fas fa-receipt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-500">No payment history found</td>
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
@endsection


