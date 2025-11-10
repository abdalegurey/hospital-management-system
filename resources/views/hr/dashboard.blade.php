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
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Staff</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['total_staff'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Active Staff</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['active_staff'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Approvals</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['pending_approvals'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Departments</div>
                <div class="text-3xl font-bold text-purple-600">{{ $stats['total_departments'] }}</div>
            </div>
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
                                {{ $doctor->department->name ?? 'Unassigned' }}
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

        <!-- Staff Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Department</th>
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
                                <a href="#" class="text-blue-600 hover:text-blue-800" title="Edit"><i class="fas fa-edit"></i></a>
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
@endsection


