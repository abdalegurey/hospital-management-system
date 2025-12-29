@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">☢️ Radiologist Dashboard</h1>
                <p class="text-gray-500 mt-1">Track radiology requests, results, and statistics.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('radiology.requests.queue') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700">
                    <i class="fas fa-clipboard-list mr-2"></i>Requests Queue
                </a>
                <a href="{{ route('radiology.results.history') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700">
                    <i class="fas fa-file-medical-alt mr-2"></i>Results History
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Requests in Queue -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Pending Requests</p>
                        <p class="text-3xl font-bold mt-2">{{ $stats['total_requests'] }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-clipboard-list text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Completed Today -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">Completed Today</p>
                        <p class="text-3xl font-bold mt-2">{{ $stats['completed_today'] }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Completed This Month -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">Completed This Month</p>
                        <p class="text-3xl font-bold mt-2">{{ $stats['completed_month'] }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Final Results -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Total Final Results</p>
                        <p class="text-3xl font-bold mt-2">{{ $stats['final_results'] }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-file-medical-alt text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters and PDF Export -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
                <h2 class="text-xl font-bold text-gray-900">Statistics & Reports</h2>
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap gap-3">
                    <select name="date_range" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="daily" @selected($dateRange === 'daily')>Daily</option>
                        <option value="monthly" @selected($dateRange === 'monthly')>Monthly</option>
                        <option value="yearly" @selected($dateRange === 'yearly')>Yearly</option>
                        <option value="custom" @selected($dateRange === 'custom')>Custom Range</option>
                    </select>
                    @if($dateRange === 'monthly' || $dateRange === 'yearly')
                    <select name="month" class="px-4 py-2 border border-gray-300 rounded-lg">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected($selectedMonth == $m)>{{ Carbon\Carbon::create(null, $m, 1)->format('F') }}</option>
                        @endfor
                    </select>
                    @endif
                    <input type="number" name="year" value="{{ $selectedYear }}" min="2020" max="{{ now()->year }}" class="px-4 py-2 border border-gray-300 rounded-lg w-24">
                    @if($dateRange === 'custom')
                    <input type="date" name="start_date" value="{{ $startDate }}" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <input type="date" name="end_date" value="{{ $endDate }}" class="px-4 py-2 border border-gray-300 rounded-lg">
                    @endif
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('dashboard.radiology-pdf', request()->all()) }}" target="_blank" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                    </a>
                </form>
            </div>

            <!-- Monthly Breakdown Chart -->
            <div class="mt-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Monthly Breakdown (Last 12 Months)</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Month</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Requests</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Results</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Final Results</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($monthlyBreakdown as $month)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $month['month'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">{{ $month['requests'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">{{ $month['results'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-green-600 font-semibold">{{ $month['final_results'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Requests Queue -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-gray-900">Recent Requests in Queue</h2>
                <a href="{{ route('radiology.requests.queue') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            @if($recentRequests->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Priority</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($recentRequests as $request)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#{{ $request->id }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ optional($request->patient)->first_name }} {{ optional($request->patient)->last_name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ optional($request->radiologyTest)->test_name ?? optional($request->radiologyTest)->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    {{ $request->priority === 'Emergency' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $request->priority === 'Urgent' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $request->priority === 'Routine' ? 'bg-blue-100 text-blue-800' : '' }}">
                                    {{ $request->priority }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('radiology.results.create', $request) }}" class="text-green-600 hover:text-green-900">
                                    <i class="fas fa-file-medical-alt"></i> Submit Results
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-gray-500 text-center py-8">No pending requests in queue.</p>
            @endif
        </div>

        <!-- Recent Completed Results -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-gray-900">Recent Completed Results</h2>
                <a href="{{ route('radiology.results.history') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            @if($recentResults->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Reported Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($recentResults as $result)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#{{ optional($result->request)->id ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ optional($result->request)->patient->first_name ?? 'N/A' }} {{ optional($result->request)->patient->last_name ?? '' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ optional($result->request)->radiologyTest->test_name ?? optional($result->request)->radiologyTest->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    {{ $result->report_status === 'Final' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $result->report_status === 'Preliminary' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $result->report_status === 'Draft' ? 'bg-gray-100 text-gray-800' : '' }}">
                                    {{ $result->report_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center text-sm text-gray-600">
                                {{ $result->reported_at ? $result->reported_at->format('M d, Y') : 'N/A' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-gray-500 text-center py-8">No completed results yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection





















