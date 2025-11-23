@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Performance Reviews</h1>
                <p class="text-gray-600 mt-1">Manage employee performance reviews and evaluations</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Reviews</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['total_reviews'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Completed</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['completed_reviews'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Under Review</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['under_review'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Average Rating</div>
                <div class="text-3xl font-bold text-purple-600">{{ number_format($stats['average_rating'] ?? 0, 1) }}/5</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('hr.performance') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                    <select name="user_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Employees</option>
                        @foreach($staff as $member)
                            <option value="{{ $member->user_id }}" @selected(($filters['user_id'] ?? '') == $member->user_id)>
                                {{ $member->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="Draft" @selected(($filters['status'] ?? '') === 'Draft')>Draft</option>
                        <option value="Under Review" @selected(($filters['status'] ?? '') === 'Under Review')>Under Review</option>
                        <option value="Completed" @selected(($filters['status'] ?? '') === 'Completed')>Completed</option>
                        <option value="Acknowledged" @selected(($filters['status'] ?? '') === 'Acknowledged')>Acknowledged</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Review Period</label>
                    <select name="review_period" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Periods</option>
                        <option value="Monthly" @selected(($filters['review_period'] ?? '') === 'Monthly')>Monthly</option>
                        <option value="Quarterly" @selected(($filters['review_period'] ?? '') === 'Quarterly')>Quarterly</option>
                        <option value="Annual" @selected(($filters['review_period'] ?? '') === 'Annual')>Annual</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Performance Reviews Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Review Period</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Period</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Rating</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Review Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($reviews as $review)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $review->user->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $review->hrStaff->full_name ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold">
                                    {{ $review->review_period }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div>{{ $review->period_start->format('M d') }} - {{ $review->period_end->format('M d, Y') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if($review->overall_rating)
                                    <div class="flex items-center">
                                        <span class="text-2xl font-bold text-purple-600">{{ number_format($review->overall_rating, 1) }}</span>
                                        <span class="text-gray-500 ml-1">/5</span>
                                        <div class="ml-2">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="fas fa-star {{ $i <= $review->overall_rating ? 'text-yellow-400' : 'text-gray-300' }}"></i>
                                            @endfor
                                        </div>
                                    </div>
                                @else
                                    <span class="text-gray-400">Not Rated</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $review->review_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Draft' => 'bg-gray-100 text-gray-800',
                                        'Under Review' => 'bg-yellow-100 text-yellow-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Acknowledged' => 'bg-blue-100 text-blue-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$review->status] ?? 'bg-gray-100' }}">
                                    {{ $review->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="#" class="text-blue-600 hover:text-blue-800" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="#" class="text-green-600 hover:text-green-800 ml-3" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">No performance reviews found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reviews->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $reviews->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection


