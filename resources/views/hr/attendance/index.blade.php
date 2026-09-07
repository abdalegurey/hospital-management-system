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
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-search text-blue-600 mr-2"></i>Search & Filter Attendance
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Search by employee name, role, or notes · filter by date and status</p>
                </div>
                <p class="text-sm text-gray-600">
                    <span class="font-semibold text-gray-900">{{ $attendance->total() }}</span>
                    record{{ $attendance->total() === 1 ? '' : 's' }} found
                </p>
            </div>

            <form method="GET" action="{{ route('hr.attendance') }}" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
                    <div class="lg:col-span-2">
                        <label for="attendance-search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="search"
                                   id="attendance-search"
                                   name="search"
                                   value="{{ $filters['search'] ?? '' }}"
                                   placeholder="Employee name, role, notes..."
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                        @include('hr.partials.employee-search-combobox', [
                            'fieldName' => 'user_id',
                            'fieldId' => 'filter_user_id',
                            'staff' => $staff,
                            'selectedId' => $filters['user_id'] ?? null,
                        ])
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                        <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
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
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 font-medium">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="{{ route('hr.attendance') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200" title="Clear filters">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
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
                        @include('hr.partials.employee-search-combobox', [
                            'fieldName' => 'user_id',
                            'fieldId' => 'mark_user_id',
                            'staff' => $staff,
                            'required' => true,
                            'allLabel' => 'Select Employee',
                            'placeholder' => 'Search employee to mark attendance...',
                        ])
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
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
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
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $attendancePayload = [
                                        'id' => $record->id,
                                        'employee_name' => $record->user->name ?? 'N/A',
                                        'attendance_date' => optional($record->attendance_date)->format('Y-m-d'),
                                        'check_in' => $record->check_in ? date('H:i', strtotime($record->check_in)) : '',
                                        'check_out' => $record->check_out ? date('H:i', strtotime($record->check_out)) : '',
                                        'status' => $record->status,
                                        'notes' => $record->notes ?? '',
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    class="inline-flex items-center px-2 py-1 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 text-xs font-medium edit-attendance-btn"
                                    data-attendance='@json($attendancePayload)'>
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                <form method="POST" action="{{ route('hr.attendance.delete', $record) }}" class="inline-block ml-1"
                                      onsubmit="return confirm('Delete this attendance record?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs font-medium">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-search text-4xl mb-3 text-gray-400"></i>
                                @if(!empty($filters['search']) || !empty($filters['user_id']) || !empty($filters['status']) || !empty($filters['date']) || !empty($filters['start_date']) || !empty($filters['end_date']))
                                    <p class="font-medium text-gray-600">No attendance records match your search</p>
                                    <p class="text-sm text-gray-500 mt-1">Try different filters or clear your search</p>
                                @else
                                    <p>No attendance records found</p>
                                @endif
                            </td>
                        </tr>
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

<!-- Edit Attendance Modal -->
<div id="editAttendanceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold">Edit Attendance</h3>
            <button type="button" onclick="closeAttendanceModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <form method="POST" id="editAttendanceForm" action="">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                        <input type="text" id="edit_employee_name" class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-50" readonly>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                        <input type="date" id="edit_attendance_date" class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-50" readonly>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Check In</label>
                        <input type="time" name="check_in" id="edit_check_in" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Check Out</label>
                        <input type="time" name="check_out" id="edit_check_out" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                    <select name="status" id="edit_status" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Late">Late</option>
                        <option value="Half Day">Half Day</option>
                        <option value="Leave">Leave</option>
                        <option value="Holiday">Holiday</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="edit_notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-md"></textarea>
                </div>
            </div>
            <div class="mt-6 flex gap-3 justify-end">
                <button type="button" onclick="closeAttendanceModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-1"></i>Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function closeAttendanceModal() {
    const modal = document.getElementById('editAttendanceModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function toggleAttendanceTimes(status) {
    const checkIn = document.getElementById('edit_check_in');
    const checkOut = document.getElementById('edit_check_out');
    if (!checkIn || !checkOut) return;

    const isNoTimeStatus = status === 'Leave' || status === 'Holiday';
    checkIn.disabled = isNoTimeStatus;
    checkOut.disabled = isNoTimeStatus;

    if (isNoTimeStatus) {
        checkIn.value = '';
        checkOut.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    if (window.EmployeeSearchCombobox) {
        EmployeeSearchCombobox.initIn();
    }

    const modal = document.getElementById('editAttendanceModal');
    const form = document.getElementById('editAttendanceForm');
    const statusInput = document.getElementById('edit_status');

    document.querySelectorAll('.edit-attendance-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = this.getAttribute('data-attendance');
            if (!raw || !form || !modal) return;

            let attendance;
            try {
                attendance = JSON.parse(raw);
            } catch (e) {
                console.error('Invalid attendance payload', e);
                return;
            }

            form.action = '{{ route("hr.attendance.update", ":id") }}'.replace(':id', attendance.id);
            document.getElementById('edit_employee_name').value = attendance.employee_name || '';
            document.getElementById('edit_attendance_date').value = attendance.attendance_date || '';
            document.getElementById('edit_check_in').value = attendance.check_in || '';
            document.getElementById('edit_check_out').value = attendance.check_out || '';
            document.getElementById('edit_status').value = attendance.status || 'Present';
            document.getElementById('edit_notes').value = attendance.notes || '';
            toggleAttendanceTimes(document.getElementById('edit_status').value);

            modal.classList.remove('hidden');
        });
    });

    if (statusInput) {
        statusInput.addEventListener('change', function () {
            toggleAttendanceTimes(this.value);
        });
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeAttendanceModal();
            }
        });
    }
});
</script>
@endsection


