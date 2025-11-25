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
                @php
                    // Direct query for lab technician notifications (bypass forRole to ensure it works)
                    $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
                        ->where('type', 'lab_request_paid')
                        ->where('is_read', false)
                        ->count();
                @endphp
                @if($unreadCount > 0)
                    <a href="{{ route('notifications.index') }}" 
                       class="flex items-center bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg shadow-lg transition">
                        <i class="fas fa-bell mr-2 text-xl"></i>
                        <span class="font-bold">{{ $unreadCount }} New Notification{{ $unreadCount > 1 ? 's' : '' }}</span>
                    </a>
                @endif
                <a href="{{ route('lab-tests-management.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700">
                    <i class="fas fa-database mr-2"></i>Manage Tests
                </a>
                <a href="{{ route('lab-requests.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700">
                    <i class="fas fa-clipboard-list mr-2"></i>Processing Queue
                </a>
            </div>
        </div>

        <!-- Notification Alerts -->
        @php
            // Only show lab request paid notifications for lab technicians (after payment confirmed)
            // First, get all lab_request_paid notifications for this user
            $allNotifications = \App\Models\Notification::where('user_id', Auth::id())
                ->where('type', 'lab_request_paid') // Directly filter by type
                ->where('is_read', false) // Only unread
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Group by lab_request_id to prevent duplicates for the same request
            $uniqueNotifications = $allNotifications->unique(function ($notification) {
                // Access data field safely - handle both array and JSON string
                try {
                    $data = [];
                    if (is_array($notification->data)) {
                        $data = $notification->data;
                    } elseif (is_string($notification->data) && !empty($notification->data)) {
                        $decoded = json_decode($notification->data, true);
                        $data = is_array($decoded) ? $decoded : [];
                    } elseif ($notification->data instanceof \stdClass) {
                        $data = (array) $notification->data;
                    }
                    
                    // Group by lab_request_id to prevent duplicates for the same lab request
                    if (isset($data['lab_request_id'])) {
                        return 'lab_request_paid_' . $data['lab_request_id'];
                    }
                    if (isset($data['booking_id'])) {
                        return 'lab_request_paid_' . $data['booking_id'];
                    }
                    return $notification->id;
                } catch (\Exception $e) {
                    // If there's an error accessing data, just use notification ID
                    return $notification->id;
                }
            });
            
            // Take top 5 unique notifications (increased from 3)
            $unreadNotifications = $uniqueNotifications->take(5)->values();
        @endphp
        
        {{-- Always show notification section if there are any unread notifications --}}
        @if($allNotifications->count() > 0)
            @php
                // If unique filtering removed all notifications, show all notifications
                $displayNotifications = $unreadNotifications->count() > 0 ? $unreadNotifications : $allNotifications->take(5);
            @endphp
            <div class="bg-purple-50 border-l-4 border-purple-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-purple-800 mb-3">
                            <i class="fas fa-bell mr-2"></i>New Payment Completed Notifications ({{ $displayNotifications->count() }})
                        </h3>
                        <div class="space-y-3">
                            @foreach($displayNotifications as $notification)
                                <div class="bg-white p-4 rounded-lg shadow-sm border-l-4 border-green-400 hover:shadow-md transition">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    <i class="fas fa-check-circle mr-1"></i>Payment Completed
                                                </span>
                                                @if($notification->priority === 'high' || $notification->priority === 'urgent')
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                        <i class="fas fa-exclamation-circle"></i> {{ ucfirst($notification->priority) }}
                                                    </span>
                                                @endif
                                            </div>
                                            <h4 class="font-bold text-gray-900 mb-1">{{ $notification->title }}</h4>
                                            <p class="text-sm text-gray-700 mb-2">{{ $notification->message }}</p>
                                            <div class="flex items-center gap-4 text-xs text-gray-500 flex-wrap">
                                                <span><i class="far fa-clock mr-1"></i>{{ $notification->created_at->diffForHumans() }}</span>
                                                @php
                                                    $notificationData = is_array($notification->data) ? $notification->data : (is_string($notification->data) ? json_decode($notification->data, true) : []);
                                                @endphp
                                                @if(isset($notificationData['patient_name']))
                                                    <span><i class="fas fa-user mr-1"></i>{{ $notificationData['patient_name'] }}</span>
                                                @endif
                                                @if(isset($notificationData['booking_id']))
                                                    <span><i class="fas fa-hashtag mr-1"></i>Booking #{{ $notificationData['booking_id'] }}</span>
                                                @elseif(isset($notificationData['lab_request_id']))
                                                    <span><i class="fas fa-hashtag mr-1"></i>Request #{{ $notificationData['lab_request_id'] }}</span>
                                                @endif
                                                @if(isset($notificationData['amount_paid']))
                                                    <span><i class="fas fa-dollar-sign mr-1"></i>₹{{ number_format($notificationData['amount_paid'], 2) }}</span>
                                                @elseif(isset($notificationData['paid_amount']))
                                                    <span><i class="fas fa-dollar-sign mr-1"></i>₹{{ number_format($notificationData['paid_amount'], 2) }}</span>
                                                @endif
                                                @if(isset($notificationData['payment_method']))
                                                    <span><i class="fas fa-credit-card mr-1"></i>{{ $notificationData['payment_method'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="ml-4 flex flex-col gap-2">
                                            @if($notification->action_url)
                                                <a href="{{ $notification->action_url }}" 
                                                   class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-bold py-2 px-4 rounded transition">
                                                    <i class="fas fa-arrow-right mr-1"></i>View Details
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="ml-4 text-purple-600 hover:text-purple-800 font-medium whitespace-nowrap">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        @endif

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
                                    @php
                                        $tests = $request->tests; // Uses accessor
                                        $testNames = $tests->pluck('test_name')->take(2)->implode(', ');
                                        if (empty($testNames) && $request->custom_test_name) {
                                            $testNames = $request->custom_test_name;
                                        }
                                    @endphp
                                    {{ $testNames ?: 'Custom Test' }}
                                    @if($tests->count() > 2)
                                        <span class="block text-xs text-indigo-500 mt-1">+{{ $tests->count() - 2 }} more</span>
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
                                    <a href="{{ route('lab-results.create', $request) }}" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium shadow transition">
                                        <i class="fas fa-edit mr-2"></i>Enter Results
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
