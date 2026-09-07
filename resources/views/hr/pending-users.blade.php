@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">⏳ Pending User Approvals</h1>
                <p class="text-gray-600 mt-1">Assign roles to newly registered users</p>
            </div>
            <a href="{{ route('hr.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to HR Dashboard
            </a>
        </div>

        @if($users->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Registered</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($users as $user)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $user->name }}</td>
                            <td class="px-6 py-4">{{ $user->email }}</td>
                            <td class="px-6 py-4">{{ $user->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-center">
                                <button onclick="openAssignModal({{ $user->id }}, '{{ $user->name }}', '{{ $user->email }}')" 
                                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                    <i class="fas fa-user-tag mr-2"></i>Assign Role
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-check-circle text-6xl text-green-500 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-700 mb-2">No Pending Approvals</h2>
            <p class="text-gray-500">All users have been assigned roles.</p>
        </div>
        @endif
    </div>
</div>

<!-- Assign Role Modal -->
<div id="assignModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Assign Role</h2>
        <form id="assignRoleForm" method="POST" action="">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                <input type="text" name="full_name" id="full_name" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                <select name="role" id="role" required class="w-full px-4 py-2 border border-gray-300 rounded-md" onchange="toggleDepartment()">
                    <option value="">-- Select Role --</option>
                    <option value="Doctor">Doctor</option>
                    <option value="Radiologist">Radiologist</option>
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
            <div class="mb-4 hidden" id="departmentField">
                <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                <select name="department_id" id="department_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <option value="">-- Select Department --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type *</label>
                <div class="flex gap-4 mt-2">
                    <label class="flex items-center">
                        <input type="radio" name="employment_type" value="Salary" class="mr-2" checked>
                        <span>Salary</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="employment_type" value="Volunteer" class="mr-2">
                        <span>Volunteer</span>
                    </label>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Salary (Optional)</label>
                <input type="number" name="salary" step="0.01" min="0" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="0.00">
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeAssignModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Assign Role</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssignModal(userId, userName, userEmail) {
    document.getElementById('full_name').value = userName;
    document.getElementById('assignRoleForm').action = `{{ url('/hr/users') }}/${userId}/assign-role`;
    document.getElementById('role').value = '';
    document.getElementById('department_id').value = '';
    document.getElementById('departmentField').classList.add('hidden');
    document.getElementById('department_id').required = false;
    document.getElementById('assignModal').classList.remove('hidden');
    document.getElementById('assignModal').classList.add('flex');
}

function closeAssignModal() {
    document.getElementById('assignModal').classList.add('hidden');
    document.getElementById('assignModal').classList.remove('flex');
}

function toggleDepartment() {
    const role = document.getElementById('role').value;
    const departmentField = document.getElementById('departmentField');
    const departmentId = document.getElementById('department_id');
    
    if (role === 'Doctor' || role === 'Radiologist') {
        departmentField.classList.remove('hidden');
        departmentId.required = true;
    } else {
        departmentField.classList.add('hidden');
        departmentId.required = false;
        departmentId.value = '';
    }
}
</script>
@endsection


