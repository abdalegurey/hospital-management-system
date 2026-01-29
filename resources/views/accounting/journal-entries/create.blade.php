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

        <!-- Create Partner Modal -->
        <div id="createPartnerModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-2xl font-bold text-gray-900">Create New Partner</h3>
                    <button type="button" onclick="closeCreatePartnerModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
                
                <form id="createPartnerForm" method="POST" action="{{ route('accounting.partners.store') }}">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Partner Name -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Partner Name *</label>
                            <input type="text" name="name" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="name_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="email_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Phone -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="text" name="phone"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="phone_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                            <input type="text" name="address"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="address_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Notes -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                            <textarea name="notes" rows="2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"></textarea>
                            <div id="notes_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-3 justify-end">
                        <button type="button" onclick="closeCreatePartnerModal()" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Create Partner
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Create Account Modal -->
        <div id="createAccountModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-2xl font-bold text-gray-900">Create New Account</h3>
                    <button type="button" onclick="closeCreateAccountModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
                
                <form id="createAccountForm" method="POST" action="{{ route('financial-accounts.store') }}">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Account Name -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Account Name *</label>
                            <input type="text" name="account_name" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="account_name_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Account Number -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Account Number</label>
                            <input type="text" name="account_number"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="account_number_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Account Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Account Type *</label>
                            <select name="account_type" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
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
                            <div id="account_type_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Account Category -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Account Category *</label>
                            <select name="account_category" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Category</option>
                                <option value="Asset">Asset</option>
                                <option value="Liability">Liability</option>
                                <option value="Equity">Equity</option>
                                <option value="Income">Income</option>
                                <option value="Expense">Expense</option>
                            </select>
                            <div id="account_category_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Currency -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Currency *</label>
                            <input type="text" name="currency" value="USD" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="currency_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Opening Balance -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Opening Balance *</label>
                            <input type="number" name="opening_balance" value="0" step="0.01" min="0" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <div id="opening_balance_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                            <select name="status" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="closed">Closed</option>
                            </select>
                            <div id="status_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>

                        <!-- Description -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" rows="2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"></textarea>
                            <div id="description_error" class="text-red-500 text-xs mt-1 hidden"></div>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-3 justify-end">
                        <button type="button" onclick="closeCreateAccountModal()" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Create Account
                        </button>
                    </div>
                </form>
            </div>
        </div>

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

<script>
let itemCount = 0;
let accounts = @json($accounts);
let partners = @json($partners ?? []);
let currentSelectElement = null; // Track which select element triggered the account modal
let currentPartnerSelectElement = null; // Track which select element triggered the partner modal

