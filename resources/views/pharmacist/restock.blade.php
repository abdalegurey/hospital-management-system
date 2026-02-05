@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">📥 Restock Inventory</h2>
            <p class="text-gray-600 mt-1">Add stock to existing medicines (Quick restock without supplier tracking)</p>
            <div class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                <p class="text-sm text-green-800">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Note:</strong> Use this for quick restocking of existing medicines. 
                    For NEW medicine purchases with supplier/invoice tracking, use 
                    <a href="{{ route('pharmacist.purchases.create') }}" class="text-green-600 hover:text-green-800 underline font-semibold">Medicine Purchases</a> instead.
                </p>
            </div>
        </div>

        <!-- Restock Form -->
        <div class="bg-white rounded-lg shadow p-6">
            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">
                                There were {{ $errors->count() }} error(s) with your submission
                            </h3>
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

            @if (session('success'))
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">{{ session('success') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-times-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('pharmacist.restock.process') }}" id="restock-form">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Medicine Selection -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Medicine <span class="text-red-500">*</span></label>
                        <select name="medicine_id" id="medicine-select" required 
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Medicine --</option>
                            @foreach($medicines as $medicine)
                                <option value="{{ $medicine->id }}" 
                                        data-price="{{ $medicine->unit_price }}"
                                        @if(request('medicine_id') == $medicine->id) selected @endif>
                                    {{ $medicine->name }} (Current: {{ $medicine->stock_quantity }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Current stock levels shown in parentheses</p>
                    </div>

                    <!-- Batch Number -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batch Number</label>
                        <input type="text" name="batch_number"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="Enter batch/lot number">
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                        <input type="number" name="quantity" id="quantity" required min="1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="Number of units">
                    </div>

                    <!-- Unit Price -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price ($) <span class="text-red-500">*</span></label>
                        <input type="number" name="unit_price" id="unit-price" required min="0" step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="0.00">
                    </div>

                    <!-- Total Amount (Auto-calculated) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-calculator mr-1"></i>Total Amount (Auto-calculated)
                        </label>
                        <div class="bg-gradient-to-r from-green-50 to-blue-50 border-2 border-green-300 rounded-md p-4">
                            <p class="text-2xl font-bold text-green-700" id="total-amount">$0.00</p>
                            <p class="text-xs text-gray-600 mt-1">
                                <span id="calculation-display">Quantity × Unit Price = Total</span>
                            </p>
                        </div>
                    </div>

                    <!-- Supplier - REQUIRED -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Supplier <span class="text-red-500">*</span>
                        </label>
                        <select name="supplier_id" id="supplier_id" required
                                class="w-full px-4 py-2 border-2 border-blue-300 rounded-md focus:ring-2 focus:ring-green-500 @error('supplier_id') border-red-500 @enderror">
                            <option value="">-- Select Supplier --</option>
                            @isset($suppliers)
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }}{{ $supplier->company_name ? ' - ' . $supplier->company_name : '' }}
                                    </option>
                                @endforeach
                            @endisset
                        </select>
                        @error('supplier_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Supplier selection is required for inventory and payment tracking
                        </p>
                        <a href="#" onclick="event.preventDefault(); openCreateSupplierModal();" class="text-sm text-blue-600 hover:text-blue-800 mt-1 inline-block">
                            <i class="fas fa-plus-circle mr-1"></i>Create new supplier
                        </a>
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                  placeholder="Additional notes about this restock..."></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                    <a href="{{ route('pharmacist.inventory') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" id="restock-submit-btn" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        <i class="fas fa-check mr-2"></i>Confirm Restock
                    </button>
                </div>
            </form>
        </div>

        <!-- Current Stock Info -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
            <h4 class="font-semibold text-blue-900 mb-2">
                <i class="fas fa-info-circle mr-2"></i>Restock Information
            </h4>
            <ul class="text-sm text-blue-800 space-y-1">
                <li>✅ <strong>Select medicine</strong> from the dropdown</li>
                <li>✅ <strong>Select supplier</strong> (required for payment tracking)</li>
                <li>✅ <strong>Enter quantity</strong> and <strong>unit price</strong></li>
                <li>✅ <strong>Total amount</strong> is automatically calculated</li>
                <li>✅ System will:
                    <ul class="ml-4 mt-1 space-y-1">
                        <li>• Add stock to inventory</li>
                        <li>• Create purchase record</li>
                        <li>• Update average purchase price</li>
                        <li>• Link medicine to supplier</li>
                        <li>• Record IN transaction</li>
                        <li>• Update total inventory cost</li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Create Supplier Modal -->
<div id="createSupplierModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-2xl font-bold text-gray-900">
                    <i class="fas fa-plus-circle mr-2 text-green-600"></i>Create New Supplier
                </h3>
                <button type="button" onclick="closeCreateSupplierModal()" 
                        class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="createSupplierForm" onsubmit="submitCreateSupplier(event)">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Supplier Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="supplier_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        <p class="text-xs text-red-500 mt-1 hidden" id="supplier_name_error"></p>
                    </div>

                    <!-- Company Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                        <input type="text" name="company_name" id="supplier_company_name"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" id="supplier_email"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        <p class="text-xs text-red-500 mt-1 hidden" id="supplier_email_error"></p>
                    </div>

                    <!-- Phone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" id="supplier_phone"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                    </div>

                    <!-- Address -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <textarea name="address" id="supplier_address" rows="2"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"></textarea>
                    </div>

                    <!-- City -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                        <input type="text" name="city" id="supplier_city"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                    </div>

                    <!-- Country -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                        <input type="text" name="country" id="supplier_country"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <select name="status" id="supplier_status" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" id="supplier_notes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"></textarea>
                    </div>
                </div>

                <!-- Error Messages -->
                <div id="supplier_form_errors" class="hidden mt-4 bg-red-50 border border-red-200 rounded-lg p-3">
                    <p class="text-sm text-red-700"></p>
                </div>

                <!-- Success Message -->
                <div id="supplier_form_success" class="hidden mt-4 bg-green-50 border border-green-200 rounded-lg p-3">
                    <p class="text-sm text-green-700"></p>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-4 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeCreateSupplierModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" id="submitSupplierBtn"
                            class="bg-green-600 hover:bg-green-700 text-white px-8 py-2 rounded-lg shadow-lg transition">
                        <i class="fas fa-save mr-2"></i>Save Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Form validation and submission
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('restock-form');
    const submitBtn = document.getElementById('restock-submit-btn');
    
    // Medicine selection change handler
    document.getElementById('medicine-select').addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const price = option.getAttribute('data-price');
        if (price) {
            document.getElementById('unit-price').value = price;
            calculateTotal();
        }
    });

    // Quantity and price change handlers
    document.getElementById('quantity').addEventListener('input', calculateTotal);
    document.getElementById('unit-price').addEventListener('input', calculateTotal);

    // Form submission handler
    form.addEventListener('submit', function(e) {
        // Validate required fields
        const medicineId = document.getElementById('medicine-select').value;
        const supplierId = document.getElementById('supplier_id').value;
        const quantity = document.getElementById('quantity').value;
        const unitPrice = document.getElementById('unit-price').value;
        const total = parseFloat(document.getElementById('total-amount').textContent.replace('$', '')) || 0;
        
        if (!medicineId) {
            e.preventDefault();
            alert('⚠️ Please select a medicine');
            document.getElementById('medicine-select').focus();
            return false;
        }
        
        if (!supplierId) {
            e.preventDefault();
            alert('⚠️ Please select a supplier. Supplier selection is required for inventory and payment tracking.');
            document.getElementById('supplier_id').focus();
            document.getElementById('supplier_id').classList.add('border-red-500');
            return false;
        }
        
        if (!quantity || quantity <= 0) {
            e.preventDefault();
            alert('⚠️ Please enter a valid quantity (must be greater than 0)');
            document.getElementById('quantity').focus();
            return false;
        }
        
        if (!unitPrice || unitPrice <= 0) {
            e.preventDefault();
            alert('⚠️ Please enter a valid unit price (must be greater than 0)');
            document.getElementById('unit-price').focus();
            return false;
        }
        
        // Show confirmation with calculated values
        const medicineName = document.getElementById('medicine-select').options[document.getElementById('medicine-select').selectedIndex].text;
        const supplierName = document.getElementById('supplier_id').options[document.getElementById('supplier_id').selectedIndex].text;
        
        const confirmMessage = `Confirm Restock:\n\n` +
            `Medicine: ${medicineName}\n` +
            `Supplier: ${supplierName}\n` +
            `Quantity: ${quantity} units\n` +
            `Unit Price: $${parseFloat(unitPrice).toFixed(2)}\n` +
            `Total Amount: $${total.toFixed(2)}\n\n` +
            `This will:\n` +
            `• Add ${quantity} units to stock\n` +
            `• Create purchase record\n` +
            `• Update average purchase price\n` +
            `• Link to supplier for payment tracking`;
        
        if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
        }
        
        // Disable button to prevent double submission
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing Restock...';
        
        return true;
    });
});

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const price = parseFloat(document.getElementById('unit-price').value) || 0;
    const total = quantity * price;
    
    // Update total amount display
    document.getElementById('total-amount').textContent = `$${total.toFixed(2)}`;
    
    // Update calculation display
    const calcDisplay = document.getElementById('calculation-display');
    if (quantity > 0 && price > 0) {
        calcDisplay.textContent = `${quantity} × $${price.toFixed(2)} = $${total.toFixed(2)}`;
        calcDisplay.classList.remove('text-gray-600');
        calcDisplay.classList.add('text-green-700', 'font-semibold');
    } else {
        calcDisplay.textContent = 'Quantity × Unit Price = Total';
        calcDisplay.classList.remove('text-green-700', 'font-semibold');
        calcDisplay.classList.add('text-gray-600');
    }
}

