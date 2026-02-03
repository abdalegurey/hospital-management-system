@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">New Radiology Request (After Returned Radiology)</h1>
                <p class="text-gray-600 mt-1">Create follow-up radiology requests based on returned radiology results</p>
            </div>
            <div>
                <a href="{{ route('doctor.returned-radiology-results') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Returned Radiology Results
                </a>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="bg-teal-50 border-l-4 border-teal-500 p-4 mb-6 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-teal-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-teal-700">
                        <strong>Based on Returned Radiology Result:</strong> These patients have returned radiology results that require follow-up imaging. 
                        When creating a new radiology request, the system will automatically link it to the previous returned radiology result.
                    </p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.new-radiology-after-radiology') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone..." 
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
                <a href="{{ route('doctor.new-radiology-after-radiology') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Existing Radiology Requests Section -->
        @if(isset($radiologyRequests) && $radiologyRequests->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-teal-50 px-6 py-4 border-b border-teal-200">
                <h2 class="text-lg font-semibold text-teal-900">
                    <i class="fas fa-x-ray mr-2"></i>Existing Radiology Requests ({{ $radiologyRequests->total() }})
                </h2>
                <p class="text-sm text-teal-700 mt-1">Radiology requests already created from returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Priority</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($radiologyRequests as $radiologyRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $radiologyRequest->id }}</span>
                                @if($radiologyRequest->request_number)
                                    <div class="text-xs text-gray-500">{{ $radiologyRequest->request_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($radiologyRequest->returnedRadiologyResult)
                                    <span class="font-semibold text-gray-900">#{{ $radiologyRequest->returnedRadiologyResult->id }}</span>
                                    @if($radiologyRequest->returnedRadiologyResult->request)
                                        <div class="text-xs text-gray-500">Request: #{{ $radiologyRequest->returnedRadiologyResult->request->id }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($radiologyRequest->patient)
                                    <div class="font-semibold text-gray-900">{{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $radiologyRequest->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $radiologyRequest->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($radiologyRequest->radiologyTest)
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->priority === 'Emergency' ? 'bg-red-100 text-red-800' : 
                                       ($radiologyRequest->priority === 'Urgent' ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ $radiologyRequest->priority }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : 
                                       ($radiologyRequest->payment_status === 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->status === 'Completed' ? 'bg-green-100 text-green-800' : 
                                       ($radiologyRequest->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : 
                                       ($radiologyRequest->status === 'Cancelled' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800')) }}">
                                    {{ $radiologyRequest->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <div class="font-medium">{{ $radiologyRequest->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $radiologyRequest->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition" 
                                       title="View Radiology Request">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) || (auth()->user()->role === 'Doctor' && $radiologyRequest->doctor_id === auth()->user()->doctor->id))
                                    <a href="{{ route('radiology.requests.edit', $radiologyRequest) }}" 
                                       class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition" 
                                       title="Edit Radiology Request">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif
                                    <form action="{{ route('radiology.requests.destroy', $radiologyRequest) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this radiology request? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="{{ route('doctor.new-radiology-after-radiology') }}">
                                        <button type="submit" 
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition" 
                                                title="Delete Radiology Request">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($radiologyRequests->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $radiologyRequests->appends($filters)->links() }}
                </div>
            @endif
        </div>
        @endif

        <!-- Radiology Results Section (for creating new radiology requests) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-x-ray mr-2"></i>Radiology Results Available for New Request ({{ $results->total() }})
                </h2>
                <p class="text-sm text-gray-700 mt-1">Create new radiology requests based on returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiologist</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reported Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($results as $result)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $result->id }}</span>
                                @if($result->request)
                                    <div class="text-xs text-gray-500">Request: #{{ $result->request->id }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($result->request && $result->request->patient)
                                    <div class="font-semibold text-gray-900">{{ $result->request->patient->first_name }} {{ $result->request->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $result->request->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $result->request->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($result->request && $result->request->radiologyTest)
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $result->request->radiologyTest->test_name ?? $result->request->radiologyTest->name ?? 'N/A' }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($result->radiologist)
                                    <div class="font-medium text-gray-900">
                                        Dr. {{ $result->radiologist->first_name ?? 'N/A' }} {{ $result->radiologist->last_name ?? '' }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($result->reported_at)
                                    <div class="font-medium">{{ $result->reported_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $result->reported_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">Not reported</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $result->report_status === 'Final' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' }}">
                                    {{ $result->report_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                @if($result->request && $result->request->patient)
                                    <a href="{{ route('radiology.requests.create', ['patient_id' => $result->request->patient_id, 'doctor_id' => auth()->user()->doctor->id, 'returned_radiology_result_id' => $result->id]) }}" 
                                       class="px-4 py-2 bg-teal-600 text-white text-sm font-medium rounded hover:bg-teal-700 transition" 
                                       title="Create New Radiology Request Based on This Result">
                                        <i class="fas fa-x-ray mr-1"></i>New Radiology Request
                                    </a>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No patients found</p>
                                    <p class="text-sm mt-2">No returned radiology results available for new radiology requests.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($results->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $results->appends($filters)->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

