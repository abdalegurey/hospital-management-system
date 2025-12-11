@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Radiology Payments</h1>

    <!-- Revenue Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <!-- Today's Revenue -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Today's Revenue</p>
                    <p class="text-3xl font-bold mt-2">${{ number_format($todayRevenue, 2) }}</p>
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
                    <p class="text-3xl font-bold mt-2">${{ number_format($monthRevenue, 2) }}</p>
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
                    <p class="text-3xl font-bold mt-2">${{ number_format($yearRevenue, 2) }}</p>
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
                    <p class="text-3xl font-bold mt-2">${{ number_format($pendingAmount, 2) }}</p>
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
        <form method="GET" action="{{ route('radiology.payments.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="Partial" {{ ($filters['payment_status'] ?? '') === 'Partial' ? 'selected' : '' }}>Partial</option>
                    <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">Showing Unpaid, Partial, and Pending Payment requests</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="Requested" {{ ($filters['status'] ?? '') === 'Requested' ? 'selected' : '' }}>Requested</option>
                    <option value="Pending Payment" {{ ($filters['status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                    <option value="Scheduled" {{ ($filters['status'] ?? '') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="In Progress" {{ ($filters['status'] ?? '') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="Completed" {{ ($filters['status'] ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                       placeholder="Patient name, phone, test..." 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-end gap-2 md:col-span-5">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('radiology.payments.index') }}" 
                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>

        <!-- Filtered Results Summary -->
        @if(!empty($filters['from_date']) || !empty($filters['to_date']) || !empty($filters['payment_status']))
        <div class="mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <p class="text-sm font-medium text-blue-800">
                <i class="fas fa-info-circle mr-2"></i>
                Filtered Results: <strong>{{ $filteredCount }} payments</strong> totaling 
                <strong>${{ number_format($filteredRevenue, 2) }}</strong>
            </p>
        </div>
        @endif
    </div>

    <!-- Radiology Payments Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($radiologyRequests as $radiologyRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $radiologyRequest->id }}</span>
                                @if($radiologyRequest->request_number)
                                    <div class="text-xs text-gray-500">{{ $radiologyRequest->request_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if($radiologyRequest->patient)
                                        {{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">ID: #{{ $radiologyRequest->patient_id ?? 'N/A' }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ optional($radiologyRequest->patient)->phone ?? 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">
                                    @if($radiologyRequest->radiologyTest)
                                        {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                @if($radiologyRequest->radiologyTest && $radiologyRequest->radiologyTest->department)
                                    <div class="text-xs text-gray-500 mt-1">
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                            {{ $radiologyRequest->radiologyTest->department->name }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($radiologyRequest->requested_at)
                                    <div class="font-medium">{{ $radiologyRequest->requested_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $radiologyRequest->requested_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-900">${{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</div>
                                @if($radiologyRequest->discount > 0)
                                    <div class="text-xs text-orange-600">Discount: ${{ number_format($radiologyRequest->discount, 2) }}</div>
                                @endif
                                @if($radiologyRequest->amount_paid > 0)
                                    <div class="text-xs text-green-600">Paid: ${{ number_format($radiologyRequest->amount_paid, 2) }}</div>
                                @endif
                                @if(in_array($radiologyRequest->payment_status, ['Partial', 'Unpaid', 'Pending Payment']))
                                    <div class="text-xs text-red-600">
                                        Balance: ${{ number_format(($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->amount_paid ?? 0), 2) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Pending Payment' ? 'bg-yellow-100 text-yellow-800' : '' }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->status === 'Completed' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : '' }}
                                    {{ $radiologyRequest->status === 'Pending Payment' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $radiologyRequest->status === 'Requested' ? 'bg-gray-100 text-gray-800' : '' }}
                                    {{ !in_array($radiologyRequest->status, ['Completed', 'In Progress', 'Pending Payment', 'Requested']) ? 'bg-gray-100 text-gray-800' : '' }}">
                                    {{ $radiologyRequest->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    @if($radiologyRequest->id)
                                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900" title="Print PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    @endif
                                    @if(in_array($radiologyRequest->payment_status, ['Unpaid', 'Partial', 'Pending Payment']) && in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                                    <a href="{{ route('radiology.requests.payment', $radiologyRequest) }}" 
                                       class="text-green-600 hover:text-green-900" title="Process Payment">
                                        <i class="fas fa-credit-card"></i> Pay
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                <p class="text-lg font-semibold">No radiology requests found</p>
                                <p class="text-sm mt-2">No radiology requests match your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($radiologyRequests->hasPages())
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                {{ $radiologyRequests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

