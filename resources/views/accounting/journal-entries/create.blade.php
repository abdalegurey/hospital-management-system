@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Draft</h1>
                <p class="text-gray-600 mt-1">Create a new journal entry</p>
            </div>
            <a href="{{ route('accounting.journal-entries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('accounting.journal-entries.store') }}" id="journalEntryForm">
            @csrf

            <!-- Header Information -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reference</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Accounting Date *</label>
                        <input type="date" name="accounting_date" value="{{ old('accounting_date', date('Y-m-d')) }}" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Journal *</label>
                        <select name="journal_type" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Miscellaneous Operations" @selected(old('journal_type') === 'Miscellaneous Operations')>Miscellaneous Operations</option>
                            <option value="Sales" @selected(old('journal_type') === 'Sales')>Sales</option>
                            <option value="Purchases" @selected(old('journal_type') === 'Purchases')>Purchases</option>
                            <option value="Point of Sale" @selected(old('journal_type') === 'Point of Sale')>Point of Sale</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="2" 
                              class="w-full px-4 py-2 border border-gray-300 rounded-md">{{ old('notes') }}</textarea>
                </div>
            </div>

            <!-- Journal Items -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold">Journal Items</h2>
                    <button type="button" onclick="addItem()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add a line
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Partner</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Label</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>
                                <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="itemsContainer">
                            <!-- Items will be added here dynamically -->
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-bold">Total:</td>
                                <td class="px-4 py-3 text-right font-bold" id="totalDebit">$0.00</td>
                                <td class="px-4 py-3 text-right font-bold" id="totalCredit">$0.00</td>
                                <td class="px-4 py-3"></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="px-4 py-3 text-center">
                                    <span id="balanceStatus" class="text-sm"></span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="px-6 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                    <i class="fas fa-save mr-2"></i>Save Draft
                </button>
                <a href="{{ route('accounting.journal-entries.index') }}" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Create Account Modal -->
<div id="createAccountModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-2xl font-bold text-gray-900">
                <i class="fas fa-plus-circle mr-2 text-green-600"></i>Create New Financial Account
            </h3>
            <button onclick="closeCreateAccountModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <form id="createAccountForm" onsubmit="saveAccount(event)">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Account Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Name *</label>
                    <input type="text" id="account_name_input" name="account_name" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-red-500 mt-1 hidden" id="account_name_error"></p>
                </div>

                <!-- Account Number -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Number</label>
                    <input type="text" id="account_number_input" name="account_number"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-red-500 mt-1 hidden" id="account_number_error"></p>
                </div>

                <!-- Account Type -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Type *</label>
                    <select id="account_type_input" name="account_type" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Type</option>
                        <optgroup label="Balance Sheet">
                            <optgroup label="Assets">
                                <option value="Receivable">Receivable</option>
                                <option value="Bank and Cash">Bank and Cash</option>
                                <option value="Current Assets">Current Assets</option>
                                <option value="Non-current Assets">Non-current Assets</option>
                                <option value="Prepayments">Prepayments</option>
                                <option value="Fixed Assets">Fixed Assets</option>
                            </optgroup>
                            <optgroup label="Liabilities">
                                <option value="Payable">Payable</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Current Liability">Current Liability</option>
                                <option value="Non-current Liability">Non-current Liability</option>
                            </optgroup>
                        </optgroup>
                        <optgroup label="Equity">
                            <option value="Equity">Equity</option>
                            <option value="Current Year Earnings">Current Year Earnings</option>
                        </optgroup>
                        <optgroup label="Profit & Loss">
                            <optgroup label="Income">
                                <option value="Income">Income</option>
                                <option value="Other Income">Other Income</option>
                            </optgroup>
                            <optgroup label="Expense">
                                <option value="Expenses">Expenses</option>
                                <option value="Other Expenses">Other Expenses</option>
                                <option value="Depreciation">Depreciation</option>
                                <option value="Cost of Revenue">Cost of Revenue</option>
                            </optgroup>
                        </optgroup>
                        <optgroup label="Other">
                            <option value="Off-Balance Sheet">Off-Balance Sheet</option>
                        </optgroup>
                    </select>
                    <p class="text-xs text-red-500 mt-1 hidden" id="account_type_error"></p>
                </div>

                <!-- Account Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Category *</label>
                    <select id="account_category_input" name="account_category" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Category</option>
                        <option value="Asset">Asset</option>
                        <option value="Liability">Liability</option>
                        <option value="Equity">Equity</option>
                        <option value="Income">Income</option>
                        <option value="Expense">Expense</option>
                    </select>
                    <p class="text-xs text-red-500 mt-1 hidden" id="account_category_error"></p>
                </div>

                <!-- Currency -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Currency *</label>
                    <input type="text" id="currency_input" name="currency" value="USD" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-red-500 mt-1 hidden" id="currency_error"></p>
                </div>

                <!-- Opening Balance -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Opening Balance *</label>
                    <input type="number" id="opening_balance_input" name="opening_balance" value="0" step="0.01" min="0" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-red-500 mt-1 hidden" id="opening_balance_error"></p>
                </div>

                <!-- Status -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                    <select id="status_input" name="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="closed">Closed</option>
                    </select>
                    <p class="text-xs text-red-500 mt-1 hidden" id="status_error"></p>
                </div>

                <!-- Description -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea id="description_input" name="description" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md"></textarea>
                </div>
            </div>

            <!-- Error Messages -->
            <div id="account_form_errors" class="hidden mt-4 bg-red-50 border border-red-200 rounded-lg p-3">
                <p class="text-sm text-red-700"></p>
            </div>

            <!-- Success Message -->
            <div id="account_form_success" class="hidden mt-4 bg-green-50 border border-green-200 rounded-lg p-3">
                <p class="text-sm text-green-700"></p>
            </div>

            <div class="flex gap-3 justify-end mt-6">
                <button type="button" onclick="closeCreateAccountModal()" 
                        class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" id="submitAccountBtn"
                        class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Create Partner Modal -->
