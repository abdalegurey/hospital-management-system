@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">🔬 Lab Technician Dashboard</h1>
            @php
                $unreadCount = \App\Models\Notification::unreadCount(Auth::id());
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
            $unreadNotifications = \App\Models\Notification::where('user_id', Auth::id())
                ->where('status', 'unread')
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
                        <p class="text-5xl font-bold">${{ number_format($monthlyRevenue, 2) }}</p>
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
                                Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-bold">
                                    {{ count($request->selected_tests) }} tests
                                </span>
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
                            <td colspan="6" class="px-6 py-12 text-center">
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
