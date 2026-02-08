@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">👥 HR Management</h1>
                <p class="text-gray-600 mt-1">Manage staff, departments, and role assignments</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.pending-users') }}" class="px-4 py-2 bg-orange-600 text-white rounded hover:bg-orange-700">
                    <i class="fas fa-user-clock mr-2"></i>Pending Approvals ({{ $stats['pending_approvals'] }})
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Staff</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['total_staff'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Active Staff</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['active_staff'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Approvals</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['pending_approvals'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Departments</div>
                <div class="text-3xl font-bold text-purple-600">{{ $stats['total_departments'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Today Present</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['today_present'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Leaves</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['total_pending_leaves'] ?? 0 }}</div>
            </div>
        </div>

        <!-- Quick Access Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('hr.attendance') }}" class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Attendance</div>
                        <div class="text-2xl font-bold mt-2">Manage</div>
                    </div>
                    <i class="fas fa-calendar-check text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('hr.leaves') }}" class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Leave Management</div>
                        <div class="text-2xl font-bold mt-2">Manage</div>
                    </div>
                    <i class="fas fa-calendar-times text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('hr.payroll') }}" class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Payroll</div>
                        <div class="text-2xl font-bold mt-2">Manage</div>
                    </div>
                    <i class="fas fa-money-check-alt text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('hr.performance') }}" class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Performance</div>
                        <div class="text-2xl font-bold mt-2">Reviews</div>
                    </div>
                    <i class="fas fa-chart-line text-4xl opacity-75"></i>
                </div>
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('hr.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Name, email...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Roles</option>
                        <option value="Doctor" @selected(($filters['role'] ?? '') === 'Doctor')>Doctor</option>
                        <option value="Receptionist" @selected(($filters['role'] ?? '') === 'Receptionist')>Receptionist</option>
                        <option value="Finance_Officer" @selected(($filters['role'] ?? '') === 'Finance_Officer')>Finance Officer</option>
                        <option value="Pharmacist" @selected(($filters['role'] ?? '') === 'Pharmacist')>Pharmacist</option>
                        <option value="HR_Manager" @selected(($filters['role'] ?? '') === 'HR_Manager')>HR Manager</option>
                        <option value="Lab_Technician" @selected(($filters['role'] ?? '') === 'Lab_Technician')>Lab Technician</option>
                        <option value="Nurse" @selected(($filters['role'] ?? '') === 'Nurse')>Nurse</option>
                        <option value="Accountant" @selected(($filters['role'] ?? '') === 'Accountant')>Accountant</option>
                        <option value="Guard" @selected(($filters['role'] ?? '') === 'Guard')>Guard</option>
                        <option value="Security" @selected(($filters['role'] ?? '') === 'Security')>Security</option>
                        <option value="Watchman" @selected(($filters['role'] ?? '') === 'Watchman')>Watchman</option>
                        <option value="transplant_hear_doctor" @selected(($filters['role'] ?? '') === 'transplant_hear_doctor')>Transplant Hair Doctor</option>
                        <option value="User" @selected(($filters['role'] ?? '') === 'User')>User</option>
                        <option value="Videographer" @selected(($filters['role'] ?? '') === 'Videographer')>Videographer</option>
                        <option value="Marketer" @selected(($filters['role'] ?? '') === 'Marketer')>Marketer</option>
                        <option value="Anesthesia_Technician" @selected(($filters['role'] ?? '') === 'Anesthesia_Technician')>Anesthesia Technician</option>
                        <option value="Admin" @selected(($filters['role'] ?? '') === 'Admin')>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                    <select name="department_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                        <option value="terminated" @selected(($filters['status'] ?? '') === 'terminated')>Terminated</option>
                        <option value="on_leave" @selected(($filters['status'] ?? '') === 'on_leave')>On Leave</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        @if($doctors->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Doctor Consultation Fees</h2>
                    <p class="text-sm text-gray-500">HR can adjust fees, which flow directly into receptionist booking and revenue analytics.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Department</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Fee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Update Fee</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($doctors as $doctor)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">Dr. {{ $doctor->full_name }}</div>
                                <div class="text-xs text-gray-500">{{ $doctor->specialization }}</div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                @php
                                    // Prioritize HRStaff department (source of truth), fallback to Doctor's department
                                    $department = null;
                                    if ($doctor->user && $doctor->user->hrStaff && $doctor->user->hrStaff->department) {
                                        $department = $doctor->user->hrStaff->department;
                                    } else {
                                        $department = $doctor->department;
                                    }
                                @endphp
                                {{ $department->name ?? 'Unassigned' }}
                            </td>
                            <td class="px-6 py-4 text-gray-700">
                                ${{ number_format($doctor->consultation_fee ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('hr.update-consultation-fee', $doctor) }}" class="flex items-center gap-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="consultation_fee" min="0" step="0.01"
                                           value="{{ old('consultation_fee', $doctor->consultation_fee ?? 0) }}"
                                           class="w-32 px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                           required>
                                    <button type="submit"
                                            class="inline-flex items-center px-3 py-2 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700">
                                        <i class="fas fa-save mr-2"></i>Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($transplantDoctors->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Transplant Hair Doctor Consultation Fees</h2>
                    <p class="text-sm text-gray-500">HR can adjust fees, which flow directly into receptionist booking and revenue analytics.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transplant Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Department</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Fee</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Update Fee</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($transplantDoctors as $doctor)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $doctor->name }}</div>
                                <div class="text-xs text-gray-500">{{ $doctor->email }}</div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $doctor->department->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-gray-700">
                                ${{ number_format($doctor->consultation_fee ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('hr.update-transplant-doctor-fee', $doctor) }}" class="flex items-center gap-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="consultation_fee" min="0" step="0.01"
                                           value="{{ old('consultation_fee', $doctor->consultation_fee ?? 0) }}"
                                           class="w-32 px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                           required>
                                    <button type="submit"
                                            class="inline-flex items-center px-3 py-2 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700">
                                        <i class="fas fa-save mr-2"></i>Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Staff Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Department</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Salary</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($staff as $member)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $member->full_name }}</td>
                            <td class="px-6 py-4">{{ $member->role }}</td>
                            <td class="px-6 py-4">{{ $member->department->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">
                                @if(($member->employment_type ?? 'Salary') === 'Volunteer')
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded text-xs font-semibold">Volunteer</span>
                                @else
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-semibold">Salary</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">${{ number_format($member->salary, 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusMap = [
                                        'active' => 'bg-green-100 text-green-800',
                                        'inactive' => 'bg-gray-100 text-gray-800',
                                        'terminated' => 'bg-red-100 text-red-800',
                                        'on_leave' => 'bg-yellow-100 text-yellow-800'
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusMap[$member->status] ?? 'bg-gray-100' }}">
                                    {{ ucfirst($member->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button onclick="openEditModal(
                                    '{{ $member->id }}',
                                    '{{ addslashes($member->full_name) }}',
                                    '{{ $member->role }}',
                                    '{{ $member->department_id ?? '' }}',
                                    '{{ $member->salary }}',
                                    '{{ $member->status }}',
                                    '{{ $member->employee_id ?? '' }}',
                                    '{{ addslashes($member->phone ?? '') }}',
                                    '{{ addslashes($member->email ?? '') }}',
                                    '{{ $member->employment_type ?? 'Salary' }}'
                                )" class="text-blue-600 hover:text-blue-800" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">No staff found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($staff->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $staff->links() }}</div>
            @endif
        </div>

        <!-- Create Department Form -->
        <div class="bg-white rounded-lg shadow p-6 mt-6">
            <h2 class="text-xl font-bold mb-4">Create New Department</h2>
            <form method="POST" action="{{ route('hr.create-department') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department Name</label>
                        <input type="text" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="e.g., Cardiology">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <input type="text" name="description" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Optional description">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-plus mr-2"></i>Create Department
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Staff Modal -->
<div id="editStaffModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold">Edit Staff Information</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <form method="POST" id="editStaffForm" action="">
            @csrf
            @method('PUT')
            <input type="hidden" name="_method" value="PUT">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employee ID</label>
                    <input type="text" id="edit_employee_id" readonly class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-50" disabled>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                    <input type="text" name="full_name" id="edit_full_name" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                    <select name="role" id="edit_role" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="Doctor">Doctor</option>
                        <option value="Receptionist">Receptionist</option>
                        <option value="Finance_Officer">Finance Officer</option>
                        <option value="Pharmacist">Pharmacist</option>
                        <option value="HR_Manager">HR Manager</option>
                        <option value="Lab_Technician">Lab Technician</option>
                        <option value="Nurse">Nurse</option>
                        <option value="Accountant">Accountant</option>
                        <option value="Guard">Guard</option>
                        <option value="Security">Security</option>
                        <option value="Watchman">Watchman</option>
                        <option value="transplant_hear_doctor">Transplant Hair Doctor</option>
                        <option value="User">User</option>
                        <option value="Videographer">Videographer</option>
                        <option value="Marketer">Marketer</option>
                        <option value="Anesthesia_Technician">Anesthesia Technician</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                    <select name="department_id" id="edit_department_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Department</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employment Type *</label>
                    <div class="flex gap-4 mt-2">
                        <label class="flex items-center">
                            <input type="radio" name="employment_type" value="Salary" id="edit_employment_type_salary" class="mr-2" required>
                            <span>Salary</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="employment_type" value="Volunteer" id="edit_employment_type_volunteer" class="mr-2" required>
                            <span>Volunteer</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Salary</label>
                    <input type="number" name="salary" id="edit_salary" step="0.01" min="0" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                    <select name="status" id="edit_status" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="terminated">Terminated</option>
                        <option value="on_leave">On Leave</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                    <input type="text" name="phone" id="edit_phone" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" id="edit_email" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
            
            <div class="mt-6 flex gap-3 justify-end">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Update Staff
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, fullName, role, departmentId, salary, status, employeeId, phone, email, employmentType) {
    // Set form action
    document.getElementById('editStaffForm').action = '{{ route("hr.staff.update", ":id") }}'.replace(':id', id);
    
    // Populate form fields
    document.getElementById('edit_employee_id').value = employeeId || '';
    document.getElementById('edit_full_name').value = fullName || '';
    document.getElementById('edit_role').value = role || '';
    document.getElementById('edit_department_id').value = departmentId || '';
    document.getElementById('edit_salary').value = salary || '';
    document.getElementById('edit_status').value = status || 'active';
    document.getElementById('edit_phone').value = phone || '';
    document.getElementById('edit_email').value = email || '';
    
    // Set employment type
    if (employmentType === 'Volunteer') {
        document.getElementById('edit_employment_type_volunteer').checked = true;
    } else {
        document.getElementById('edit_employment_type_salary').checked = true;
    }
    
    // Show modal
    document.getElementById('editStaffModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editStaffModal').classList.add('hidden');
    document.getElementById('editStaffForm').reset();
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('editStaffModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeEditModal();
            }
        });
    }
});
</script>
@endsection


