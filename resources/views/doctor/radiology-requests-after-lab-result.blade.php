@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Radiology Requests After Lab Result</h1>
                <p class="text-gray-600 mt-1">View all radiology requests made after lab results were returned</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.radiology-requests-after-lab-result') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, test name..." 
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
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-1"></i>Filter
                    </button>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('doctor.radiology-requests-after-lab-result') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Tests</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow Up</th>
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
                                @if($radiologyRequest->patient)
                                    <div class="font-semibold text-gray-900">{{ $radiologyRequest->patient->first_name ?? '' }} {{ $radiologyRequest->patient->last_name ?? '' }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $radiologyRequest->patient_id }}</div>
                                    @if($radiologyRequest->patient->phone)
                                        <div class="text-xs text-blue-600 mt-1">
                                            <i class="fas fa-phone-alt mr-1"></i>{{ $radiologyRequest->patient->phone }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500">Patient not found</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    @if($radiologyRequest->radiologyTests && $radiologyRequest->radiologyTests->count() > 0)
                                        @foreach($radiologyRequest->radiologyTests->take(2) as $test)
                                            <div class="mb-1">
                                                <span class="font-medium">{{ $test->test_name ?? $test->name ?? 'N/A' }}</span>
                                            </div>
                                        @endforeach
                                        @if($radiologyRequest->radiologyTests->count() > 2)
                                            <div class="text-xs text-blue-600 mt-1">+{{ $radiologyRequest->radiologyTests->count() - 2 }} more tests</div>
                                        @endif
                                    @elseif($radiologyRequest->radiologyTest)
                                        <span class="font-medium">{{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}</span>
                                    @else
                                        <span class="text-gray-500">No tests listed</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div>{{ $radiologyRequest->created_at->format('M d, Y') }}</div>
                                <div class="text-xs">{{ $radiologyRequest->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $statusClass = match(strtolower($radiologyRequest->status ?? '')) {
                                        'completed' => 'bg-green-100 text-green-800',
                                        'in_progress' => 'bg-blue-100 text-blue-800',
                                        'scheduled' => 'bg-yellow-100 text-yellow-800',
                                        'pending' => 'bg-gray-100 text-gray-800',
                                        'cancelled' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                    {{ ucfirst($radiologyRequest->status ?? 'Pending') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($radiologyRequest->followUp)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar-check mr-1"></i>Follow Up
                                    </span>
                                    @if($radiologyRequest->followUp->follow_up_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $radiologyRequest->followUp->follow_up_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500 text-sm">No Follow Up</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('radiology.requests.edit', $radiologyRequest) }}"
                                       class="text-green-600 hover:text-green-900 font-medium" title="Edit Request">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-x-ray text-4xl mb-2 text-gray-400"></i>
                                <div>No radiology requests found</div>
                                <div class="text-sm mt-1">Radiology requests created after viewing lab results will appear here.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($radiologyRequests->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $radiologyRequests->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

