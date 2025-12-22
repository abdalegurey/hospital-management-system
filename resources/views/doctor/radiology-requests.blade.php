@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">My Radiology Requests</h1>
                <p class="text-gray-600 mt-1">View all radiology requests for your patients</p>
            </div>
            <div>
                <a href="{{ route('radiology.requests.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition mr-2">
                    <i class="fas fa-plus mr-2"></i>New Request
                </a>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.radiology-requests') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone, test name..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" 
                           name="from_date" 
                           value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" 
                           name="to_date" 
                           value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Pending" @selected(($filters['status'] ?? '') === 'Pending')>Pending</option>
                        <option value="Requested" @selected(($filters['status'] ?? '') === 'Requested')>Requested</option>
                        <option value="Cancelled" @selected(($filters['status'] ?? '') === 'Cancelled')>Cancelled</option>
                        <option value="Scheduled" @selected(($filters['status'] ?? '') === 'Scheduled')>Scheduled</option>
                        <option value="In Progress" @selected(($filters['status'] ?? '') === 'In Progress')>In Progress</option>
                        <option value="Completed" @selected(($filters['status'] ?? '') === 'Completed')>Completed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Payment Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') === 'Unpaid')>Unpaid</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('doctor.radiology-requests') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Radiology Requests Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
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
                                @if($radiologyRequest->radiologyTest && $radiologyRequest->radiologyTest->code)
                                    <div class="text-xs text-gray-400 mt-1">
                                        Code: {{ $radiologyRequest->radiologyTest->code }}
                                    </div>
                                @endif
                                @if($radiologyRequest->priority)
                                    <div class="text-xs mt-1">
                                        <span class="px-2 py-0.5 rounded 
                                            {{ $radiologyRequest->priority === 'Emergency' ? 'bg-red-100 text-red-800' : '' }}
                                            {{ $radiologyRequest->priority === 'Urgent' ? 'bg-orange-100 text-orange-800' : '' }}
                                            {{ $radiologyRequest->priority === 'Routine' ? 'bg-blue-100 text-blue-800' : '' }}">
                                            {{ $radiologyRequest->priority }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($radiologyRequest->requested_at)
                                    <div class="font-medium">{{ $radiologyRequest->requested_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $radiologyRequest->requested_at->format('h:i A') }}</div>
                                    @if($radiologyRequest->scheduled_at)
                                    <div class="text-xs text-gray-500 mt-1">
                                        Scheduled: {{ $radiologyRequest->scheduled_at->format('M d, Y') }}
                                    </div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($radiologyRequest->status === 'Cancelled')
                                    <div class="space-y-1">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                        @if($radiologyRequest->cancelledBy)
                                            <div class="text-xs text-gray-600 mt-1">
                                                <i class="fas fa-user-times mr-1"></i>By: {{ $radiologyRequest->cancelledBy->name }}
                                            </div>
                                        @endif
                                        @if($radiologyRequest->cancelled_at)
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-calendar-times mr-1"></i>{{ $radiologyRequest->cancelled_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                                        {{ $radiologyRequest->status === 'Completed' ? 'bg-green-100 text-green-800' : '' }}
                                        {{ $radiologyRequest->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : '' }}
                                        {{ $radiologyRequest->status === 'Pending Payment' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                        {{ $radiologyRequest->status === 'Pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                        {{ $radiologyRequest->status === 'Requested' ? 'bg-gray-100 text-gray-800' : '' }}
                                        {{ !in_array($radiologyRequest->status, ['Completed', 'In Progress', 'Pending Payment', 'Pending', 'Requested']) ? 'bg-gray-100 text-gray-800' : '' }}">
                                        {{ $radiologyRequest->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                                @if($radiologyRequest->total_amount)
                                    <div class="text-xs text-gray-500 mt-1">${{ number_format($radiologyRequest->total_amount, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    @if(($radiologyRequest->status !== 'Cancelled') && (auth()->user()->role === 'Doctor' || auth()->user()->role === 'Admin'))
                                    <a href="{{ route('radiology.requests.edit', $radiologyRequest) }}" 
                                       class="text-green-600 hover:text-green-900" title="Edit Request">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    @endif
                                    @if($radiologyRequest->id)
                                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900" title="Print Request PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    @endif
                                    @if($radiologyRequest->result && $radiologyRequest->result->report_status === 'Final')
                                    <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-green-600 hover:text-green-900" title="Print Result PDF">
                                        <i class="fas fa-file-medical-alt"></i> Result
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No radiology requests found</p>
                                    <p class="text-sm mt-2">You haven't created any radiology requests yet.</p>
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
</div>
@endsection