function openCreateAccountModal(selectElement) {
    currentSelectElement = selectElement;
    document.getElementById('createAccountModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeCreateAccountModal() {
    document.getElementById('createAccountModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    // Reset form
    document.getElementById('createAccountForm').reset();
    // Clear all error messages
    document.querySelectorAll('[id$="_error"]').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    currentSelectElement = null;
}

function openCreatePartnerModal(selectElement) {
    currentPartnerSelectElement = selectElement;
    document.getElementById('createPartnerModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeCreatePartnerModal() {
    document.getElementById('createPartnerModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    // Reset form
    document.getElementById('createPartnerForm').reset();
    // Clear all error messages
    document.querySelectorAll('[id$="_error"]').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    currentPartnerSelectElement = null;
}

// Handle account creation form submission
document.getElementById('createAccountForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitButton = this.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
    
    // Clear previous errors
    document.querySelectorAll('[id$="_error"]').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    
    fetch(this.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add new account to accounts array
            const newAccount = {
                id: data.account.id,
                account_name: data.account.account_name
            };
            accounts.push(newAccount);
            
            // Update all select dropdowns
            updateAllAccountSelects();
            
            // Select the new account in the current select element
            if (currentSelectElement) {
                currentSelectElement.value = data.account.id;
            }
            
            // Close modal
            closeCreateAccountModal();
            
            // Show success message
            showNotification('Account created successfully!', 'success');
        } else {
            // Display validation errors
            if (data.errors) {
                Object.keys(data.errors).forEach(field => {
                    const errorEl = document.getElementById(field + '_error');
                    if (errorEl) {
                        errorEl.textContent = data.errors[field][0];
                        errorEl.classList.remove('hidden');
                    }
                });
            } else if (data.message) {
                showNotification(data.message, 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while creating the account.', 'error');
    })
    .finally(() => {
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
    });
});

function updateAllAccountSelects() {
    // Update all account select dropdowns in the form
    document.querySelectorAll('select[name*="[financial_account_id]"]').forEach(select => {
        const currentValue = select.value;
        select.innerHTML = `
            <option value="">Select Account</option>
            ${accounts.map(acc => `<option value="${acc.id}">${acc.account_name}</option>`).join('')}
        `;
        select.value = currentValue;
        
        // Ensure the create account link exists below each select
        const parentTd = select.closest('td');
        if (parentTd) {
            // Remove existing create account link if any
            const existingLink = parentTd.querySelector('a[onclick*="openCreateAccountModal"]');
            if (existingLink) {
                existingLink.remove();
            }
            
            // Add new create account link
            const createLink = document.createElement('a');
            createLink.href = '#';
            createLink.className = 'text-xs text-blue-600 hover:text-blue-800 mt-1 inline-block';
            createLink.innerHTML = '<i class="fas fa-plus-circle mr-1"></i>Create Account';
            createLink.onclick = function(e) {
                e.preventDefault();
                openCreateAccountModal(select);
            };
            parentTd.appendChild(createLink);
        }
    });
}

function showNotification(message, type) {
    // Create a simple notification
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-md shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function addItem() {
    itemCount++;
    const container = document.getElementById('itemsContainer');
    const row = document.createElement('tr');
    row.id = `item-${itemCount}`;
    row.innerHTML = `
        <td class="px-4 py-3">
            <select name="items[${itemCount}][financial_account_id]" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md account-select">
                <option value="">Select Account</option>
                ${accounts.map(acc => `<option value="${acc.id}">${acc.account_name}</option>`).join('')}
            </select>
            <a href="#" onclick="event.preventDefault(); openCreateAccountModal(this.previousElementSibling);" 
               class="text-xs text-blue-600 hover:text-blue-800 mt-1 inline-block">
                <i class="fas fa-plus-circle mr-1"></i>Create Account
            </a>
        </td>
        <td class="px-4 py-3">
            <select name="items[${itemCount}][partner]" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md partner-select">
                <option value="">Select Partner</option>
                ${partners.map(partner => `<option value="${partner.name}">${partner.name}</option>`).join('')}
            </select>
            <a href="#" onclick="event.preventDefault(); openCreatePartnerModal(this.previousElementSibling);" 
               class="text-xs text-blue-600 hover:text-blue-800 mt-1 inline-block">
                <i class="fas fa-plus-circle mr-1"></i>Create Partner
            </a>
        </td>
        <td class="px-4 py-3">
            <input type="text" name="items[${itemCount}][label]"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Label">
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

// Add initial items
document.addEventListener('DOMContentLoaded', function() {
    addItem();
    addItem();
    
    // Close modals when clicking outside
    document.getElementById('createAccountModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreateAccountModal();
        }
    });
    
    document.getElementById('createPartnerModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreatePartnerModal();
        }
    });
});

// Handle partner creation form submission
document.getElementById('createPartnerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitButton = this.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
    
    // Clear previous errors
    document.querySelectorAll('[id$="_error"]').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    
    fetch(this.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add new partner to partners array
            const newPartner = {
                id: data.partner.id,
                name: data.partner.name
            };
            partners.push(newPartner);
            
            // Update all partner select dropdowns
            updateAllPartnerSelects();
            
            // Select the new partner in the current select element
            if (currentPartnerSelectElement) {
                currentPartnerSelectElement.value = data.partner.name;
            }
            
            // Close modal
            closeCreatePartnerModal();
            
            // Show success message
            showNotification('Partner created successfully!', 'success');
        } else {
            // Display validation errors
            if (data.errors) {
                Object.keys(data.errors).forEach(field => {
                    const errorEl = document.getElementById(field + '_error');
                    if (errorEl) {
                        errorEl.textContent = data.errors[field][0];
                        errorEl.classList.remove('hidden');
                    }
                });
            } else if (data.message) {
                showNotification(data.message, 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while creating the partner.', 'error');
    })
    .finally(() => {
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
    });
});

function updateAllPartnerSelects() {
    // Update all partner select dropdowns in the form
    document.querySelectorAll('select[name*="[partner]"]').forEach(select => {
        const currentValue = select.value;
        select.innerHTML = `
            <option value="">Select Partner</option>
            ${partners.map(partner => `<option value="${partner.name}">${partner.name}</option>`).join('')}
        `;
        select.value = currentValue;
        
        // Ensure the create partner link exists below each select
        const parentTd = select.closest('td');
        if (parentTd) {
            // Remove existing create partner link if any
            const existingLink = parentTd.querySelector('a[onclick*="openCreatePartnerModal"]');
            if (existingLink) {
                existingLink.remove();
            }
            
            // Add new create partner link
            const createLink = document.createElement('a');
            createLink.href = '#';
            createLink.className = 'text-xs text-blue-600 hover:text-blue-800 mt-1 inline-block';
            createLink.innerHTML = '<i class="fas fa-plus-circle mr-1"></i>Create Partner';
            createLink.onclick = function(e) {
                e.preventDefault();
                openCreatePartnerModal(select);
            };
            parentTd.appendChild(createLink);
        }
    });
}
</script>
@endsection