// Initialize calculation on page load
document.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
});

// Create Supplier Modal Functions
function openCreateSupplierModal() {
    document.getElementById('createSupplierModal').classList.remove('hidden');
    document.getElementById('createSupplierForm').reset();
    document.getElementById('supplier_form_errors').classList.add('hidden');
    document.getElementById('supplier_form_success').classList.add('hidden');
    document.getElementById('supplier_name_error').classList.add('hidden');
    document.getElementById('supplier_email_error').classList.add('hidden');
}

function closeCreateSupplierModal() {
    document.getElementById('createSupplierModal').classList.add('hidden');
    document.getElementById('createSupplierForm').reset();
    document.getElementById('supplier_form_errors').classList.add('hidden');
    document.getElementById('supplier_form_success').classList.add('hidden');
}

function submitCreateSupplier(event) {
    event.preventDefault();
    
    // Hide previous errors
    document.getElementById('supplier_form_errors').classList.add('hidden');
    document.getElementById('supplier_form_success').classList.add('hidden');
    document.getElementById('supplier_name_error').classList.add('hidden');
    document.getElementById('supplier_email_error').classList.add('hidden');
    
    // Disable submit button
    const submitBtn = document.getElementById('submitSupplierBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
    
    // Get form data
    const formData = new FormData(document.getElementById('createSupplierForm'));
    
    // Submit via AJAX
    fetch('{{ route("pharmacist.suppliers.store") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success || data.message) {
            // Show success message
            const successDiv = document.getElementById('supplier_form_success');
            successDiv.classList.remove('hidden');
            successDiv.querySelector('p').textContent = data.message || 'Supplier created successfully!';
            
            // Add new supplier to dropdown
            const supplierSelect = document.getElementById('supplier_id');
            const newOption = document.createElement('option');
            newOption.value = data.supplier.id;
            newOption.textContent = data.supplier.name + (data.supplier.company_name ? ' - ' + data.supplier.company_name : '');
            newOption.selected = true;
            supplierSelect.appendChild(newOption);
            
            // Close modal after 1.5 seconds
            setTimeout(() => {
                closeCreateSupplierModal();
            }, 1500);
        } else {
            // Show errors
            const errorDiv = document.getElementById('supplier_form_errors');
            errorDiv.classList.remove('hidden');
            
            if (data.errors) {
                let errorMessages = [];
                if (data.errors.name) {
                    document.getElementById('supplier_name_error').textContent = data.errors.name[0];
                    document.getElementById('supplier_name_error').classList.remove('hidden');
                    errorMessages.push('Name: ' + data.errors.name[0]);
                }
                if (data.errors.email) {
                    document.getElementById('supplier_email_error').textContent = data.errors.email[0];
                    document.getElementById('supplier_email_error').classList.remove('hidden');
                    errorMessages.push('Email: ' + data.errors.email[0]);
                }
                errorDiv.querySelector('p').textContent = errorMessages.join(', ');
            } else {
                errorDiv.querySelector('p').textContent = data.message || 'An error occurred while creating the supplier.';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        const errorDiv = document.getElementById('supplier_form_errors');
        errorDiv.classList.remove('hidden');
        errorDiv.querySelector('p').textContent = 'An error occurred while creating the supplier. Please try again.';
    })
    .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Save Supplier';
    });
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('createSupplierModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeCreateSupplierModal();
            }
        });
    }
});
</script>
@endsection



