@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📋 Expenses Management</h1>
                <p class="text-gray-600 mt-1">Track and manage hospital expenses</p>
            </div>
            <a href="{{ route('finance.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Create Expense Form -->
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
        @endphp
        @include('finance.partials.searchable-combobox')
        <div class="bg-white rounded-lg shadow p-6 mb-6 overflow-visible">
            <h2 class="text-xl font-bold mb-4">Create New Expense</h2>
            <form method="POST" action="{{ route('finance.expenses.create') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <!-- Financial Account Selection - Cash/Bank only -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Account <span class="text-red-500">*</span>
                        </label>
                        <div class="finance-searchable-picker">
                            <input type="hidden" name="financial_account_id" id="expense-account-value" value="{{ old('financial_account_id') }}" required>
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

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Expense Type <span class="text-red-500">*</span></label>
                        <div class="finance-searchable-picker">
                            <input type="hidden" name="expense_type_id" id="expense-type-value" value="{{ old('expense_type_id') }}" required>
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
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01" required class="w-full px-4 py-2 border border-gray-300 rounded-md @error('amount') border-red-500 @enderror" placeholder="0.00">
                        @error('amount')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date <span class="text-red-500">*</span></label>
                        <input type="date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                        <input type="text" name="description" value="{{ old('description') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Expense description">
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <!-- Dynamic Fields Based on Expense Type -->
                <div id="salary_fields" style="display: none;" class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select Employee <span class="text-red-500">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md @error('employee_id') border-red-500 @enderror">
                            <option value="">-- Select Employee --</option>
                            @if(isset($employees) && $employees->count() > 0)
                                @foreach($employees as $employee)
                                    <option value="{{ $employee['id'] }}" 
                                            data-salary="{{ $employee['salary'] ?? 0 }}"
                                            {{ old('employee_id') == $employee['id'] ? 'selected' : '' }}>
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
                               value="{{ old('salary_decrease', 0) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Enter deduction amount (e.g., 20)</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Increase (Bonus/Allowance) <span class="text-gray-500">(Optional)</span>
                        </label>
                        <input type="number" id="salary_increase" name="salary_increase" step="0.01" min="0" 
                               value="{{ old('salary_increase', 0) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                               placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Enter bonus or allowance amount (e.g., 50)</p>
                    </div>
                </div>
                <div id="salary_fields_row2" style="display: none;" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Salary Month (Optional)
                        </label>
                        <input type="month" name="salary_month" id="salary_month" value="{{ old('salary_month', date('Y-m')) }}" 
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
                                    <option value="{{ $user->id }}" {{ old('professional_id') == $user->id ? 'selected' : '' }}>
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
                
                <div class="mt-4">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-plus mr-2"></i>Create Expense
                    </button>
                </div>
            </form>
        </div>
        
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const salaryFields = document.getElementById('salary_fields');
                const salaryFieldsRow2 = document.getElementById('salary_fields_row2');
                const professionalFields = document.getElementById('professional_fields');
                const employeeSelect = document.getElementById('employee_id');
                const salaryAmountInput = document.getElementById('salary_amount');
                const salaryDecreaseInput = document.getElementById('salary_decrease');
                const salaryIncreaseInput = document.getElementById('salary_increase');
                const calculatedAmountInput = document.getElementById('calculated_amount');
                const amountInput = document.querySelector('input[name="amount"]');
                
                function toggleDynamicFields(category) {
                    // Hide all dynamic fields first
                    salaryFields.style.display = 'none';
                    salaryFieldsRow2.style.display = 'none';
                    professionalFields.style.display = 'none';
                    employeeSelect.removeAttribute('required');
                    
                    // Reset salary fields
                    salaryAmountInput.value = '';
                    salaryDecreaseInput.value = '0';
                    salaryIncreaseInput.value = '0';
                    calculatedAmountInput.value = '';
                    
                    // Show fields based on category
                    if (category === 'salary') {
                        salaryFields.style.display = 'grid';
                        salaryFieldsRow2.style.display = 'grid';
                        employeeSelect.setAttribute('required', 'required');
                    } else if (category === 'professional_fees') {
                        professionalFields.style.display = 'block';
                    }
                }
                
                initFinanceSearchablePicker({
                    key: 'expense-account',
                    hiddenInput: document.getElementById('expense-account-value'),
                    searchInput: document.getElementById('expense-account-search'),
                    listEl: document.getElementById('expense-account-list'),
                    toggleBtn: document.getElementById('expense-account-toggle'),
                    items: @json($accountPickerItems),
                    selectedId: @json(old('financial_account_id')),
                });

                initFinanceSearchablePicker({
                    key: 'expense-type',
                    hiddenInput: document.getElementById('expense-type-value'),
                    searchInput: document.getElementById('expense-type-search'),
                    listEl: document.getElementById('expense-type-list'),
                    toggleBtn: document.getElementById('expense-type-toggle'),
                    items: @json($expenseTypePickerItems),
                    selectedId: @json(old('expense_type_id')),
                    onSelect: (item) => toggleDynamicFields(item?.category || null),
                });

                const typePicker = window.financeSearchablePickers['expense-type'];
                toggleDynamicFields(typePicker?.selectedItem?.category || null);
                
                // Auto-fill salary when employee is selected
                employeeSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const salary = selectedOption ? parseFloat(selectedOption.getAttribute('data-salary') || 0) : 0;
                    
                    salaryAmountInput.value = salary.toFixed(2);
                    calculateFinalAmount();
                });
                
                // Calculate final amount when decrease changes
                salaryDecreaseInput.addEventListener('input', function() {
                    calculateFinalAmount();
                });
                
                // Calculate final amount when increase changes
                salaryIncreaseInput.addEventListener('input', function() {
                    calculateFinalAmount();
                });
                
                // Function to calculate final amount
                function calculateFinalAmount() {
                    const salary = parseFloat(salaryAmountInput.value || 0);
                    const decrease = parseFloat(salaryDecreaseInput.value || 0);
                    const increase = parseFloat(salaryIncreaseInput.value || 0);
                    const finalAmount = Math.max(0, salary - decrease + increase);
                    
                    calculatedAmountInput.value = finalAmount.toFixed(2);
                    
                    // Auto-update the main amount field
                    if (amountInput) {
                        amountInput.value = finalAmount.toFixed(2);
                    }
                }
                
                // Initialize on page load — expense type picker handles category via onSelect
                
                // If employee is already selected (from old form data), trigger calculation
                if (employeeSelect.value) {
                    employeeSelect.dispatchEvent(new Event('change'));
                }
            });
        </script>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('finance.expenses') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
                        <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Approved</option>
                        <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Expense Type</label>
                    <select name="expense_type_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Types</option>
                        @foreach($expenseTypes as $category => $types)
                            <optgroup label="{{ ucfirst(str_replace('_', ' ', $category)) }}">
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected(($filters['expense_type_id'] ?? '') == $type->id)>
                                        {{ $type->expense_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </button>
                    <a href="{{ route('finance.expenses.list.pdf', request()->query()) }}"
                       target="_blank"
                       class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 inline-flex items-center"
                       title="Open PDF with current filters">
                        <i class="fas fa-file-pdf mr-1"></i> PDF
                    </a>
                </div>
            </form>
        </div>

        <!-- Expenses Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Employee</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Approved By</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($expenses as $expense)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $expense->description }}</td>
                            <td class="px-6 py-4">
                                @if($expense->financialAccount)
                                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                        {{ $expense->financialAccount->account_name }}
                                    </span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($expense->expenseType)
                                    <span class="font-semibold">{{ $expense->expenseType->expense_name }}</span>
                                    @if($expense->expenseType->category)
                                        <br><span class="text-xs text-gray-500">({{ ucfirst(str_replace('_', ' ', $expense->expenseType->category)) }})</span>
                                    @endif
                                @else
                                    <span class="text-gray-500">{{ $expense->expense_type_label ?? 'Others' }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($expense->employee_id && $expense->employee)
                                    @php
                                        // Check if expense type is Salary
                                        $isSalary = $expense->expenseType && $expense->expenseType->category === 'salary';
                                        $employeeName = $expense->employee->name ?? 'N/A';
                                        $employeeRole = $expense->employee->role ?? 'N/A';
                                    @endphp
                                    @if($isSalary)
                                        {{-- Display "Name - Role" format for Salary expenses --}}
                                        <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                            {{ $employeeName }} - {{ $employeeRole }}
                                        </span>
                                    @else
                                        @php
                                            $hrStaff = \App\Models\HRStaff::where('user_id', $expense->employee_id)->first();
                                        @endphp
                                        @if($hrStaff)
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                                {{ $hrStaff->full_name }}
                                            </span>
                                            <br><span class="text-xs text-gray-500">ID: {{ $hrStaff->employee_id }}</span>
                                        @else
                                            <span class="text-gray-400">{{ $employeeName }}</span>
                                        @endif
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">-${{ number_format($expense->amount, 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusMap = [
                                        'pending' => ['class' => 'bg-yellow-100 text-yellow-800', 'label' => 'Pending'],
                                        'approved' => ['class' => 'bg-green-100 text-green-800', 'label' => 'Approved'],
                                        'rejected' => ['class' => 'bg-red-100 text-red-800', 'label' => 'Rejected'],
                                    ];
                                    $status = $statusMap[$expense->status] ?? ['class' => 'bg-gray-100 text-gray-800', 'label' => ucfirst($expense->status)];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $status['class'] }}">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4">{{ $expense->expense_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @include('accounting.partials.journal-ref', ['model' => $expense])
                            </td>
                            <td class="px-6 py-4">{{ $expense->createdBy->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">
                                @if($expense->approvedBy)
                                    <span class="text-sm">{{ $expense->approvedBy->name }}</span>
                                    @if($expense->approved_at)
                                        <br><span class="text-xs text-gray-500">{{ $expense->approved_at->format('M d, Y') }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($expense->approvedBy)
                                    {{ $expense->approvedBy->name }}
                                    @if($expense->approved_at)
                                        <br><span class="text-xs text-gray-500">{{ $expense->approved_at->format('M d, Y') }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- View Action (All Statuses) -->
                                    <a href="{{ route('finance.expenses.view', $expense) }}" 
                                       class="text-blue-600 hover:text-blue-800" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- PDF Print (All Statuses) -->
                                    <a href="{{ route('finance.expenses.pdf', $expense) }}" 
                                       target="_blank"
                                       class="text-purple-600 hover:text-purple-800" 
                                       title="Print PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>

                                    <!-- Edit Action (Pending/Approved) -->
                                    @if(in_array($expense->status, ['pending', 'approved']))
                                    <a href="{{ route('finance.expenses.edit', $expense) }}" 
                                       class="text-yellow-600 hover:text-yellow-800" 
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif

                                    <!-- Approve Action (Pending Only, Admin/Accountant Only) -->
                                    @if($expense->status === 'pending' && in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'accountant']))
                                    <form method="POST" action="{{ route('finance.expenses.approve', $expense) }}" class="inline" 
                                          onsubmit="return confirm('Approve this expense? Amount will be deducted from the account.');">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-800" title="Approve">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                    </form>
                                    @endif

                                    <!-- Reject Action (Pending Only, Admin/Accountant Only) -->
                                    @if($expense->status === 'pending' && in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'accountant']))
                                    <button type="button" 
                                            onclick="showRejectModal('{{ $expense->id }}', '{{ addslashes($expense->description) }}')"
                                            class="text-red-600 hover:text-red-800" 
                                            title="Reject">
                                        <i class="fas fa-times-circle"></i>
                                    </button>
                                    @endif

                                    <!-- Delete Action (Pending Only) -->
                                    @if($expense->status === 'pending')
                                    <form method="POST" action="{{ route('finance.expenses.delete', $expense) }}" class="inline" 
                                          onsubmit="return confirm('Are you sure you want to delete this pending expense?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="px-6 py-12 text-center text-gray-500">No expenses found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($expenses->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Reject Expense Modal -->
<div id="rejectModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Reject Expense</h3>
            <p class="text-sm text-gray-600 mb-4">Expense: <strong id="rejectExpenseDescription"></strong></p>
            
            <form id="rejectForm" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Rejection Reason (Optional)</label>
                    <textarea name="rejection_reason" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Enter reason for rejection..."></textarea>
                </div>
                
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeRejectModal()" 
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        Reject Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showRejectModal(expenseId, description) {
    document.getElementById('rejectExpenseDescription').textContent = description;
    document.getElementById('rejectForm').action = '{{ route("finance.expenses.reject", ":id") }}'.replace(':id', expenseId);
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
    document.getElementById('rejectForm').reset();
}

// Close modal when clicking outside
document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectModal();
    }
});
</script>
@endsection


