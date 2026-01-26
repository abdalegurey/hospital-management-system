@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">👤 Employee Details</h1>
                <p class="text-gray-600 mt-1">{{ $employee->full_name }}</p>
            </div>
            <div class="flex gap-3">
                @can('update', $employee)
                    <a href="{{ route('hr.employees.edit', $employee) }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-edit mr-2"></i>Edit
                    </a>
                @endcan
                <a href="{{ route('hr.reports.employee-list') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to List
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Information -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Basic Information</h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm text-gray-500">Employee ID</label>
                        <p class="font-medium">{{ $employee->employee_id ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Full Name</label>
                        <p class="font-medium">{{ $employee->full_name }}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Email</label>
                        <p class="font-medium">{{ $employee->user->email ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Phone</label>
                        <p class="font-medium">{{ $employee->phone ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Role</label>
                        <p class="font-medium">
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">{{ $employee->role }}</span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Department</label>
                        <p class="font-medium">{{ $employee->department->name ?? 'N/A' }}</p>
                    </div>
                </div>
            </div>

            <!-- Employment Information -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Employment Information</h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm text-gray-500">Employment Type</label>
                        <p class="font-medium">{{ $employee->employment_type }}</p>
                    </div>
                    @if($employee->employment_type === 'Salary')
                        <div>
                            <label class="text-sm text-gray-500">Salary</label>
                            <p class="font-medium text-green-600">${{ number_format($employee->salary, 2) }}</p>
                        </div>
                    @else
                        <div>
                            <label class="text-sm text-gray-500">Volunteer Amount</label>
                            <p class="font-medium text-green-600">${{ number_format($employee->volunteer_amount ?? 0, 2) }}</p>
                        </div>
                    @endif
                    <div>
                        <label class="text-sm text-gray-500">Status</label>
                        <p class="font-medium">
                            @if($employee->status === 'active')
                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded">Active</span>
                            @elseif($employee->status === 'pending')
                                <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded">Pending</span>
                            @elseif($employee->status === 'approved')
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">Approved</span>
                            @else
                                <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded">{{ ucfirst($employee->status) }}</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Hire Date</label>
                        <p class="font-medium">{{ $employee->hire_date->format('M d, Y') }}</p>
                    </div>
                    @if($employee->approved_by)
                        <div>
                            <label class="text-sm text-gray-500">Approved By</label>
                            <p class="font-medium">{{ $employee->approvedBy->name ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">Approved At</label>
                            <p class="font-medium">{{ $employee->approved_at->format('M d, Y H:i') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Attendance</div>
                <div class="text-3xl font-bold text-blue-600">{{ $employee->attendance->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Leaves</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $employee->leaves->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Salary Records</div>
                <div class="text-3xl font-bold text-green-600">{{ $employee->salaryRecords->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Performance Reviews</div>
                <div class="text-3xl font-bold text-purple-600">{{ $employee->performanceReviews->count() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection






