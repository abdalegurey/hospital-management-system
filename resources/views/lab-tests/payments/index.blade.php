@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Lab Test Payments</h1>

    <!-- Revenue Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <!-- Today's Revenue -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Today's Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($todayRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-green-200">{{ $todayCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-day text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- This Month's Revenue -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">This Month</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($monthRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-blue-200">{{ $monthCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-alt text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- This Year's Revenue -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">This Year</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($yearRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-200">{{ $yearCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Pending Payments -->
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Pending Payments</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($pendingAmount, 2) }}</p>
                    <p class="text-xs mt-2 text-orange-200">{{ $pendingCount }} requests</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-hourglass-half text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('lab-tests.payments.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Month Filter</label>
                <input type="month" name="month_filter" value="{{ $filters['month_filter'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                       placeholder="YYYY-MM">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                    <option value="Paid" {{ ($filters['payment_status'] ?? '') === 'Paid' ? 'selected' : '' }}>Paid</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search Patient</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                       placeholder="Patient name..." 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('lab-tests.payments.index') }}" 
                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>

        <!-- Filtered Results Summary -->
        @if(!empty($filters['date_from']) || !empty($filters['date_to']) || !empty($filters['month_filter']))
        <div class="mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <p class="text-sm font-medium text-blue-800">
                <i class="fas fa-info-circle mr-2"></i>
                Filtered Results: <strong>{{ $filteredCount }} payments</strong> totaling 
                <strong>₹{{ number_format($filteredRevenue, 2) }}</strong>
                @if($filteredCount > 0)
                    (Avg: ₹{{ number_format($avgPayment, 2) }})
                @endif
            </p>
        </div>
        @endif
    </div>

    <!-- Lab Test Payments Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Request ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tests</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Test Fee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Requested By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Request Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($labRequests as $request)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                #{{ $request->id }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $request->patient->first_name }} {{ $request->patient->last_name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <div class="max-w-xs">
                                    @php
                                        $testDetails = $request->tests;
                                        $testNames = $testDetails->pluck('test_name')->take(2)->implode(', ');
                                    @endphp
                                    {{ $testNames ?: ($request->custom_test_name ?? '—') }}
                                    @if($testDetails instanceof \Illuminate\Support\Collection && $testDetails->count() > 2)
                                        <span class="text-blue-600">+{{ $testDetails->count() - 2 }} more</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-green-600">
                                ₹{{ number_format($request->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($request->doctor)
                                    Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $request->requested_at ? $request->requested_at->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($request->payment_status === 'Paid')
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>Paid
                                    </span>
                                    @if($request->paid_at)
                                        <p class="text-xs text-gray-500 mt-1">{{ $request->paid_at->format('M d, Y') }}</p>
                                    @endif
                                @elseif($request->payment_status === 'Pending Payment')
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-hourglass-half mr-1"></i>Pending Payment
                                    </span>
                                @else
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        <i class="fas fa-exclamation-circle mr-1"></i>Unpaid
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="text-blue-600 hover:text-blue-900 whitespace-nowrap">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </a>
                                    
                                    @if(in_array($request->payment_status, ['Unpaid', 'Pending Payment']) && (auth()->user()->role === 'Receptionist' || auth()->user()->role === 'Admin'))
                                        <a href="{{ route('lab-requests.payment', $request) }}" 
                                           class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 whitespace-nowrap">
                                            <i class="fas fa-dollar-sign mr-1"></i>Process Payment
                                        </a>
                                        <form action="{{ route('lab-requests.mark-paid', $request) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 whitespace-nowrap"
                                                    onclick="return confirm('Mark this lab request as paid?');">
                                                <i class="fas fa-check mr-1"></i>Mark as Paid
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('lab-requests.request-pdf', $request) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 whitespace-nowrap">
                                        <i class="fas fa-file-pdf mr-1"></i>PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg font-medium">No lab test payments found</p>
                                    <p class="text-gray-400 text-sm mt-2">All lab tests have been paid or no requests have been made</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
            {{ $labRequests->appends($filters)->links() }}
        </div>
    </div>

    <!-- Receptionist Responsibilities -->
    <div class="mt-6 bg-blue-50 border-l-4 border-blue-400 p-6 rounded">
        <div class="flex items-start">
            <div class="flex-shrink-0">
                <i class="fas fa-info-circle text-blue-400 text-2xl"></i>
            </div>
            <div class="ml-3">
                <h3 class="text-lg font-medium text-blue-900">Receptionist Responsibilities</h3>
                <div class="mt-2 text-sm text-blue-700">
                    <ul class="list-disc list-inside space-y-1">
                        <li>View lab test requests submitted by doctors</li>
                        <li>Mark requests as "Paid" once payment is received</li>
                        <li>Generate payment receipts (PDF)</li>
                        <li>Track daily, monthly, and yearly lab revenue</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
