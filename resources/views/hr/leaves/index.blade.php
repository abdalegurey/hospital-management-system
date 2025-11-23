@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🏖️ Leave Management</h1>
                <p class="text-gray-600 mt-1">Manage employee leave requests and approvals</p>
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
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Leaves</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['pending_leaves'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Approved</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['approved_leaves'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Rejected</div>
                <div class="text-3xl font-bold text-red-600">{{ $stats['rejected_leaves'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">This Month</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['this_month_leaves'] ?? 0 }} days</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('hr.leaves') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                        <option value="Pending" @selected(($filters['status'] ?? '') === 'Pending')>Pending</option>
                        <option value="Approved" @selected(($filters['status'] ?? '') === 'Approved')>Approved</option>
                        <option value="Rejected" @selected(($filters['status'] ?? '') === 'Rejected')>Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Leave Type</label>
                    <select name="leave_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Types</option>
                        <option value="Annual" @selected(($filters['leave_type'] ?? '') === 'Annual')>Annual</option>
                        <option value="Sick" @selected(($filters['leave_type'] ?? '') === 'Sick')>Sick</option>
                        <option value="Casual" @selected(($filters['leave_type'] ?? '') === 'Casual')>Casual</option>
                        <option value="Unpaid" @selected(($filters['leave_type'] ?? '') === 'Unpaid')>Unpaid</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Leave Requests Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Leave Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Start Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">End Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Days</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reason</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($leaves as $leave)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $leave->user->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $leave->hrStaff->full_name ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4">{{ $leave->leave_type }}</td>
                            <td class="px-6 py-4">{{ $leave->start_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">{{ $leave->end_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $leave->total_days }} days</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        'Approved' => 'bg-green-100 text-green-800',
                                        'Rejected' => 'bg-red-100 text-red-800',
                                        'Cancelled' => 'bg-gray-100 text-gray-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$leave->status] ?? 'bg-gray-100' }}">
                                    {{ $leave->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ \Illuminate\Support\Str::limit($leave->reason, 40) }}</td>
                            <td class="px-6 py-4 text-center">
                                @if($leave->status === 'Pending')
                                    <form method="POST" action="{{ route('hr.leaves.process', $leave) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 text-sm mr-1">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                    <button onclick="openRejectModal({{ $leave->id }})" class="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700 text-sm">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                @else
                                    <span class="text-gray-400 text-sm">Processed</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No leave requests found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($leaves->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $leaves->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-xl font-bold mb-4">Reject Leave Request</h3>
        <form method="POST" id="rejectForm" action="">
            @csrf
            <input type="hidden" name="action" value="reject">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Rejection Reason</label>
                <textarea name="rejection_reason" rows="4" required class="w-full px-4 py-2 border border-gray-300 rounded-md"></textarea>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Reject</button>
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal(leaveId) {
    document.getElementById('rejectForm').action = '{{ route("hr.leaves.process", ":id") }}'.replace(':id', leaveId);
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
    document.getElementById('rejectForm').reset();
}
</script>
@endsection

