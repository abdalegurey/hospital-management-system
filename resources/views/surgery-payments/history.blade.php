@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📋 Surgery Payment History</h1>
                <p class="text-gray-600 mt-1">View all completed surgery payments</p>
            </div>
            <a href="{{ route('surgery-payments.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Payments
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgery-payments.history') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Surgery, patient...">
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
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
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
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Final Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Method</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $surgery->surgery_type }}</div>
                            </td>
                            <td class="px-6 py-4">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</td>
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
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded bg-blue-100 text-blue-800">
                                    {{ ucfirst(str_replace('_', ' ', $surgery->payment_method ?? 'N/A')) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('surgeries.show', $surgery) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('surgeries.pdf', $surgery) }}" class="text-red-600 hover:text-red-800" title="PDF Receipt">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">No payment history found</td>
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


