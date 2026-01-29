@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Create Salary Record</h1>
            <p class="text-gray-600 mt-1">Add a new salary record for an employee</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('hr.salaries.store') }}">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee *</label>
                        <select name="employee_id" required class="w-full border-gray-300 rounded-md @error('employee_id') border-red-500 @enderror">
                            <option value="">Select Employee</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ ($employeeId ?? '') == $emp->id ? 'selected' : '' }}>
                                    {{ $emp->full_name }} ({{ $emp->role }})
                                </option>
                            @endforeach
                        </select>
                        @error('employee_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Only approved & active employees are shown</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Month *</label>
                        <select name="month" required class="w-full border-gray-300 rounded-md">
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ ($month ?? date('m')) == $i ? 'selected' : '' }}>
                                    {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Year *</label>
                        <input type="number" name="year" value="{{ $year ?? date('Y') }}" min="2020" max="2100" required class="w-full border-gray-300 rounded-md">
                    </div>

                    <div id="salary-amount-field">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Salary Amount</label>
                        <input type="number" name="salary_amount" step="0.01" min="0" class="w-full border-gray-300 rounded-md" placeholder="0.00">
                    </div>

                    <div id="volunteer-amount-field" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Volunteer Amount</label>
                        <input type="number" name="volunteer_amount" step="0.01" min="0" class="w-full border-gray-300 rounded-md" placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status *</label>
                        <select name="payment_status" required class="w-full border-gray-300 rounded-md">
                            <option value="unpaid" selected>Unpaid</option>
                            <option value="paid">Paid</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Unpaid salaries will notify Accountant. All salaries require Admin approval.</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" rows="3" class="w-full border-gray-300 rounded-md" placeholder="Optional notes about this salary record"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('hr.salaries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-save mr-2"></i>Create Salary Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const employeeSelect = document.querySelector('select[name="employee_id"]');
        const salaryField = document.getElementById('salary-amount-field');
        const volunteerField = document.getElementById('volunteer-amount-field');
        const salaryInput = salaryField.querySelector('input');
        const volunteerInput = volunteerField.querySelector('input');
        
        // Store employee data for quick lookup
        @php
            $employeeDataArray = [];
            foreach($employees as $emp) {
                $employeeDataArray[$emp->id] = [
                    'employment_type' => $emp->employment_type ?? 'Salary',
                    'volunteer_amount' => $emp->volunteer_amount ?? null,
                    'salary' => $emp->salary ?? null,
                ];
            }
        @endphp
        const employeeData = @json($employeeDataArray);

        function updateFields(employeeId) {
            const employee = employeeData[employeeId];
            if (!employee) return;
            
            if (employee.employment_type === 'Salary') {
                salaryField.style.display = 'block';
                volunteerField.style.display = 'none';
                salaryInput.required = true;
                volunteerInput.required = false;
                // Pre-populate salary if available
                if (employee.salary && !salaryInput.value) {
                    salaryInput.value = employee.salary;
                }
            } else if (employee.employment_type === 'Volunteer') {
                salaryField.style.display = 'none';
                volunteerField.style.display = 'block';
                salaryInput.required = false;
                volunteerInput.required = true;
                // Pre-populate volunteer_amount if available
                if (employee.volunteer_amount && !volunteerInput.value) {
                    volunteerInput.value = employee.volunteer_amount;
                }
            }
        }

        employeeSelect.addEventListener('change', function() {
            const employeeId = this.value;
            if (employeeId) {
                updateFields(employeeId);
            }
        });
        
        // Initialize fields if employee is pre-selected
        if (employeeSelect.value) {
            updateFields(employeeSelect.value);
        }
    });
</script>
@endsection

