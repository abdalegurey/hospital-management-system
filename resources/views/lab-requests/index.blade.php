@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold">🔬 Lab Requests</h1>
                <p class="text-gray-600 mt-1">
                    @if(auth()->user()->role === 'Doctor')
                        Your lab test requests
                    @elseif(auth()->user()->role === 'Receptionist')
                        Pending payment requests
                    @elseif(auth()->user()->role === 'Lab Technician')
                        Paid requests ready for processing
                    @else
                        All lab test requests
                    @endif
                </p>
            </div>
            @if(in_array(auth()->user()->role, ['Doctor', 'Admin', 'Receptionist']))
                <a href="{{ route('lab-requests.create') }}" 
                   class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-medium shadow-lg">
                    <i class="fas fa-plus mr-2"></i>Create Lab Request
                </a>
            @endif
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('lab-requests.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search Patient</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        <option value="Pending Payment" @selected(($filters['status'] ?? '') === 'Pending Payment')>Pending Payment</option>
                        <option value="Processing" @selected(($filters['status'] ?? '') === 'Processing')>Processing</option>
                        <option value="Completed" @selected(($filters['status'] ?? '') === 'Completed')>Completed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 shadow">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('lab-requests.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">Reset</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-600 to-blue-700">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Patient</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Doctor</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Tests</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Total</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Requested</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($requests as $request)
                            <tr class="hover:bg-blue-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold">#{{ $request->id }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-gray-900">{{ $request->patient->first_name }} {{ $request->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $request->patient->id }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @if($request->doctor)
                                        Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
                                    @else
                                        <span class="text-gray-500">—</span>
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="font-bold text-green-600 text-lg">₹{{ number_format($request->total_amount, 2) }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $request->requested_at->format('M d, Y') }}
                                    <div class="text-xs">{{ $request->requested_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($request->status === 'Pending Payment')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                            <i class="fas fa-clock"></i> Pending Payment
                                        </span>
                                    @elseif($request->status === 'Processing')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                            <i class="fas fa-spinner"></i> Processing
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle"></i> Completed
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium mr-3">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    
                                    @if(auth()->user()->role === 'Receptionist' && $request->status === 'Pending Payment')
                                        <form method="POST" action="{{ route('lab-requests.mark-paid', $request) }}" class="inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="text-green-600 hover:text-green-900 font-medium"
                                                    onclick="return confirm('Mark this request as PAID?')">
                                                <i class="fas fa-check"></i> Mark Paid
                                            </button>
                                        </form>
                                    @endif
                                    
                                    @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']) && $request->status === 'Processing')
                                        <a href="{{ route('lab-results.create', $request) }}" 
                                           class="text-purple-600 hover:text-purple-900 font-medium">
                                            <i class="fas fa-flask"></i> Add Results
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-clipboard-list text-6xl text-gray-300 mb-4"></i>
                                        <p class="text-gray-500 text-lg">No lab requests found.</p>
                                        @if(auth()->user()->role === 'Doctor')
                                            <a href="{{ route('lab-requests.create') }}" class="mt-4 text-blue-600 hover:underline">
                                                <i class="fas fa-plus mr-1"></i>Create your first lab request
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                {{ $requests->links() }}
            </div>
        </div>
    </div>
</div>
@endsection







