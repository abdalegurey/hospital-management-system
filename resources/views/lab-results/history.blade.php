@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Lab Results History</h1>
                <p class="text-sm text-gray-600 mt-1">Review completed lab results with powerful filtering and search tools.</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('lab-requests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Requests
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white shadow rounded-lg p-5 border-l-4 border-blue-500">
                <p class="text-sm text-gray-500">Total Results</p>
                <p class="text-3xl font-bold text-blue-600 mt-1">{{ $summary['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-5 border-l-4 border-green-500">
                <p class="text-sm text-gray-500">Normal</p>
                <p class="text-3xl font-bold text-green-600 mt-1">{{ $summary['normal'] ?? 0 }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-5 border-l-4 border-yellow-500">
                <p class="text-sm text-gray-500">Abnormal</p>
                <p class="text-3xl font-bold text-yellow-600 mt-1">{{ $summary['abnormal'] ?? 0 }}</p>
            </div>
            <div class="bg-white shadow rounded-lg p-5 border-l-4 border-red-500">
                <p class="text-sm text-gray-500">Critical</p>
                <p class="text-3xl font-bold text-red-600 mt-1">{{ $summary['critical'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <form method="GET" action="{{ route('lab-results.history') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Patient, doctor, test, request #"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>All</option>
                        <option value="Normal" @selected(($filters['status'] ?? '') === 'Normal')>Normal</option>
                        <option value="Abnormal" @selected(($filters['status'] ?? '') === 'Abnormal')>Abnormal</option>
                        <option value="Critical" @selected(($filters['status'] ?? '') === 'Critical')>Critical</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Quick Range</label>
                    <select name="period" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">Custom</option>
                        <option value="today" @selected(($filters['period'] ?? '') === 'today')>Today</option>
                        <option value="week" @selected(($filters['period'] ?? '') === 'week')>This Week</option>
                        <option value="month" @selected(($filters['period'] ?? '') === 'month')>This Month</option>
                        <option value="year" @selected(($filters['period'] ?? '') === 'year')>This Year</option>
                    </select>
                </div>
                <div class="md:col-span-5 flex flex-wrap gap-3 justify-end mt-2">
                    <a href="{{ route('lab-results.history') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">
                        Reset
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Table -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-semibold text-gray-800 flex items-center">
                    <i class="fas fa-history mr-2 text-blue-500"></i>Results
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Request #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Doctor / Requested By</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Test</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Result</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Completed At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Technician</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($labResults as $result)
                            <tr class="hover:bg-blue-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-semibold text-blue-600">#{{ $result->labRequest->id }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-gray-900">
                                        {{ optional($result->labRequest->patient)->first_name }} {{ optional($result->labRequest->patient)->last_name }}
                                    </div>
                                    <div class="text-xs text-gray-500">ID: {{ optional($result->labRequest->patient)->id ?? '—' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($result->labRequest->doctor)
                                        <div class="font-semibold text-gray-900">Dr. {{ $result->labRequest->doctor->first_name }} {{ $result->labRequest->doctor->last_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $result->labRequest->doctor->specialization }}</div>
                                    @elseif($result->labRequest->receptionist)
                                        <div class="font-semibold text-gray-900">{{ $result->labRequest->receptionist->name }}</div>
                                        <div class="text-xs text-gray-500">Receptionist</div>
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900">
                                        {{ (int) ($result->tests_count ?? 1) }} test(s)
                                    </div>
                                    <div class="text-xs text-gray-500">Grouped by lab request</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900">
                                        {{ $result->labRequest->result_summary ? \Illuminate\Support\Str::limit($result->labRequest->result_summary, 60) : 'Completed results available' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $status = $result->group_status ?? $result->status ?? 'Pending';
                                        $statusBreakdown = [];
                                        if ((int) ($result->critical_count ?? 0) > 0) {
                                            $statusBreakdown[] = ((int) $result->critical_count) . ' Critical';
                                        }
                                        if ((int) ($result->abnormal_count ?? 0) > 0) {
                                            $statusBreakdown[] = ((int) $result->abnormal_count) . ' Abnormal';
                                        }
                                        if ((int) ($result->normal_count ?? 0) > 0) {
                                            $statusBreakdown[] = ((int) $result->normal_count) . ' Normal';
                                        }
                                    @endphp
                                    @if(!empty($statusBreakdown))
                                        <div class="text-sm font-semibold text-gray-800">
                                            {{ implode(', ', $statusBreakdown) }}
                                        </div>
                                        <div class="text-xs text-gray-500 mt-1">Grouped request status</div>
                                    @else
                                        <span class="text-xs font-semibold text-gray-600">{{ $status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-gray-900">
                                        {{ optional($result->labRequest->completed_at ?? $result->completed_at)->format('M d, Y') ?? '—' }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ optional($result->labRequest->completed_at ?? $result->completed_at)->format('h:i A') ?? '' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-gray-900">{{ optional($result->technician)->name ?? '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-center gap-2">
                                        <a href="{{ route('lab-requests.view-results', $result->labRequest) }}"
                                           class="inline-flex items-center px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-xs font-semibold">
                                            <i class="fas fa-eye mr-1"></i>View
                                        </a>
                                        @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician', 'Admin', 'admin'], true))
                                        <a href="{{ route('lab-results.create', $result->labRequest) }}"
                                           class="inline-flex items-center px-3 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 text-xs font-semibold">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        @endif
                                        <a href="{{ route('lab-requests.results-pdf', $result->labRequest) }}"
                                           class="inline-flex items-center px-3 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 text-xs font-semibold">
                                            <i class="fas fa-file-pdf mr-1"></i>PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                                        <p class="text-gray-500 text-lg font-medium">No lab results found</p>
                                        <p class="text-gray-400 text-sm mt-2">Try adjusting your filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $labResults->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