<div id="createPartnerModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">Create New Partner</h3>
            <button onclick="closeCreatePartnerModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="createPartnerForm" onsubmit="savePartner(event)">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Partner Name *</label>
                <input type="text" id="partnerNameInput" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                       placeholder="Enter partner name">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                <select id="partnerTypeInput" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    <option value="customer">Customer</option>
                    <option value="supplier">Supplier</option>
                    <option value="vendor">Vendor</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeCreatePartnerModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Create Partner
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let itemCount = 0;
const accounts = @json($accounts);
const partners = @json($partners);

function addItem() {
    itemCount++;
    const container = document.getElementById('itemsContainer');
    const row = document.createElement('tr');
    row.id = `item-${itemCount}`;
    row.innerHTML = `
        <td class="px-4 py-3">
            <select name="items[${itemCount}][financial_account_id]" required
                    id="account-select-${itemCount}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md">
                <option value="">Select Account</option>
                ${accounts.map(acc => `<option value="${acc.id}">${acc.account_name}</option>`).join('')}
            </select>
            <a href="#" onclick="openCreateAccountModal(${itemCount}); return false;" 
               class="text-xs text-green-600 hover:text-green-800 underline mt-1 block">
                Create
            </a>
        </td>
        <td class="px-4 py-3">
            <select name="items[${itemCount}][partner]" 
                   id="partner-select-${itemCount}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                <option value="">Select Partner</option>
                ${partners.map(p => `<option value="${p.name}">${p.name}</option>`).join('')}
            </select>
            <a href="#" onclick="openCreatePartnerModal(${itemCount}); return false;" 
               class="text-xs text-green-600 hover:text-green-800 underline mt-1 block">
                Create Partner
            </a>
        </td>
        <td class="px-4 py-3">
            <input type="text" name="items[${itemCount}][label]"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Label (Optional)">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="items[${itemCount}][debit]" step="0.01" min="0" value="0"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-right" 
                   onchange="updateTotals()" oninput="updateTotals()">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="items[${itemCount}][credit]" step="0.01" min="0" value="0"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-right"
                   onchange="updateTotals()" oninput="updateTotals()">
        </td>
        <td class="px-4 py-3 text-center">
            <button type="button" onclick="removeItem(${itemCount})" 
                    class="text-red-600 hover:text-red-800">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    container.appendChild(row);
    updateTotals();
}

function removeItem(id) {
    const row = document.getElementById(`item-${id}`);
    if (row) {
        row.remove();
        updateTotals();
    }
}

function updateTotals() {
    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll('[name*="[debit]"]').forEach(input => {
        totalDebit += parseFloat(input.value || 0);
    });

    document.querySelectorAll('[name*="[credit]"]').forEach(input => {
        totalCredit += parseFloat(input.value || 0);
    });

    document.getElementById('totalDebit').textContent = '$' + totalDebit.toFixed(2);
    document.getElementById('totalCredit').textContent = '$' + totalCredit.toFixed(2);

    const difference = Math.abs(totalDebit - totalCredit);
    const statusEl = document.getElementById('balanceStatus');
    
    if (difference < 0.01) {
        statusEl.innerHTML = '<span class="text-green-600 font-semibold">✓ Balanced</span>';
    } else {
        statusEl.innerHTML = '<span class="text-red-600 font-semibold">⚠ Not Balanced (Difference: $' + difference.toFixed(2) + ')</span>';
    }
}

// Account Modal Functions
let currentAccountInputId = null;

function openCreateAccountModal(itemId) {
    currentAccountInputId = itemId;
    document.getElementById('createAccountModal').classList.remove('hidden');
    document.getElementById('createAccountForm').reset();
    document.getElementById('account_form_errors').classList.add('hidden');
    document.getElementById('account_form_success').classList.add('hidden');
    document.getElementById('currency_input').value = 'USD';
    document.getElementById('opening_balance_input').value = '0';
    document.getElementById('status_input').value = 'active';
    // Hide all error messages
    document.querySelectorAll('[id$="_error"]').forEach(el => el.classList.add('hidden'));
    document.getElementById('account_name_input').focus();
}

function closeCreateAccountModal() {
    document.getElementById('createAccountModal').classList.add('hidden');
    currentAccountInputId = null;
}

function saveAccount(event) {
    event.preventDefault();
    
    // Hide previous errors
    document.getElementById('account_form_errors').classList.add('hidden');
    document.getElementById('account_form_success').classList.add('hidden');
    document.querySelectorAll('[id$="_error"]').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    
    // Disable submit button
    const submitBtn = document.getElementById('submitAccountBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
    
    // Get form data
    const formData = new FormData(document.getElementById('createAccountForm'));
    
    // Submit via AJAX
    fetch('{{ route("financial-accounts.store") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.account) {
            // Show success message
            const successDiv = document.getElementById('account_form_success');
            successDiv.classList.remove('hidden');
            successDiv.querySelector('p').textContent = data.message || 'Account created successfully!';
            
            // Add new account to all account selects
            const newAccount = data.account || data;
            const accountOption = document.createElement('option');
            accountOption.value = newAccount.id;
            accountOption.textContent = newAccount.account_name;
            accountOption.selected = true;
            
            // Add to the current account select
            if (currentAccountInputId !== null) {
                const accountSelect = document.getElementById(`account-select-${currentAccountInputId}`);
                if (accountSelect) {
                    // Remove existing option if it exists
                    const existingOption = Array.from(accountSelect.options).find(opt => opt.value == newAccount.id);
                    if (!existingOption) {
                        accountSelect.appendChild(accountOption.cloneNode(true));
                    }
                    accountSelect.value = newAccount.id;
                }
            }
            
            // Add to all other account selects on the page
            document.querySelectorAll('[id^="account-select-"]').forEach(select => {
                if (currentAccountInputId === null || select.id !== `account-select-${currentAccountInputId}`) {
                    const existingOption = Array.from(select.options).find(opt => opt.value == newAccount.id);
                    if (!existingOption) {
                        const option = accountOption.cloneNode(true);
                        option.selected = false;
                        select.appendChild(option);
                    }
                }
            });
            
            // Update accounts array for future additions
            accounts.push({
                id: newAccount.id,
                account_name: newAccount.account_name
            });
            
            // Close modal after 1.5 seconds
            setTimeout(() => {
                closeCreateAccountModal();
            }, 1500);
        } else {
            // Show errors
            const errorDiv = document.getElementById('account_form_errors');
            errorDiv.classList.remove('hidden');
            
            if (data.errors) {
                let errorMessages = [];
                Object.keys(data.errors).forEach(field => {
                    const errorMsg = data.errors[field][0];
                    errorMessages.push(field.replace('_', ' ') + ': ' + errorMsg);
                    
                    // Show field-specific error
                    const errorEl = document.getElementById(field + '_error');
                    if (errorEl) {
                        errorEl.textContent = errorMsg;
                        errorEl.classList.remove('hidden');
                    }
                });
                errorDiv.querySelector('p').textContent = errorMessages.join(', ');
            } else {
                errorDiv.querySelector('p').textContent = data.message || 'An error occurred while creating the account.';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        const errorDiv = document.getElementById('account_form_errors');
        errorDiv.classList.remove('hidden');
        errorDiv.querySelector('p').textContent = 'An error occurred while creating the account. Please try again.';
    })
    .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Create Account';
    });
}

// Close modal when clicking outside
document.getElementById('createAccountModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreateAccountModal();
    }
});

// Partner Modal Functions
let currentPartnerInputId = null;

function openCreatePartnerModal(itemId) {
    currentPartnerInputId = itemId;
    document.getElementById('createPartnerModal').classList.remove('hidden');
    document.getElementById('partnerNameInput').value = '';
    document.getElementById('partnerNameInput').focus();
}

function closeCreatePartnerModal() {
    document.getElementById('createPartnerModal').classList.add('hidden');
    currentPartnerInputId = null;
}

function savePartner(event) {
    event.preventDefault();
    const partnerName = document.getElementById('partnerNameInput').value.trim();
    const partnerType = document.getElementById('partnerTypeInput').value;
    
    if (!partnerName) {
        alert('Please enter a partner name');
        return;
    }
    
    // Save partner via AJAX
    fetch('{{ route("accounting.partners.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            name: partnerName,
            type: partnerType
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add new partner to the select dropdown
            if (currentPartnerInputId !== null) {
                const partnerSelect = document.getElementById(`partner-select-${currentPartnerInputId}`);
                if (partnerSelect) {
                    // Add option if it doesn't exist
                    const existingOption = Array.from(partnerSelect.options).find(opt => opt.value === partnerName);
                    if (!existingOption) {
                        const option = document.createElement('option');
                        option.value = partnerName;
                        option.textContent = partnerName;
                        partnerSelect.appendChild(option);
                    }
                    // Select the new partner
                    partnerSelect.value = partnerName;
                }
                
                // Also add to all other partner selects on the page
                document.querySelectorAll('[id^="partner-select-"]').forEach(select => {
                    if (select.id !== `partner-select-${currentPartnerInputId}`) {
                        const existingOption = Array.from(select.options).find(opt => opt.value === partnerName);
                        if (!existingOption) {
                            const option = document.createElement('option');
                            option.value = partnerName;
                            option.textContent = partnerName;
                            select.appendChild(option);
                        }
                    }
                });
                
                // Update partners array for future additions
                partners.push({name: partnerName, type: partnerType});
            }
            closeCreatePartnerModal();
            // Show success message
            alert('Partner created successfully!');
        } else {
            alert('Error: ' + (data.message || 'Failed to create partner'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error creating partner: ' + error.message);
    });
}

// Add initial items
document.addEventListener('DOMContentLoaded', function() {
    addItem();
    addItem();
});
</script>
@endsection

