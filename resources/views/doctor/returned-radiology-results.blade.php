@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Returned Radiology Results</h1>
                <p class="text-gray-600 mt-1">View all completed radiology results returned by radiologists for your patients</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.returned-radiology-results') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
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
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-1"></i>Filter
                    </button>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('doctor.returned-radiology-results') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Radiology Results Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiologist</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reported Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($radiologyResults as $result)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ optional($result->request)->id ?? 'N/A' }}</span>
                                @if($result->request && $result->request->request_number)
                                    <div class="text-xs text-gray-500">{{ $result->request->request_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if($result->request && $result->request->patient)
                                        {{ $result->request->patient->first_name }} {{ $result->request->patient->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">ID: #{{ optional($result->request)->patient_id ?? 'N/A' }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ optional($result->request)->patient->phone ?? 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">
                                    @if($result->request && $result->request->radiologyTest)
                                        {{ $result->request->radiologyTest->test_name ?? $result->request->radiologyTest->name ?? 'N/A' }}
                                    @elseif($result->radiologyTest)
                                        {{ $result->radiologyTest->test_name ?? $result->radiologyTest->name ?? 'N/A' }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                @if($result->request && $result->request->radiologyTest && $result->request->radiologyTest->department)
                                    <div class="text-xs text-gray-500 mt-1">
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                            {{ $result->request->radiologyTest->department->name }}
                                        </span>
                                    </div>
                                @endif
                                {{-- Show report status badge --}}
                                @if($result->report_status)
                                <div class="text-xs mt-1">
                                    <span class="px-2 py-0.5 rounded-full font-semibold
                                        {{ $result->report_status === 'Final' ? 'bg-green-100 text-green-800' : '' }}
                                        {{ $result->report_status === 'Preliminary' ? 'bg-orange-100 text-orange-800' : '' }}
                                        {{ $result->report_status === 'Draft' ? 'bg-gray-100 text-gray-800' : '' }}">
                                        {{ $result->report_status }}
                                    </span>
                                </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($result->radiologist)
                                    <div class="font-medium text-gray-900">
                                        Dr. {{ $result->radiologist->first_name ?? 'N/A' }} {{ $result->radiologist->last_name ?? '' }}
                                    </div>
                                    @if($result->technician)
                                    <div class="text-xs text-gray-500 mt-1">
                                        Tech: {{ $result->technician->name ?? 'N/A' }}
                                    </div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($result->reported_at)
                                    <div class="font-medium">{{ $result->reported_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $result->reported_at->format('h:i A') }}</div>
                                @elseif($result->study_date || $result->study_time)
                                    {{-- Show study date/time if reported_at is null --}}
                                    @php
                                        $displayDate = $result->study_time ?? $result->study_date ?? $result->created_at;
                                    @endphp
                                    <div class="font-medium">{{ $displayDate->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $displayDate->format('h:i A') }}</div>
                                    <div class="text-xs text-orange-500 mt-1">(Preliminary)</div>
                                @else
                                    <div class="font-medium">{{ $result->created_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $result->created_at->format('h:i A') }}</div>
                                @endif
                                @if($result->request && $result->request->requested_at)
                                <div class="text-xs text-gray-500 mt-1">
                                    Requested: {{ $result->request->requested_at->format('M d, Y') }}
                                </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $status = $result->getReturnedRadiologyResultStatus();
                                    $statusClass = $status === 'served' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $statusClass }}">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                @if($result->request)
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('radiology.requests.show', $result->request) }}" 
                                           class="text-blue-600 hover:text-blue-900" title="View Details">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        @if($result->report_status === 'Final')
                                        <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $result->request->id]) }}" 
                                           target="_blank"
                                           class="text-red-600 hover:text-red-900" title="Print PDF">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No radiology results found</p>
                                    <p class="text-sm mt-2">No completed radiology results (Final or Preliminary status) are available for your patients yet.</p>
                                    @if(isset($allResultsCount) && $allResultsCount > 0)
                                        <p class="text-xs mt-2 text-orange-600">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            You have {{ $allResultsCount }} total radiology result(s), but none with Final or Preliminary status.
                                            Results with Draft status are not shown here.
                                        </p>
                                    @else
                                        <p class="text-xs mt-2 text-gray-400">Note: Only results with Final or Preliminary status are shown here. Draft results are not included.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($radiologyResults->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $radiologyResults->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
