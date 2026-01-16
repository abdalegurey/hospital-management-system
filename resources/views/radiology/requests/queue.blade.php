@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Radiology Requests Queue</h1>
                <p class="text-gray-600 mt-1">Process radiology requests that have been paid</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('radiology.requests.queue') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone, test name, request #..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                    <p class="text-xs text-gray-500 mt-1">Search by patient name, phone, test name, or request number</p>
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
                    <select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Priorities</option>
                        <option value="Emergency" @selected(($filters['priority'] ?? '') === 'Emergency')>Emergency</option>
                        <option value="Urgent" @selected(($filters['priority'] ?? '') === 'Urgent')>Urgent</option>
                        <option value="Routine" @selected(($filters['priority'] ?? '') === 'Routine')>Routine</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status (Optional)</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>All Statuses</option>
                        <option value="Requested" @selected(($filters['status'] ?? '') === 'Requested')>Requested</option>
                        <option value="Scheduled" @selected(($filters['status'] ?? '') === 'Scheduled')>Scheduled</option>
                        <option value="In Progress" @selected(($filters['status'] ?? '') === 'In Progress')>In Progress</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Shows all Paid/Partial requests by default</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('radiology.requests.queue') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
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
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Priority</th>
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
                                @php
                                    // Get all tests - prefer multi-test relationship, fallback to single test
                                    $tests = $radiologyRequest->radiologyTests->count() > 0 
                                        ? $radiologyRequest->radiologyTests 
                                        : ($radiologyRequest->radiologyTest ? collect([$radiologyRequest->radiologyTest]) : collect());
                                @endphp
                                
                                @if($tests->count() > 0)
                                    @foreach($tests as $index => $test)
                                        <div class="text-sm font-medium text-gray-900 {{ $index > 0 ? 'mt-2' : '' }}">
                                            {{ $test->test_name ?? $test->name ?? 'N/A' }}
                                        </div>
                                        @if($test->department)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                                    {{ $test->department->name }}
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach
                                    
                                    @if($tests->count() > 1)
                                        <div class="text-xs text-gray-500 mt-2 font-semibold">
                                            <i class="fas fa-list mr-1"></i>{{ $tests->count() }} tests
                                        </div>
                                    @endif
                                @else
                                    <div class="text-sm font-medium text-gray-900">N/A</div>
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
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->priority === 'Emergency' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $radiologyRequest->priority === 'Urgent' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $radiologyRequest->priority === 'Routine' ? 'bg-blue-100 text-blue-800' : '' }}">
                                    {{ $radiologyRequest->priority }}
                                    @if($radiologyRequest->is_stat) <span class="text-red-500">(STAT)</span> @endif
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('radiology.results.create', $radiologyRequest) }}" 
                                       class="text-green-600 hover:text-green-900" title="Submit Results">
                                        <i class="fas fa-file-medical-alt"></i> Submit Results
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No radiology requests in queue</p>
                                    <p class="text-sm mt-2">All paid requests have been processed, or no requests are ready for processing.</p>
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

