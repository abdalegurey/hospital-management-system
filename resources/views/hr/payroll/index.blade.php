@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Payroll Management</h1>
                <p class="text-gray-600 mt-1">Generate, approve, and process employee payroll</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['pending_payrolls'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Approved</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['approved_payrolls'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Paid</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['paid_payrolls'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">This Month</div>
                <div class="text-3xl font-bold text-purple-600">${{ number_format($stats['this_month_total'] ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Amount</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($stats['total_pending_amount'] ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('hr.payroll') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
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
                        <option value="Paid" @selected(($filters['status'] ?? '') === 'Paid')>Paid</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period Start</label>
                    <input type="date" name="pay_period_start" value="{{ $filters['pay_period_start'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period End</label>
                    <input type="date" name="pay_period_end" value="{{ $filters['pay_period_end'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Payroll Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payroll #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Period</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Gross Salary</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Deductions</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Net Salary</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($payrolls as $payroll)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $payroll->payroll_number }}</td>
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $payroll->user->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $payroll->hrStaff->full_name ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div>{{ $payroll->pay_period_start->format('M d') }} - {{ $payroll->pay_period_end->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $payroll->days_present }} days worked</div>
                            </td>
                            <td class="px-6 py-4">${{ number_format($payroll->gross_salary, 2) }}</td>
                            <td class="px-6 py-4">${{ number_format($payroll->total_deductions, 2) }}</td>
                            <td class="px-6 py-4 font-bold text-green-600">${{ number_format($payroll->net_salary, 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        'Approved' => 'bg-blue-100 text-blue-800',
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Draft' => 'bg-gray-100 text-gray-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$payroll->status] ?? 'bg-gray-100' }}">
                                    {{ $payroll->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($payroll->status === 'Pending')
                                    <form method="POST" action="{{ route('hr.payroll.approve', $payroll) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm mr-1">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                @elseif($payroll->status === 'Approved')
                                    <button onclick="openPaymentModal({{ $payroll->id }})" class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 text-sm">
                                        <i class="fas fa-money-check"></i> Mark Paid
                                    </button>
                                @else
                                    <span class="text-gray-400 text-sm">Processed</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No payroll records found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($payrolls->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $payrolls->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-xl font-bold mb-4">Mark Payroll as Paid</h3>
        <form method="POST" id="paymentForm" action="">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date *</label>
                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method *</label>
                <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Cash">Cash</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Online">Online</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Reference</label>
                <input type="text" name="payment_reference" class="w-full px-4 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="flex gap-3">
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Mark Paid</button>
                <button type="button" onclick="closePaymentModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaymentModal(payrollId) {
    document.getElementById('paymentForm').action = '{{ route("hr.payroll.mark-paid", ":id") }}'.replace(':id', payrollId);
    document.getElementById('paymentModal').classList.remove('hidden');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.getElementById('paymentForm').reset();
}
</script>
@endsection


