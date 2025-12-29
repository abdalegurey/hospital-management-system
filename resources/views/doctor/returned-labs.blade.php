@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">All Returned Lab Results</h1>
                <p class="text-gray-600 mt-1">View all processed lab results with patient information and technician details</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.returned-labs') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone, technician..." 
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
                <a href="{{ route('doctor.returned-labs') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Lab Results Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Lab Result Summary</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Processed By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Processed Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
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
                                    @if($labRequest->labResults->count() > 0)
                                        @foreach($labRequest->labResults->take(2) as $result)
                                            <div class="mb-1">
                                                <span class="font-medium">{{ $result->labTest->test_name ?? 'N/A' }}</span>
                                                @if($result->status)
                                                    <span class="ml-2 px-2 py-0.5 rounded text-xs font-bold
                                                        {{ $result->status === 'Normal' ? 'bg-green-100 text-green-800' : '' }}
                                                        {{ $result->status === 'Abnormal' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                                        {{ $result->status === 'Critical' ? 'bg-red-100 text-red-800' : '' }}">
                                                        {{ $result->status }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if($labRequest->labResults->count() > 2)
                                            <div class="text-xs text-blue-600 mt-1">+{{ $labRequest->labResults->count() - 2 }} more tests</div>
                                        @endif
                                    @else
                                        <span class="text-gray-500">No results available</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($labRequest->labTechnician)
                                    <div class="font-semibold text-gray-900">{{ $labRequest->labTechnician->name }}</div>
                                    <div class="text-xs text-gray-500">Lab Technician</div>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($labRequest->processed_date)
                                    <div>{{ $labRequest->processed_date->format('M d, Y') }}</div>
                                    <div class="text-xs">{{ $labRequest->processed_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @php
                                    $status = $labRequest->getReturnedLabResultStatus();
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $status === 'served' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('lab-requests.show', $labRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View Details & Actions">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('lab-requests.complete-pdf', $labRequest) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="Download Complete PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    @if($labRequest->isServed())
                                    <a href="{{ route('lab-requests.served-details-pdf', $labRequest) }}" 
                                       target="_blank"
                                       class="text-green-600 hover:text-green-900 font-medium" title="Download Served Details PDF">
                                        <i class="fas fa-file-medical"></i>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2 text-gray-400"></i>
                                <div>No returned lab results found</div>
                                <div class="text-sm mt-1">Lab results will appear here once they are processed by lab technicians.</div>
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


