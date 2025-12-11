@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Radiology Results History</h1>
                <p class="text-gray-600 mt-1">View all submitted radiology results</p>
            </div>
            <div>
                <a href="{{ route('radiology.requests.queue') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition mr-2">
                    <i class="fas fa-clipboard-list mr-2"></i>Back to Queue
                </a>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('radiology.results.history') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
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
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Report Status</label>
                    <select name="report_status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Draft" @selected(($filters['report_status'] ?? '') === 'Draft')>Draft</option>
                        <option value="Preliminary" @selected(($filters['report_status'] ?? '') === 'Preliminary')>Preliminary</option>
                        <option value="Final" @selected(($filters['report_status'] ?? '') === 'Final')>Final</option>
                        <option value="Amended" @selected(($filters['report_status'] ?? '') === 'Amended')>Amended</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('radiology.results.history') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Results Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reported Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Report Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($results as $result)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $result->request->id ?? 'N/A' }}</span>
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
                                    {{ $result->report_status === 'Final' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $result->report_status === 'Preliminary' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $result->report_status === 'Draft' ? 'bg-gray-100 text-gray-800' : '' }}
                                    {{ $result->report_status === 'Amended' ? 'bg-blue-100 text-blue-800' : '' }}">
                                    {{ $result->report_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                @if($result->request)
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $result->request) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition" 
                                       title="View Details">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </a>
                                    @if(in_array(auth()->user()->role, ['Radiologist', 'Admin']))
                                        @if(auth()->user()->role === 'Admin' || (auth()->user()->role === 'Radiologist' && auth()->user()->doctor && $result->radiologist_id == auth()->user()->doctor->id))
                                        <a href="{{ route('radiology.results.edit', $result) }}" 
                                           class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition" 
                                           title="Edit Result">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        @endif
                                    @endif
                                    @if($result->report_status === 'Final')
                                    <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $result->request->id]) }}" 
                                       target="_blank"
                                       class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition" 
                                       title="Print PDF">
                                        <i class="fas fa-file-pdf mr-1"></i>PDF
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
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-file-medical-alt text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No radiology results found</p>
                                    <p class="text-sm mt-2">No results have been submitted yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($results->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $results->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

