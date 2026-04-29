@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📅 Employee Attendance</h1>
                <p class="text-gray-600 mt-1">Track and manage employee attendance records</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Present</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['today_present'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Absent</div>
                <div class="text-3xl font-bold text-red-600">{{ $stats['today_absent'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Late</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['today_late'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Month Present</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['month_present'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Half Day</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['today_half_day'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Leave</div>
                <div class="text-3xl font-bold text-indigo-600">{{ $stats['today_leave'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Holiday</div>
                <div class="text-3xl font-bold text-purple-600">{{ $stats['today_holiday'] ?? 0 }}</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('hr.attendance') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                    <select name="user_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Employees</option>
                        @foreach($staff as $user)
                            @php
                                // Use HRStaff full_name if available, otherwise use user name
                                $userName = $user->hrStaff->full_name ?? $user->name ?? (trim($user->first_name . ' ' . $user->last_name) ?: 'N/A');
                                // Use user role from users table (primary source of truth), fallback to HRStaff role
                                $userRole = $user->role ?? $user->hrStaff->role ?? 'N/A';
                            @endphp
                            <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>
                                {{ $userName }} ({{ $userRole }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Select date">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="Present" @selected(($filters['status'] ?? '') === 'Present')>Present</option>
                        <option value="Absent" @selected(($filters['status'] ?? '') === 'Absent')>Absent</option>
                        <option value="Late" @selected(($filters['status'] ?? '') === 'Late')>Late</option>
                        <option value="Half Day" @selected(($filters['status'] ?? '') === 'Half Day')>Half Day</option>
                        <option value="Leave" @selected(($filters['status'] ?? '') === 'Leave')>Leave</option>
                        <option value="Holiday" @selected(($filters['status'] ?? '') === 'Holiday')>Holiday</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Mark Attendance Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Mark Attendance</h2>
            <form method="POST" action="{{ route('hr.attendance.mark') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee *</label>
                        <select name="user_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Employee</option>
                            @foreach($staff as $user)
                                @php
                                    // Use HRStaff full_name if available, otherwise use user name
                                    $userName = $user->hrStaff->full_name ?? $user->name ?? (trim($user->first_name . ' ' . $user->last_name) ?: 'N/A');
                                    // Use user role from users table (primary source of truth), fallback to HRStaff role
                                    $userRole = $user->role ?? $user->hrStaff->role ?? 'N/A';
                                @endphp
                                <option value="{{ $user->id }}">{{ $userName }} ({{ $userRole }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                        <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Check In</label>
                        <input type="time" name="check_in" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Check Out</label>
                        <input type="time" name="check_out" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                            <option value="Late">Late</option>
                            <option value="Half Day">Half Day</option>
                            <option value="Leave">Leave</option>
                            <option value="Holiday">Holiday</option>
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-md"></textarea>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-save mr-2"></i>Mark Attendance
                    </button>
                </div>
            </form>
        </div>

        <!-- Attendance Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Check In</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Check Out</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Hours</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($attendance as $record)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">{{ $record->user->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $record->user->role ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">{{ $record->attendance_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">{{ $record->check_in ? date('H:i', strtotime($record->check_in)) : 'N/A' }}</td>
                            <td class="px-6 py-4">{{ $record->check_out ? date('H:i', strtotime($record->check_out)) : 'N/A' }}</td>
                            <td class="px-6 py-4">{{ number_format($record->hours_worked, 2) }}h</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Present' => 'bg-green-100 text-green-800',
                                        'Absent' => 'bg-red-100 text-red-800',
                                        'Late' => 'bg-yellow-100 text-yellow-800',
                                        'Half Day' => 'bg-orange-100 text-orange-800',
                                        'Leave' => 'bg-blue-100 text-blue-800',
                                        'Holiday' => 'bg-purple-100 text-purple-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$record->status] ?? 'bg-gray-100' }}">
                                    {{ $record->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ Str::limit($record->notes, 30) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">No attendance records found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attendance->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $attendance->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection


