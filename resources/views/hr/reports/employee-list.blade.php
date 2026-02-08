@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">👥 Employee List Report</h1>
                <p class="text-gray-600 mt-1">View and export employee information</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Reports
                </a>
                <a href="{{ route('hr.reports.employee-list', array_merge(request()->all(), ['export' => 'pdf'])) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('hr.reports.employee-list') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ ($filters['status'] ?? '') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ ($filters['status'] ?? '') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="active" {{ ($filters['status'] ?? '') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ ($filters['status'] ?? '') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select name="role" class="w-full border-gray-300 rounded-md">
                        <option value="">All Roles</option>
                        <option value="Doctor" {{ ($filters['role'] ?? '') == 'Doctor' ? 'selected' : '' }}>Doctor</option>
                        <option value="Nurse" {{ ($filters['role'] ?? '') == 'Nurse' ? 'selected' : '' }}>Nurse</option>
                        <option value="Receptionist" {{ ($filters['role'] ?? '') == 'Receptionist' ? 'selected' : '' }}>Receptionist</option>
                        <option value="Finance_Officer" {{ ($filters['role'] ?? '') == 'Finance_Officer' ? 'selected' : '' }}>Finance Officer</option>
                        <option value="Pharmacist" {{ ($filters['role'] ?? '') == 'Pharmacist' ? 'selected' : '' }}>Pharmacist</option>
                        <option value="Lab_Technician" {{ ($filters['role'] ?? '') == 'Lab_Technician' ? 'selected' : '' }}>Lab Technician</option>
                        <option value="HR_Manager" {{ ($filters['role'] ?? '') == 'HR_Manager' ? 'selected' : '' }}>HR Manager</option>
                        <option value="Accountant" {{ ($filters['role'] ?? '') == 'Accountant' ? 'selected' : '' }}>Accountant</option>
                        <option value="transplant_hear_doctor" {{ ($filters['role'] ?? '') == 'transplant_hear_doctor' ? 'selected' : '' }}>Transplant Hair Doctor</option>
                        <option value="Guard" {{ ($filters['role'] ?? '') == 'Guard' ? 'selected' : '' }}>Guard</option>
                        <option value="Security" {{ ($filters['role'] ?? '') == 'Security' ? 'selected' : '' }}>Security</option>
                        <option value="Watchman" {{ ($filters['role'] ?? '') == 'Watchman' ? 'selected' : '' }}>Watchman</option>
                        <option value="User" {{ ($filters['role'] ?? '') == 'User' ? 'selected' : '' }}>User</option>
                        <option value="Videographer" {{ ($filters['role'] ?? '') == 'Videographer' ? 'selected' : '' }}>Videographer</option>
                        <option value="Marketer" {{ ($filters['role'] ?? '') == 'Marketer' ? 'selected' : '' }}>Marketer</option>
                        <option value="Anesthesia_Technician" {{ ($filters['role'] ?? '') == 'Anesthesia_Technician' ? 'selected' : '' }}>Anesthesia Technician</option>
                        <option value="Admin" {{ ($filters['role'] ?? '') == 'Admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                    <select name="department_id" class="w-full border-gray-300 rounded-md">
                        <option value="">All Departments</option>
                        @foreach(\App\Models\Department::orderBy('name')->get() as $dept)
                            <option value="{{ $dept->id }}" {{ ($filters['department_id'] ?? '') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('hr.reports.employee-list') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 ml-2">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Employee List Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employee ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Full Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employment Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Salary</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hire Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($employees as $employee)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $employee->employee_id ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $employee->full_name }}</div>
                                <div class="text-sm text-gray-500">{{ $employee->email ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                    {{ $employee->role }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $employee->department->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $employee->employment_type ?? 'Salary' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                @if($employee->employment_type === 'Volunteer' && isset($employee->volunteer_amount))
                                    ${{ number_format($employee->volunteer_amount ?? 0, 2) }}
                                @elseif(isset($employee->salary) && $employee->salary > 0)
                                    ${{ number_format($employee->salary ?? 0, 2) }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($employee->status === 'active')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                @elseif($employee->status === 'pending')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">Pending</span>
                                @elseif($employee->status === 'approved')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Approved</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">{{ ucfirst($employee->status ?? 'N/A') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($employee->hire_date)
                                    @if(is_object($employee->hire_date) && method_exists($employee->hire_date, 'format'))
                                        {{ $employee->hire_date->format('M d, Y') }}
                                    @else
                                        {{ \Carbon\Carbon::parse($employee->hire_date)->format('M d, Y') }}
                                    @endif
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2">
                                    @if($employee->hrStaff)
                                        {{-- Employee has HR staff record --}}
                                        <a href="{{ route('hr.employees.show', $employee->hrStaff) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(in_array(auth()->user()->role, ['HR_Manager', 'Admin', 'admin']))
                                            <a href="{{ route('hr.employees.edit', $employee->hrStaff) }}" class="text-green-600 hover:text-green-900" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif
                                        @if(in_array(auth()->user()->role, ['Admin', 'admin']))
                                            <form action="{{ route('hr.employees.destroy', $employee->hrStaff) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this employee? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        {{-- Use user routes for users without HR staff records --}}
                                        <a href="{{ route('hr.employees.show.user', $employee->user_id) }}" class="text-blue-600 hover:text-blue-900" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(in_array(auth()->user()->role, ['HR_Manager', 'Admin', 'admin']))
                                            <a href="{{ route('hr.employees.edit.user', $employee->user_id) }}" class="text-green-600 hover:text-green-900" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif
                                        @if(in_array(auth()->user()->role, ['Admin', 'admin']))
                                            <form action="{{ route('hr.employees.destroy.user', $employee->user_id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this employee? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-4 text-center text-gray-500">
                                No employees found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="mt-4 text-sm text-gray-600">
            <strong>Total Employees:</strong> {{ $employees->count() }}
        </div>
    </div>
</div>
@endsection

