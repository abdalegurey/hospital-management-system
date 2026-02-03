@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Additional Lab Requests</h1>
                <p class="text-gray-600 mt-1">View all secondary/extra lab requests made after initial results were returned</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.additional-labs') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name..." 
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
                <a href="{{ route('doctor.additional-labs') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Additional Lab Requests Table -->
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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Lab Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow Up</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($labRequests as $labRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $labRequest->id }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">ID: #{{ $labRequest->patient_id }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $labRequest->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    @if($labRequest->tests && $labRequest->tests->count() > 0)
                                        @foreach($labRequest->tests->take(2) as $test)
                                            <div class="mb-1">
                                                <span class="font-medium">{{ $test->test_name ?? 'N/A' }}</span>
                                            </div>
                                        @endforeach
                                        @if($labRequest->tests->count() > 2)
                                            <div class="text-xs text-blue-600 mt-1">+{{ $labRequest->tests->count() - 2 }} more tests</div>
                                        @endif
                                    @elseif($labRequest->custom_test_name)
                                        <span class="font-medium">{{ $labRequest->custom_test_name }}</span>
                                    @else
                                        <span class="text-gray-500">No tests listed</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div>{{ $labRequest->created_at->format('M d, Y') }}</div>
                                <div class="text-xs">{{ $labRequest->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $statusClass = match($labRequest->status ?? '') {
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'In Progress' => 'bg-blue-100 text-blue-800',
                                        'Pending Payment' => 'bg-yellow-100 text-yellow-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                    {{ $labRequest->status ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($labRequest->isProcessed())
                                    <span class="px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>Processed
                                    </span>
                                @else
                                    <span class="px-2 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock mr-1"></i>Pending
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($labRequest->followUp)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar-check mr-1"></i>Follow Up
                                    </span>
                                    @if($labRequest->followUp->follow_up_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $labRequest->followUp->follow_up_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500 text-sm">No Follow Up</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('lab-requests.show', $labRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('lab-requests.edit', $labRequest) }}"
                                       class="text-green-600 hover:text-green-900 font-medium" title="Edit Request">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('lab-requests.request-pdf', $labRequest) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <form action="{{ route('lab-requests.destroy', $labRequest) }}" method="POST" onsubmit="return confirm('Delete this lab request?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-gray-600 hover:text-gray-900 font-medium" title="Delete Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-flask text-4xl mb-2 text-gray-400"></i>
                                <div>No additional lab requests found</div>
                                <div class="text-sm mt-1">Additional lab requests will appear here after initial results are processed.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($labRequests->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $labRequests->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection






















