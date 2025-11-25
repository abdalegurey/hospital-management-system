@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🔬 Lab Technician Dashboard</h1>
                <p class="text-gray-500 mt-1">Track lab requests, results, and revenue at a glance.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('lab-tests-management.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700">
                    <i class="fas fa-database mr-2"></i>Manage Tests
                </a>
                <a href="{{ route('lab-requests.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700">
                    <i class="fas fa-clipboard-list mr-2"></i>Processing Queue
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <x-dashcard title="Active Test Catalog" :value="$stats['lab_tests_active'].' / '.$stats['lab_tests_total']" subtitle="{{ $stats['lab_tests_categories'] }} categories" icon="fas fa-flask text-blue-400"></x-dashcard>
            <x-dashcard title="Requests Today" :value="$stats['requests_today']" subtitle="Week {{ $stats['requests_week'] }} • Month {{ $stats['requests_month'] }}" icon="fas fa-calendar-day text-green-400"></x-dashcard>
            <x-dashcard title="Paid & Processing" :value="$stats['paid_processing']" subtitle="Awaiting Results" icon="fas fa-hourglass-half text-yellow-400"></x-dashcard>
            <x-dashcard title="Completed This Month" :value="$stats['completed_month']" subtitle="Year {{ $stats['completed_year'] }}" icon="fas fa-check-circle text-purple-400"></x-dashcard>
        </div>

        <!-- Revenue Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow p-5">
                <p class="text-sm uppercase text-green-100">Revenue Today</p>
                <p class="text-3xl font-bold mt-2">₹{{ number_format($stats['revenue_today'], 2) }}</p>
            </div>
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow p-5">
                <p class="text-sm uppercase text-blue-100">This Week</p>
                <p class="text-3xl font-bold mt-2">₹{{ number_format($stats['revenue_week'], 2) }}</p>
            </div>
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow p-5">
                <p class="text-sm uppercase text-indigo-100">This Month</p>
                <p class="text-3xl font-bold mt-2">₹{{ number_format($stats['revenue_month'], 2) }}</p>
            </div>
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow p-5">
                <p class="text-sm uppercase text-purple-100">This Year</p>
                <p class="text-3xl font-bold mt-2">₹{{ number_format($stats['revenue_year'], 2) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow p-6">
            <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <input type="hidden" name="role" value="lab_technician">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="In Progress" @selected(($filters['status'] ?? '') === 'In Progress')>In Progress</option>
                        <option value="Completed" @selected(($filters['status'] ?? '') === 'Completed')>Completed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] }}" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] }}" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="flex items-end gap-3">
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700">
                        <i class="fas fa-filter mr-2"></i>Apply
                    </button>
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Processing Queue -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">🧪 Paid Requests Awaiting Results</h2>
                <a href="{{ route('lab-requests.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                    View all
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tests</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Requested</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($processingRequests as $request)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 text-sm font-semibold text-gray-800">#{{ $request->id }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    <div class="font-semibold">{{ $request->patient->first_name }} {{ $request->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">Ref: {{ optional($request->doctor)->first_name ?? '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $request->tests->pluck('test_name')->take(2)->implode(', ') ?: $request->custom_test_name }}
                                    @if($request->tests->count() > 2)
                                        <span class="text-xs text-indigo-500">+{{ $request->tests->count() - 2 }} more</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-green-600 font-semibold">
                                    ₹{{ number_format($request->total_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ $request->requested_at->format('M d, Y') }}
                                    <span class="block text-xs">{{ $request->requested_at->format('h:i A') }}</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="{{ route('lab-results.create', $request) }}" class="inline-flex items-center px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-semibold">
                                        <i class="fas fa-vial mr-2"></i>Enter Results
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-400 text-sm">
                                    <i class="fas fa-clipboard-check text-4xl mb-2"></i>
                                    <p>No paid requests awaiting results.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $processingRequests->withQueryString()->links() }}
            </div>
        </div>

        <!-- Recently Completed Results -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">📄 Recent Lab Results</h2>
                <a href="{{ route('lab-requests.index', ['status' => 'Completed']) }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                    View all completed results
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Request</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Completed</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Summary</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">PDF</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($recentResults as $result)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 text-sm font-semibold text-gray-800">
                                    #{{ $result->id }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    {{ $result->patient->first_name }} {{ $result->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ optional($result->completed_at)->format('M d, Y h:i A') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ \Illuminate\Support\Str::limit($result->result_summary, 80) ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="{{ route('lab-requests.results-pdf', $result) }}" class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 text-sm">
                                        <i class="fas fa-file-pdf mr-2 text-red-500"></i>PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-400 text-sm">
                                    <i class="fas fa-file-medical text-4xl mb-2"></i>
                                    <p>No recent completed results.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $recentResults->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">🔬 Lab Technician Dashboard</h1>
            @php
                $unreadCount = \App\Models\Notification::unreadCountForRole(Auth::id(), Auth::user()->role);
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('notifications.index') }}" 
                   class="flex items-center bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg shadow-lg transition">
                    <i class="fas fa-bell mr-2 text-xl"></i>
                    <span class="font-bold">{{ $unreadCount }} New Notification{{ $unreadCount > 1 ? 's' : '' }}</span>
                </a>
            @endif
        </div>
        
        <!-- Notification Alerts -->
        @php
            // Only show lab request paid notifications for lab technicians (after payment confirmed)
            $unreadNotifications = \App\Models\Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->forRole(Auth::user()->role) // Filter by role - only paid lab requests
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();
        @endphp
        
        @if($unreadNotifications->count() > 0)
            <div class="bg-purple-50 border-l-4 border-purple-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-purple-800 mb-2">
                            <i class="fas fa-bell mr-2"></i>New Lab Requests ({{ $unreadNotifications->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($unreadNotifications as $notification)
                                <div class="bg-white p-3 rounded shadow-sm">
                                    <p class="text-sm text-gray-800">{{ $notification->message }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="ml-4 text-purple-600 hover:text-purple-800 font-medium">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        @endif
        
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <a href="{{ route('lab-tests-management.index') }}" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-database text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Lab Test Data Entry</h3>
                <p class="text-sm opacity-90 mt-1">Manage Test Catalog (CRUD)</p>
            </a>
            <a href="{{ route('lab-requests.index') }}" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-clipboard-list text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Processing Queue</h3>
                <p class="text-sm opacity-90 mt-1">View Paid Lab Requests</p>
            </a>
            <a href="{{ route('lab-tests-management.create') }}" class="bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white rounded-lg p-6 text-center transition shadow-lg transform hover:scale-105">
                <i class="fas fa-plus-circle text-4xl mb-3"></i>
                <h3 class="text-lg font-bold">Add New Test</h3>
                <p class="text-sm opacity-90 mt-1">Create New Lab Test Type</p>
            </a>
        </div>

        <!-- Main Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <!-- Total Lab Tests -->
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Total Lab Tests</p>
                        <p class="text-4xl font-bold text-blue-600 mt-2">{{ $totalLabTests }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $activeLabTests }} Active</p>
                    </div>
                    <i class="fas fa-vials text-5xl text-blue-200"></i>
                </div>
            </div>

            <!-- Pending Results -->
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Pending Results</p>
                        <p class="text-4xl font-bold text-yellow-600 mt-2">{{ $pendingResults }}</p>
                        <p class="text-xs text-gray-500 mt-1">Awaiting Input</p>
                    </div>
                    <i class="fas fa-hourglass-half text-5xl text-yellow-200"></i>
                </div>
            </div>

            <!-- Completed Today -->
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Completed Today</p>
                        <p class="text-4xl font-bold text-green-600 mt-2">{{ $completedToday }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $completedThisMonth }} This Month</p>
                    </div>
                    <i class="fas fa-check-circle text-5xl text-green-200"></i>
                </div>
            </div>

            <!-- Total Completed -->
            <div class="bg-white shadow-lg rounded-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 font-medium">Total Completed</p>
                        <p class="text-4xl font-bold text-purple-600 mt-2">{{ $totalCompleted }}</p>
                        <p class="text-xs text-gray-500 mt-1">All Time</p>
                    </div>
                    <i class="fas fa-award text-5xl text-purple-200"></i>
                </div>
            </div>
        </div>

        <!-- Lab Test Categories & Revenue -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Test Categories -->
            <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between text-white">
                    <div>
                        <h3 class="text-xl font-bold mb-2">📊 Test Categories</h3>
                        <p class="text-5xl font-bold">{{ $labTestCategories }}</p>
                        <p class="text-sm opacity-90 mt-2">Unique test categories available</p>
                    </div>
                    <i class="fas fa-layer-group text-9xl opacity-20"></i>
                </div>
            </div>

            <!-- Monthly Revenue Contribution -->
            <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between text-white">
                    <div>
                        <h3 class="text-xl font-bold mb-2">💰 Monthly Revenue</h3>
                        <p class="text-5xl font-bold">₹{{ number_format($monthlyRevenue, 2) }}</p>
                        <p class="text-sm opacity-90 mt-2">From completed tests this month</p>
                    </div>
                    <i class="fas fa-dollar-sign text-9xl opacity-20"></i>
                </div>
            </div>
        </div>

        <!-- Processing Queue -->
        <div class="bg-white shadow-lg rounded-lg overflow-hidden mb-8">
            <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-purple-50">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-xl leading-6 font-bold text-gray-900">🧪 Processing Queue</h3>
                        <p class="text-sm text-gray-600 mt-1">Paid lab requests awaiting results</p>
                    </div>
                    <span class="px-4 py-2 bg-blue-600 text-white rounded-full text-sm font-bold">
                        {{ $processingRequests->count() }} Requests
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Tests</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Requested</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($processingRequests as $request)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-bold text-blue-600">#{{ $request->id }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-semibold text-gray-900">{{ $request->patient->first_name }} {{ $request->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">ID: #{{ $request->patient->id }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                @if($request->doctor)
                                    Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
                                @else
                                    <span class="text-gray-500 italic">No doctor assigned</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @php
                                    $testNames = $request->tests->pluck('test_name')->take(2)->implode(', ');
                                @endphp
                                <span class="font-medium text-gray-800">{{ $testNames ?: $request->custom_test_name }}</span>
                                @if($request->tests->count() > 2)
                                    <span class="block text-xs text-blue-600 mt-1">+{{ $request->tests->count() - 2 }} more</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold text-green-600">
                                ₹{{ number_format($request->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $request->requested_at->format('M d, Y') }}
                                <div class="text-xs">{{ $request->requested_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('lab-results.create', $request) }}" 
                                   class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium shadow transition">
                                    <i class="fas fa-flask mr-2"></i>Enter Results
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-clipboard-check text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg font-medium">No requests in processing queue</p>
                                    <p class="text-gray-400 text-sm mt-2">All paid requests have been completed!</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($processingRequests->count() > 0)
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                <a href="{{ route('lab-requests.index') }}" class="text-blue-600 hover:text-blue-900 font-medium">
                    <i class="fas fa-arrow-right mr-2"></i>View All Lab Requests
                </a>
            </div>
            @endif
        </div>

        <!-- Performance Summary -->
        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg shadow-lg p-6">
            <h3 class="text-white text-xl font-bold mb-4 flex items-center">
                <i class="fas fa-chart-line mr-3"></i>Your Performance
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white bg-opacity-20 rounded-lg p-4">
                    <p class="text-white text-sm opacity-90">Tests Completed This Month</p>
                    <p class="text-white text-4xl font-bold mt-2">{{ $completedThisMonth }}</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-4">
                    <p class="text-white text-sm opacity-90">Currently Pending</p>
                    <p class="text-white text-4xl font-bold mt-2">{{ $pendingResults }}</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-4">
                    <p class="text-white text-sm opacity-90">Available Test Types</p>
                    <p class="text-white text-4xl font-bold mt-2">{{ $totalLabTests }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
