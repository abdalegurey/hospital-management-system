@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">My Lab Requests</h1>
                <p class="text-sm text-gray-600 mt-1">View and manage all your lab test requests</p>
            </div>
            <!-- <a href="{{ route('lab-requests.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-1"></i>New Lab Request
            </a> -->
        </div>  

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-{{ isset($stats['cancelled']) && $stats['cancelled'] > 0 ? '5' : '4' }} gap-6 mb-6">
            <!-- Pending Requests -->
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 rounded-lg shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-yellow-700 font-medium">Pending Payment</p>
                        <p class="text-3xl font-bold text-yellow-900 mt-2">{{ $stats['pending'] }}</p>
                    </div>
                    <i class="fas fa-clock text-4xl text-yellow-300"></i>
                </div>
            </div>

            <!-- Paid Requests -->
            <div class="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-blue-700 font-medium">Paid / In Progress</p>
                        <p class="text-3xl font-bold text-blue-900 mt-2">{{ $stats['paid'] }}</p>
                    </div>
                    <i class="fas fa-spinner text-4xl text-blue-300"></i>
                </div>
            </div>

            <!-- Completed Results -->
            <div class="bg-green-50 border-l-4 border-green-500 p-6 rounded-lg shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-green-700 font-medium">Completed Results</p>
                        <p class="text-3xl font-bold text-green-900 mt-2">{{ $stats['completed'] }}</p>
                    </div>
                    <i class="fas fa-check-circle text-4xl text-green-300"></i>
                </div>
            </div>

            <!-- This Month -->
            <div class="bg-purple-50 border-l-4 border-purple-500 p-6 rounded-lg shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-purple-700 font-medium">This Month</p>
                        <p class="text-3xl font-bold text-purple-900 mt-2">{{ $stats['total_month'] }}</p>
                    </div>
                    <i class="fas fa-calendar-alt text-4xl text-purple-300"></i>
                </div>
            </div>

            <!-- Cancelled Requests -->
            @if(isset($stats['cancelled']) && $stats['cancelled'] > 0)
            <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-red-700 font-medium">Cancelled</p>
                        <p class="text-3xl font-bold text-red-900 mt-2">{{ $stats['cancelled'] }}</p>
                    </div>
                    <i class="fas fa-ban text-4xl text-red-300"></i>
                </div>
            </div>
            @endif
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('lab-requests.my-requests') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search Patient</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name..." 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @if(isset($statusOptions))
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        @else
                            <option value="Scheduled" {{ ($filters['status'] ?? '') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="Pending Payment" {{ ($filters['status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                            <option value="In Progress" {{ ($filters['status'] ?? '') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="Completed" {{ ($filters['status'] ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                            <option value="Cancelled" {{ ($filters['status'] ?? '') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Payment Statuses</option>
                        <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                        <option value="Paid" {{ ($filters['payment_status'] ?? '') === 'Paid' ? 'selected' : '' }}>Paid</option>
                        <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="md:col-span-4 flex gap-2">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                        <i class="fas fa-search mr-1"></i>Filter
                    </button>
                    <a href="{{ route('lab-requests.my-requests') }}" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
                        <i class="fas fa-redo mr-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Lab Requests Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tests</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result Docs</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($requests as $request)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                #{{ $request->id }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ $request->patient->first_name }} {{ $request->patient->last_name }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ $request->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    @php
                                        $testDetails = $request->testDetails();
                                        $testCount = $testDetails->count();
                                    @endphp
                                    @if($testCount > 0)
                                        <span class="font-medium">{{ $testCount }} test(s)</span>
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $testDetails->pluck('test_name')->take(2)->implode(', ') }}
                                            @if($testCount > 2)
                                                <span>+{{ $testCount - 2 }} more</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-gray-400">No tests</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($request->status === \App\Models\LabRequest::STATUS_CANCELLED)
                                    <div class="space-y-1">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                        @php
                                            $cancelledByUser = $request->cancelledByUser ?? ($request->cancelledBy ?? null);
                                        @endphp
                                        @if($cancelledByUser)
                                            <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                                <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">{{ $cancelledByUser->name }}</span>
                                            </div>
                                        @elseif($request->cancelled_by)
                                            <div class="text-xs text-gray-800 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-red-500">
                                                <i class="fas fa-user-times mr-1 text-red-600"></i><strong>Cancelled by:</strong> <span class="font-semibold text-gray-900">User ID #{{ $request->cancelled_by }}</span>
                                            </div>
                                        @else
                                            <div class="text-xs text-gray-600 mt-2 px-2 py-1 bg-gray-100 rounded border-l-2 border-gray-400">
                                                <i class="fas fa-user-times mr-1"></i><strong>Cancelled by:</strong> <span class="italic">Unknown</span>
                                            </div>
                                        @endif
                                        @if($request->cancelled_at)
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-calendar-times mr-1"></i>{{ $request->cancelled_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    @php
                                        // Standardized status badge colors
                                        $statusClasses = [
                                            'Pending Payment' => 'bg-orange-100 text-orange-800',
                                            'In Progress' => 'bg-blue-100 text-blue-800',
                                            'Completed' => 'bg-green-100 text-green-800',
                                            'Scheduled' => 'bg-gray-100 text-gray-800',
                                        ];
                                        $statusClass = $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-800';
                                    @endphp
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusClass }}">
                                        {{ $request->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    @if($request->payment_status === 'Pending Payment') bg-yellow-100 text-yellow-800
                                    @elseif($request->payment_status === 'Paid') bg-green-100 text-green-800
                                    @elseif($request->payment_status === 'Unpaid') bg-red-100 text-red-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ $request->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    @if($request->result_status === 'Pending') bg-yellow-100 text-yellow-800
                                    @elseif($request->result_status === 'Partial') bg-blue-100 text-blue-800
                                    @elseif($request->result_status === 'Completed') bg-green-100 text-green-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ $request->result_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @php
                                    $hasAttachment = !empty($request->result_file_path);
                                    $resultCount = $request->labResults->count() ?? 0;
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-700">{{ $resultCount }} result(s)</span>
                                    @if($hasAttachment)
                                        <a href="{{ route('lab-results.download-attachment', $request) }}"
                                           class="inline-flex items-center px-2 py-1 bg-indigo-600 text-white rounded text-xs hover:bg-indigo-700">
                                            <i class="fas fa-download mr-1"></i>Attachment
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">No attachment</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $request->requested_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <!-- View -->
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- PDF Download - Lab Request Data -->
                                    <a href="{{ route('lab-requests.request-pdf', $request) }}" 
                                       target="_blank"
                                       class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition" 
                                       title="Download Lab Request PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>

                                    <!-- Print -->
                                    <a href="{{ route('lab-requests.request-pdf', $request) }}" 
                                       target="_blank"
                                       class="bg-indigo-600 text-white px-3 py-1 rounded hover:bg-indigo-700 transition" 
                                       title="Print Lab Request">
                                        <i class="fas fa-print"></i>
                                    </a>

                                    <!-- Edit (only if not paid/completed/cancelled) -->
                                    @if($request->status !== \App\Models\LabRequest::STATUS_CANCELLED)
                                        @can('update', $request)
                                            <a href="{{ route('lab-requests.edit', $request) }}" 
                                               class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 transition" 
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endcan
                                    @endif

                                    <!-- View Results (if completed) -->
                                    @if($request->result_status === 'Completed')
                                        <a href="{{ route('lab-requests.view-results', $request) }}" 
                                           class="bg-purple-600 text-white px-3 py-1 rounded hover:bg-purple-700 transition" 
                                           title="View Results">
                                            <i class="fas fa-file-medical"></i>
                                        </a>
                                    @endif

                                    <!-- Delete (only if not paid/completed/cancelled) -->
                                    @if($request->status !== \App\Models\LabRequest::STATUS_CANCELLED)
                                        @can('delete', $request)
                                        <form action="{{ route('lab-requests.destroy', $request) }}" 
                                              method="POST" 
                                              class="inline-block"
                                              onsubmit="return confirm('⚠️ DELETE CONFIRMATION\n\nAre you sure you want to delete Lab Request #{{ $request->id }}?\n\n✗ This will permanently remove:\n  • Patient: {{ $request->patient->first_name }} {{ $request->patient->last_name }}\n  • All selected tests\n  • Request details\n\n❗ This action CANNOT be undone!\n\nClick OK to confirm deletion.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition" 
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    @endif

                                    <!-- Status indicators when not editable/deletable -->
                                    @cannot('update', $request)
                                        @cannot('delete', $request)
                                            @if($request->payment_status === 'Paid')
                                                <span class="text-xs text-gray-500 italic px-2 py-1 bg-gray-100 rounded" title="Cannot edit paid/processed requests">
                                                    <i class="fas fa-lock mr-1"></i>Locked
                                                </span>
                                            @endif
                                        @endcannot
                                    @endcannot
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="text-gray-400">
                                    <i class="fas fa-flask text-4xl mb-3"></i>
                                    <p class="text-lg font-medium">No lab requests found</p>
                                    <p class="text-sm mt-1">Create your first lab request to get started</p>
                                    <a href="{{ route('lab-requests.create') }}" class="inline-block mt-4 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                                        <i class="fas fa-plus mr-1"></i>New Lab Request
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>

            <!-- Pagination -->
            @if($requests->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $requests->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection






