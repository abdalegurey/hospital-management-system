@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📅 Attendance Report</h1>
                <p class="text-gray-600 mt-1">View and export attendance records</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Reports
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('hr.reports.attendance') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                    <select name="employee_id" class="w-full border-gray-300 rounded-md">
                        <option value="">All Employees</option>
                        @php
                            // Get HRStaff employees (excluding inactive and pending)
                            $hrStaffEmployees = \App\Models\HRStaff::whereNotIn('status', ['inactive', 'pending'])
                                ->with(['user', 'department'])
                                ->get();
                            
                            // Also get active users who might not have HRStaff records
                            $usersWithoutHRStaff = \App\Models\User::whereNotNull('role')
                                ->where('role', '!=', 'Patient')
                                ->where('status', 'active')
                                ->whereDoesntHave('hrStaff')
                                ->get();
                            
                            // Combine and sort
                            $allEmployees = $hrStaffEmployees->concat(
                                $usersWithoutHRStaff->map(function($user) {
                                    return (object) [
                                        'id' => null,
                                        'user_id' => $user->id,
                                        'full_name' => $user->name ?? ($user->first_name . ' ' . $user->last_name),
                                        'role' => $user->role,
                                    ];
                                })
                            )->sortBy('full_name');
                        @endphp
                        @foreach($allEmployees as $emp)
                            <option value="{{ $emp->id ?? $emp->user_id ?? '' }}" {{ (request('employee_id') ?? '') == ($emp->id ?? $emp->user_id ?? '') ? 'selected' : '' }}>
                                {{ $emp->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                    <input type="date" name="start_date" value="{{ request('start_date', date('Y-m-01')) }}" required class="w-full border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date *</label>
                    <input type="date" name="end_date" value="{{ request('end_date', date('Y-m-t')) }}" required class="w-full border-gray-300 rounded-md">
                </div>
                <div class="md:col-span-4 flex items-end gap-3">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Generate Report
                    </button>
                    @if(request()->has('start_date'))
                        <a href="{{ route('hr.reports.attendance', array_merge(request()->all(), ['export' => 'pdf'])) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                            <i class="fas fa-file-pdf mr-2"></i>Export PDF
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if(request()->has('start_date'))
            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Days</div>
                    <div class="text-3xl font-bold text-blue-600">{{ $stats['total_days'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Present</div>
                    <div class="text-3xl font-bold text-green-600">{{ $stats['present'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Absent</div>
                    <div class="text-3xl font-bold text-red-600">{{ $stats['absent'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Late</div>
                    <div class="text-3xl font-bold text-yellow-600">{{ $stats['late'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Half Day</div>
                    <div class="text-3xl font-bold text-orange-600">{{ $stats['half_day'] ?? 0 }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Holiday</div>
                    <div class="text-3xl font-bold text-indigo-600">{{ $stats['holiday'] ?? 0 }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Leave</div>
                    <div class="text-3xl font-bold text-purple-600">{{ $stats['leave'] }}</div>
                </div>
            </div>

            <!-- Attendance Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Check In</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Check Out</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hours</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($attendance as $record)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $record->attendance_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $record->hrStaff->full_name ?? 'N/A' }}</div>
                                    <div class="text-sm text-gray-500">{{ $record->hrStaff->role ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $record->check_in ? \Carbon\Carbon::parse($record->check_in)->format('H:i') : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $record->check_out ? \Carbon\Carbon::parse($record->check_out)->format('H:i') : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($record->status === 'Present')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Present</span>
                                    @elseif($record->status === 'Absent')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Absent</span>
                                    @elseif($record->status === 'Late')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Late</span>
                                    @elseif($record->status === 'Half Day')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">Half Day</span>
                                    @elseif($record->status === 'Holiday')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">Holiday</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">{{ $record->status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $record->hours_worked ?? 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                    No attendance records found for the selected period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection






