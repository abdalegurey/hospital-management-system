@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">✏️ Edit Expense</h1>
                <p class="text-gray-600 mt-1">Update expense details</p>
            </div>
            <a href="{{ route('finance.expenses') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Expenses
            </a>
        </div>

        <!-- Edit Expense Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-400"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Please fix the following errors:</h3>
                            <div class="mt-2 text-sm text-red-700">
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <form id="expense-edit-form" method="POST" action="{{ route('finance.expenses.update', $expense) }}">
                @csrf
                @method('PUT')

                @php
                    $accountPickerItems = $accounts->map(fn ($account) => [
                        'id' => $account->id,
                        'label' => $account->account_name,
                        'meta' => 'Balance: $' . number_format($account->current_balance, 2),
                    ])->values();
                    $expenseTypePickerItems = collect($expenseTypes ?? [])->flatMap(function ($types, $category) {
                        return collect($types)->map(fn ($type) => [
                            'id' => $type->id,
                            'label' => $type->expense_name,
                            'meta' => ucfirst(str_replace('_', ' ', $category)),
                            'category' => $type->category ?? 'operational',
                        ]);
                    })->values();
                    $selectedAccountId = old('financial_account_id', $expense->financial_account_id);
                    $selectedExpenseTypeId = old('expense_type_id', $expense->expense_type_id);
                @endphp
                @include('finance.partials.searchable-combobox')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Financial Account Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Account <span class="text-red-500">*</span>
                        </label>
                        <div class="finance-searchable-picker">
                            <input type="hidden" name="financial_account_id" id="expense-account-value" value="{{ $selectedAccountId }}" required>
                            <div class="relative">
                                <input type="text" id="expense-account-search"
                                       class="finance-searchable-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 @error('financial_account_id') border-red-500 @enderror"
                                       placeholder="Search cash or bank account..."
                                       autocomplete="off" role="combobox" aria-expanded="false" aria-controls="expense-account-list">
                                <button type="button" id="expense-account-toggle" class="finance-searchable-picker-toggle" tabindex="-1" aria-label="Show accounts">
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </button>
                            </div>
                            <ul id="expense-account-list" class="finance-searchable-picker-list hidden" role="listbox"></ul>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Cash and bank accounts only</p>
                        @error('financial_account_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Expense Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Expense Type <span class="text-red-500">*</span></label>
                        <div class="finance-searchable-picker">
                            <input type="hidden" name="expense_type_id" id="expense-type-value" value="{{ $selectedExpenseTypeId }}" required>
                            <div class="relative">
                                <input type="text" id="expense-type-search"
                                       class="finance-searchable-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 @error('expense_type_id') border-red-500 @enderror"
                                       placeholder="Search expense type..."
                                       autocomplete="off" role="combobox" aria-expanded="false" aria-controls="expense-type-list">
                                <button type="button" id="expense-type-toggle" class="finance-searchable-picker-toggle" tabindex="-1" aria-label="Show expense types">
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </button>
                            </div>
                            <ul id="expense-type-list" class="finance-searchable-picker-list hidden" role="listbox"></ul>
                        </div>
                        @error('expense_type_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" 
                               value="{{ old('amount', $expense->amount) }}" 
                               step="0.01" min="0.01" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md @error('amount') border-red-500 @enderror" 
                               placeholder="0.00">
                        @error('amount')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date <span class="text-red-500">*</span></label>
                        <input type="date" name="expense_date" 
                               value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d') ?? date('Y-m-d')) }}" 
                               required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        @error('expense_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                        <input type="text" name="description" 
                               value="{{ old('description', $expense->description) }}" 
                               required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                               placeholder="Expense description">
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Dynamic Fields Based on Expense Type -->
                <div id="salary_fields" style="display: {{ old('expense_type_id', $expense->expense_type_id) && $expense->expenseType && $expense->expenseType->category === 'salary' ? 'block' : 'none' }};" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Employee <span class="text-red-500">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md @error('employee_id') border-red-500 @enderror">
                            <option value="">-- Select Employee --</option>
                            @if(isset($employees) && $employees->count() > 0)
                                @foreach($employees as $employee)
                                    <option value="{{ $employee['id'] }}" {{ old('employee_id', $expense->employee_id) == $employee['id'] ? 'selected' : '' }}>
                                        {{ $employee['name'] }} - {{ $employee['role'] }}
                                    </option>
                                @endforeach
                            @else
                                <option value="" disabled>No active employees found</option>
                            @endif
                        </select>
                        @error('employee_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Salary Amount <span class="text-gray-500">(Auto-filled)</span>
                        </label>
                        <input type="number" id="salary_amount" step="0.01" min="0" readonly
                               class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Auto-filled from employee record</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Decrease (Punishment/Deduction) <span class="text-gray-500">(Optional)</span>
                        </label>
                        <input type="number" id="salary_decrease" name="salary_decrease" step="0.01" min="0" 
                               value="{{ old('salary_decrease', $expense->salary_decrease ?? 0) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Enter deduction amount (e.g., 20)</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Increase (Bonus/Allowance) <span class="text-gray-500">(Optional)</span>
                        </label>
                        <input type="number" id="salary_increase" name="salary_increase" step="0.01" min="0" 
                               value="{{ old('salary_increase', $expense->salary_increase ?? 0) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Enter bonus or allowance amount (e.g., 50)</p>
                    </div>
                </div>
                <div id="salary_fields_row2" style="display: {{ old('expense_type_id', $expense->expense_type_id) && $expense->expenseType && $expense->expenseType->category === 'salary' ? 'grid' : 'none' }};" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Salary Month (Optional)
                        </label>
                        <input type="month" name="salary_month" id="salary_month" value="{{ old('salary_month', $expense->salary_month ?? date('Y-m')) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md @error('salary_month') border-red-500 @enderror">
                        <p class="text-xs text-gray-500 mt-1">Format: YYYY-MM (e.g., 2026-01)</p>
                        @error('salary_month')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Calculated Amount <span class="text-green-600">(Final)</span>
                        </label>
                        <input type="number" id="calculated_amount" step="0.01" min="0" readonly
                               class="w-full px-4 py-2 border-2 border-green-500 rounded-md bg-green-50 font-bold text-green-700" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Salary - Decrease + Increase = Final Amount</p>
                    </div>
                </div>
                
                <div id="professional_fields" style="display: none;" class="mt-4 grid grid-cols-1 md:grid-cols-1 gap-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Professional (Optional)
                        </label>
                        <select name="professional_id" id="professional_id" class="w-full px-4 py-2 border border-gray-300 rounded-md @error('professional_id') border-red-500 @enderror">
                            <option value="">-- Select Professional --</option>
                            @if(isset($users))
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ old('professional_id', $expense->professional_id) == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->role }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <p class="text-xs text-gray-500 mt-1">External doctor, consultant, or specialist</p>
                        @error('professional_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Current Status Info -->
                <div class="mt-4 p-4 bg-gray-50 rounded-md">
                    <p class="text-sm text-gray-600">
                        <strong>Current Status:</strong> 
                        <span class="px-2 py-1 rounded text-xs font-bold 
                            {{ $expense->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                               ($expense->status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }}">
                            {{ ucfirst($expense->status) }}
                        </span>
                    </p>
                    <p class="text-xs text-gray-500 mt-1">Note: Pending and approved expenses can be edited. Rejected expenses cannot be edited.</p>
                </div>

                <!-- Actions -->
                <div class="mt-6 flex justify-end gap-4">
                    <a href="{{ route('finance.expenses') }}" 
                       class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" id="update-expense-btn"
                            onclick="this.disabled=true; this.innerHTML='<i class=\'fas fa-spinner fa-spin mr-2\'></i>Updating...'; this.form.submit(); return true;"
                            class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Expense edit form loaded');
    
    const form = document.getElementById('expense-edit-form');
    const submitBtn = document.getElementById('update-expense-btn');
    
    console.log('Form element:', form);
    console.log('Submit button:', submitBtn);
    console.log('Form action:', form ? form.action : 'N/A');
    
    if (form && submitBtn) {
        // Handle form submit event - just update button state, don't prevent submission
        form.addEventListener('submit', function(e) {
            console.log('Form submit event triggered');
            
            // Disable button to prevent double submission
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            
            // Don't prevent default - let form submit naturally
            return true;
        });
        
        const salaryFields = document.getElementById('salary_fields');
        const salaryFieldsRow2 = document.getElementById('salary_fields_row2');
        const employeeSelect = document.getElementById('employee_id');
        const salaryAmountInput = document.getElementById('salary_amount');
        const salaryDecreaseInput = document.getElementById('salary_decrease');
        const salaryIncreaseInput = document.getElementById('salary_increase');
        const calculatedAmountInput = document.getElementById('calculated_amount');
        const amountInput = document.querySelector('input[name="amount"]');

        function calculateFinalAmount() {
            if (!salaryAmountInput || !salaryDecreaseInput || !salaryIncreaseInput || !calculatedAmountInput) {
                return;
            }
            const salary = parseFloat(salaryAmountInput.value || 0);
            const decrease = parseFloat(salaryDecreaseInput.value || 0);
            const increase = parseFloat(salaryIncreaseInput.value || 0);
            const finalAmount = Math.max(0, salary - decrease + increase);
            calculatedAmountInput.value = finalAmount.toFixed(2);
            if (amountInput) amountInput.value = finalAmount.toFixed(2);
        }

        // Searchable account & expense type pickers
        function toggleEditSalaryFields(category) {
            if (!salaryFields) return;
            if (category === 'salary') {
                salaryFields.style.display = 'grid';
                if (salaryFieldsRow2) salaryFieldsRow2.style.display = 'grid';
                if (employeeSelect) employeeSelect.required = true;
            } else {
                salaryFields.style.display = 'none';
                if (salaryFieldsRow2) salaryFieldsRow2.style.display = 'none';
                if (employeeSelect) {
                    employeeSelect.required = false;
                    if (category !== 'salary') employeeSelect.value = '';
                }
            }
        }

        initFinanceSearchablePicker({
            key: 'expense-account',
            hiddenInput: document.getElementById('expense-account-value'),
            searchInput: document.getElementById('expense-account-search'),
            listEl: document.getElementById('expense-account-list'),
            toggleBtn: document.getElementById('expense-account-toggle'),
            items: @json($accountPickerItems),
            selectedId: @json($selectedAccountId),
        });

        initFinanceSearchablePicker({
            key: 'expense-type',
            hiddenInput: document.getElementById('expense-type-value'),
            searchInput: document.getElementById('expense-type-search'),
            listEl: document.getElementById('expense-type-list'),
            toggleBtn: document.getElementById('expense-type-toggle'),
            items: @json($expenseTypePickerItems),
            selectedId: @json($selectedExpenseTypeId),
            onSelect: (item) => toggleEditSalaryFields(item?.category || null),
        });

        const editTypePicker = window.financeSearchablePickers['expense-type'];
        toggleEditSalaryFields(editTypePicker?.selectedItem?.category || null);
        
        // Auto-fill salary when employee is selected
        if (employeeSelect && salaryAmountInput) {
            employeeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const salary = selectedOption ? parseFloat(selectedOption.getAttribute('data-salary') || 0) : 0;
                
                salaryAmountInput.value = salary.toFixed(2);
                calculateFinalAmount();
            });
        }
        
        // Calculate final amount when decrease or increase changes
        if (salaryDecreaseInput) {
            salaryDecreaseInput.addEventListener('input', calculateFinalAmount);
        }
        if (salaryIncreaseInput) {
            salaryIncreaseInput.addEventListener('input', calculateFinalAmount);
        }
        
        // Initialize calculation if employee is already selected
        if (employeeSelect && employeeSelect.value) {
            employeeSelect.dispatchEvent(new Event('change'));
        }
    } else {
        console.error('Form or submit button not found!');
    }
});
</script>
@endsection








