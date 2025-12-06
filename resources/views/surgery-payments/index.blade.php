@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Surgery Payments</h1>
                <p class="text-gray-600 mt-1">Collect payments for surgeries awaiting payment</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('surgery-payments.history') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-history mr-2"></i>Payment History
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('surgery-payments.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Surgery, patient...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="pending" @selected(($filters['payment_status'] ?? '') === 'pending')>Unpaid</option>
                        <option value="partially_paid" @selected(($filters['payment_status'] ?? '') === 'partially_paid')>Partial</option>
                        <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>Paid</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Surgeries Awaiting Payment -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        @php
                            $finalAmount = ($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0);
                            $amountPaid = $surgery->amount_paid ?? 0;
                            $balanceDue = max(0, $finalAmount - $amountPaid);
                            $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                            $statusBadge = match($paymentStatus) {
                                'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                'partially_paid' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $surgery->surgery_type }}</div>
                                @if($surgery->description)
                                    <div class="text-sm text-gray-500">{{ Str::limit($surgery->description, 40) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $surgery->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-bold text-gray-900">Total: ${{ number_format($finalAmount, 2) }}</div>
                                @if($amountPaid > 0)
                                    <div class="text-sm text-green-600 font-semibold">Paid: ${{ number_format($amountPaid, 2) }}</div>
                                @endif
                                @if($balanceDue > 0.01)
                                    <div class="text-sm text-red-600 font-semibold">Due: ${{ number_format($balanceDue, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                    <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $surgery->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex items-center gap-2 justify-center">
                                    <a href="{{ route('surgery-payments.show', $surgery) }}" 
                                       class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                        <i class="fas fa-money-bill-wave mr-1"></i>{{ $paymentStatus === 'paid' ? 'View' : 'Collect Payment' }}
                                    </a>
                                    <a href="{{ route('surgeries.letter-print', $surgery) }}" 
                                       target="_blank"
                                       class="px-3 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700"
                                       title="Print Letter">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                    <a href="{{ route('surgeries.invoice-print', $surgery) }}" 
                                       target="_blank"
                                       class="px-3 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                                       title="View / Print Invoice">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-check-circle text-4xl mb-2 text-green-500"></i>
                                <div>No surgeries awaiting payment</div>
                            </td>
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


