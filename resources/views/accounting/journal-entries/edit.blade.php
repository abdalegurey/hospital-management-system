@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Edit: {{ $journalEntry->entry_number }}</h1>
                <p class="text-gray-600 mt-1">Update journal entry</p>
            </div>
            <a href="{{ route('accounting.journal-entries.show', $journalEntry) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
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

        <form method="POST" action="{{ route('accounting.journal-entries.update', $journalEntry) }}" id="journalEntryForm">
            @csrf
            @method('PUT')

            <!-- Header Information -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reference</label>
                        <input type="text" name="reference" value="{{ old('reference', $journalEntry->reference) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Accounting Date *</label>
                        <input type="date" name="accounting_date" value="{{ old('accounting_date', $journalEntry->accounting_date->format('Y-m-d')) }}" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Journal *</label>
                        <select name="journal_type" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Miscellaneous Operations" @selected(old('journal_type', $journalEntry->journal_type) === 'Miscellaneous Operations')>Miscellaneous Operations</option>
                            <option value="Sales" @selected(old('journal_type', $journalEntry->journal_type) === 'Sales')>Sales</option>
                            <option value="Purchases" @selected(old('journal_type', $journalEntry->journal_type) === 'Purchases')>Purchases</option>
                            <option value="Point of Sale" @selected(old('journal_type', $journalEntry->journal_type) === 'Point of Sale')>Point of Sale</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="2" 
                              class="w-full px-4 py-2 border border-gray-300 rounded-md">{{ old('notes', $journalEntry->notes) }}</textarea>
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
                            @foreach($journalEntry->items as $index => $item)
                            <tr id="item-{{ $index + 1 }}">
                                <td class="px-4 py-3">
                                    <select name="items[{{ $index + 1 }}][financial_account_id]" required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                        <option value="">Select Account</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}" @selected($item->financial_account_id == $account->id)>
                                                {{ $account->account_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="relative">
                                        <select name="items[{{ $index + 1 }}][partner]" 
                                               id="partner-select-{{ $index + 1 }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                            <option value="">Select Partner</option>
                                            @foreach($partners as $partner)
                                                <option value="{{ $partner->name }}" @selected($item->partner === $partner->name)>
                                                    {{ $partner->name }}
                                                </option>
                                            @endforeach
                                            @if($item->partner && !$partners->contains('name', $item->partner))
                                                <option value="{{ $item->partner }}" selected>{{ $item->partner }}</option>
                                            @endif
                                        </select>
                                        <a href="#" onclick="openCreatePartnerModal({{ $index + 1 }}); return false;" 
                                           class="absolute right-2 top-2 text-xs text-blue-600 hover:text-blue-800 underline">
                                            Create Partner
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" name="items[{{ $index + 1 }}][label]"
                                           value="{{ $item->label }}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Label (Optional)">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" name="items[{{ $index + 1 }}][debit]" step="0.01" min="0" 
                                           value="{{ $item->debit }}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-right" 
                                           onchange="updateTotals()" oninput="updateTotals()">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" name="items[{{ $index + 1 }}][credit]" step="0.01" min="0" 
                                           value="{{ $item->credit }}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-right"
                                           onchange="updateTotals()" oninput="updateTotals()">
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button type="button" onclick="removeItem({{ $index + 1 }})" 
                                            class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            @endforeach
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
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Update Entry
                </button>
                <a href="{{ route('accounting.journal-entries.show', $journalEntry) }}" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </a>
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
let itemCount = {{ $journalEntry->items->count() }};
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
                    class="w-full px-3 py-2 border border-gray-300 rounded-md">
                <option value="">Select Account</option>
                ${accounts.map(acc => `<option value="${acc.id}">${acc.account_name}</option>`).join('')}
            </select>
        </td>
        <td class="px-4 py-3">
            <div class="relative">
                <select name="items[${itemCount}][partner]" 
                       id="partner-select-${itemCount}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Partner</option>
                    ${partners.map(p => `<option value="${p.name}">${p.name}</option>`).join('')}
                </select>
                <a href="#" onclick="openCreatePartnerModal(${itemCount}); return false;" 
                   class="absolute right-2 top-2 text-xs text-blue-600 hover:text-blue-800 underline">
                    Create Partner
                </a>
            </div>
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

// Initialize totals on page load
document.addEventListener('DOMContentLoaded', function() {
    updateTotals();
});
</script>
@endsection

