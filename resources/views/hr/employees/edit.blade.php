@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">✏️ Edit Employee</h1>
            <p class="text-gray-600 mt-1">{{ $employee->full_name }}</p>
        </div>

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('hr.employees.update', $employee) }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $employee->full_name) }}" required class="w-full border-gray-300 rounded-md @error('full_name') border-red-500 @enderror">
                        @error('full_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $employee->user->email ?? '') }}" class="w-full border-gray-300 rounded-md @error('email') border-red-500 @enderror">
                        @error('email')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone ?? '') }}" class="w-full border-gray-300 rounded-md @error('phone') border-red-500 @enderror">
                        @error('phone')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                        <select name="role" required class="w-full border-gray-300 rounded-md @error('role') border-red-500 @enderror" id="role-select">
                            <option value="Doctor" {{ old('role', $employee->role) == 'Doctor' ? 'selected' : '' }}>Doctor</option>
                            <option value="Nurse" {{ old('role', $employee->role) == 'Nurse' ? 'selected' : '' }}>Nurse</option>
                            <option value="Receptionist" {{ old('role', $employee->role) == 'Receptionist' ? 'selected' : '' }}>Receptionist</option>
                            <option value="Pharmacist" {{ old('role', $employee->role) == 'Pharmacist' ? 'selected' : '' }}>Pharmacist</option>
                            <option value="Lab_Technician" {{ old('role', $employee->role) == 'Lab_Technician' ? 'selected' : '' }}>Lab Technician</option>
                            <option value="HR_Manager" {{ old('role', $employee->role) == 'HR_Manager' ? 'selected' : '' }}>HR Manager</option>
                            <option value="Accountant" {{ old('role', $employee->role) == 'Accountant' ? 'selected' : '' }}>Accountant</option>
                            <option value="Finance_Officer" {{ old('role', $employee->role) == 'Finance_Officer' ? 'selected' : '' }}>Finance Officer</option>
                            <option value="Guard" {{ old('role', $employee->role) == 'Guard' ? 'selected' : '' }}>Guard</option>
                            <option value="Security" {{ old('role', $employee->role) == 'Security' ? 'selected' : '' }}>Security</option>
                            <option value="Watchman" {{ old('role', $employee->role) == 'Watchman' ? 'selected' : '' }}>Watchman</option>
                            <option value="transplant_hear_doctor" {{ old('role', $employee->role) == 'transplant_hear_doctor' ? 'selected' : '' }}>Transplant Hair Doctor</option>
                            <option value="User" {{ old('role', $employee->role) == 'User' ? 'selected' : '' }}>User</option>
                            <option value="Videographer" {{ old('role', $employee->role) == 'Videographer' ? 'selected' : '' }}>Videographer</option>
                            <option value="Marketer" {{ old('role', $employee->role) == 'Marketer' ? 'selected' : '' }}>Marketer</option>
                            <option value="Anesthesia_Technician" {{ old('role', $employee->role) == 'Anesthesia_Technician' ? 'selected' : '' }}>Anesthesia Technician</option>
                            <option value="Admin" {{ old('role', $employee->role) == 'Admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        @error('role')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="department-field" style="{{ old('role', $employee->role) == 'Doctor' ? '' : 'display: none;' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Department <span id="dept-required" style="{{ old('role', $employee->role) == 'Doctor' ? '' : 'display: none;' }}">*</span></label>
                        <select name="department_id" class="w-full border-gray-300 rounded-md @error('department_id') border-red-500 @enderror">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $employee->department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('department_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employment Type *</label>
                        <select name="employment_type" required class="w-full border-gray-300 rounded-md @error('employment_type') border-red-500 @enderror" id="employment-type-select">
                            <option value="Salary" {{ old('employment_type', $employee->employment_type) == 'Salary' ? 'selected' : '' }}>Salary</option>
                            <option value="Volunteer" {{ old('employment_type', $employee->employment_type) == 'Volunteer' ? 'selected' : '' }}>Volunteer</option>
                        </select>
                        @error('employment_type')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="salary-field" style="{{ old('employment_type', $employee->employment_type) == 'Salary' ? '' : 'display: none;' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Salary Amount</label>
                        <input type="number" name="salary" value="{{ old('salary', $employee->salary) }}" step="0.01" min="0" class="w-full border-gray-300 rounded-md @error('salary') border-red-500 @enderror">
                        @error('salary')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="volunteer-field" style="{{ old('employment_type', $employee->employment_type) == 'Volunteer' ? '' : 'display: none;' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Volunteer Amount</label>
                        <input type="number" name="volunteer_amount" value="{{ old('volunteer_amount', $employee->volunteer_amount) }}" step="0.01" min="0" class="w-full border-gray-300 rounded-md @error('volunteer_amount') border-red-500 @enderror">
                        @error('volunteer_amount')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select name="status" required class="w-full border-gray-300 rounded-md @error('status') border-red-500 @enderror">
                            <option value="pending" {{ old('status', $employee->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ old('status', $employee->status) == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="active" {{ old('status', $employee->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $employee->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="terminated" {{ old('status', $employee->status) == 'terminated' ? 'selected' : '' }}>Terminated</option>
                            <option value="on_leave" {{ old('status', $employee->status) == 'on_leave' ? 'selected' : '' }}>On Leave</option>
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('hr.reports.employee-list') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Employee
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.getElementById('role-select');
        const departmentField = document.getElementById('department-field');
        const deptRequired = document.getElementById('dept-required');
        const employmentTypeSelect = document.getElementById('employment-type-select');
        const salaryField = document.getElementById('salary-field');
        const volunteerField = document.getElementById('volunteer-field');

        roleSelect.addEventListener('change', function() {
            if (this.value === 'Doctor') {
                departmentField.style.display = 'block';
                deptRequired.style.display = 'inline';
                departmentField.querySelector('select').required = true;
            } else {
                departmentField.style.display = 'none';
                deptRequired.style.display = 'none';
                departmentField.querySelector('select').required = false;
            }
        });

        employmentTypeSelect.addEventListener('change', function() {
            if (this.value === 'Salary') {
                salaryField.style.display = 'block';
                volunteerField.style.display = 'none';
            } else {
                salaryField.style.display = 'none';
                volunteerField.style.display = 'block';
            }
        });
    });
</script>
@endsection






