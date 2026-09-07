@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                @if(($isEditMode ?? false) === true)
                    ✏️ Edit Prescription #{{ $prescription->id }}
                @else
                    ✅ Complete Prescription #{{ $prescription->id }}
                @endif
            </h1>
            <p class="text-gray-600 mt-1">
                @if(($isEditMode ?? false) === true)
                    Update pharmacy sale details using the same completion form
                @else
                    Record sales and mark prescription as completed
                @endif
            </p>
        </div>
        <a href="{{ route('pharmacist.prescriptions') }}" 
           class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <h3 class="font-bold">Please fix the following errors:</h3>
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Prescription Details -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-file-prescription text-blue-600 mr-2"></i>
                    Prescription Details
                </h2>
                
                <div class="space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 uppercase">Patient</p>
                        <p class="text-sm font-medium text-gray-900">
                            {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Doctor</p>
                        <p class="text-sm font-medium text-gray-900">
                            Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Diagnosis</p>
                        <p class="text-sm text-gray-700">{{ $prescription->diagnosis }}</p>
                    </div>

                    @if($prescription->notes)
                        <div>
                            <p class="text-xs text-gray-500 uppercase">Notes</p>
                            <p class="text-sm text-gray-700">{{ $prescription->notes }}</p>
                        </div>
                    @endif

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Prescribed Date</p>
                        <p class="text-sm text-gray-700">{{ $prescription->created_at->format('M d, Y h:i A') }}</p>
                    </div>
                </div>

                <!-- Prescribed Medicines -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-md font-bold text-gray-900 mb-3">
                        <i class="fas fa-pills text-purple-600 mr-2"></i>
                        Prescribed Medicines
                    </h3>
                    <div class="space-y-3">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $medicine)
                                <div class="bg-gray-50 p-3 rounded-lg">
                                    <div class="flex items-center justify-between">
                                        <p class="font-medium text-gray-900">{{ $medicine['name'] }}</p>
                                        @if(isset($medicine['type_name']))
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                {{ $medicine['type_name'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-600 mt-1">
                                        <strong>Qty:</strong> {{ $medicine['quantity'] }} | 
                                        <strong>Dosage:</strong> {{ $medicine['dosage'] }} | 
                                        <strong>Freq:</strong> {{ $medicine['frequency'] }}
                                    </p>
                                    @if(!empty($medicine['instructions']))
                                        <p class="text-xs text-gray-500 mt-1 italic">{{ $medicine['instructions'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <p class="text-sm text-gray-500 italic">No medicine data available for this prescription.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Recording Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-cash-register text-green-600 mr-2"></i>
                    Record Sales
                </h2>
                <p class="text-sm text-gray-600 mb-6">
                    The read-only field shows what the doctor wrote. <strong>Quantity</strong> and <strong>selling price</strong> are filled from the prescription — you must choose <strong>Medicine from inventory</strong> yourself for each line.
                </p>

                @php
                    $inventoryIssueCount = collect($prescriptionInventoryAlerts ?? [])
                        ->filter(fn ($a) => ($a['status'] ?? 'available') !== 'available')
                        ->count();
                @endphp
                @if($inventoryIssueCount > 0)
                    <div id="prescription-inventory-summary" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                        <p class="font-semibold">
                            <i class="fas fa-exclamation-circle mr-1"></i>
                            {{ $inventoryIssueCount }} prescribed medicine{{ $inventoryIssueCount === 1 ? '' : 's' }} cannot be dispensed from current stock
                        </p>
                        <p class="mt-1 text-xs text-red-800">Check the red notices on each line below. Add stock, restock, or select a substitute before completing the sale.</p>
                    </div>
                @endif

                <div id="prescription-stock-alert" class="mb-4 hidden rounded-lg border-2 border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"></div>

                <form method="POST" action="{{ ($isEditMode ?? false) ? route('pharmacist.prescriptions.update', $prescription->id) : route('pharmacist.complete-prescription-submit', $prescription->id) }}" id="salesForm">
                    @csrf
                    @if(($isEditMode ?? false) === true)
                        @method('PUT')
                    @endif

                    <div id="sales-container" class="space-y-4 mb-6">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $index => $prescribed)
                            @php
                                $selectedMedicineId = old('sales.'.$index.'.medicine_id', ($isEditMode ?? false) ? ($prescribed['medicine_id'] ?? null) : null);
                                $prescribedName = ($isEditMode ?? false)
                                    ? (($doctorPrescribedMedicines ?? [])[$index]['name'] ?? $prescribed['name'] ?? '')
                                    : ($prescribed['name'] ?? '');
                                $prescribedType = ($isEditMode ?? false)
                                    ? (($doctorPrescribedMedicines ?? [])[$index]['type_name'] ?? $prescribed['type_name'] ?? '')
                                    : ($prescribed['type_name'] ?? '');
                                $inventoryAlert = ($prescriptionInventoryAlerts ?? [])[$index] ?? ['status' => 'available', 'message' => ''];
                            @endphp
                            <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50 {{ ($inventoryAlert['status'] ?? 'available') !== 'available' ? 'ring-2 ring-red-200' : '' }}"
                                 data-prescribed-name="{{ e($prescribedName) }}"
                                 data-prescribed-type="{{ e($prescribedType) }}"
                                 data-inventory-status="{{ $inventoryAlert['status'] ?? 'available' }}">
                                @if(($isEditMode ?? false) === true)
                                    @include('pharmacist.partials.doctor-prescribed-readonly', [
                                        'entry' => ($doctorPrescribedMedicines ?? [])[$index] ?? null,
                                        'fallback' => "— No matching line on doctor's prescription (added at dispensing) —",
                                    ])
                                @else
                                    @include('pharmacist.partials.doctor-prescribed-readonly', ['entry' => $prescribed])
                                @endif
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                    <div class="md:col-span-5">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Medicine from inventory <span class="text-red-500">*</span>
                                        </label>
                                        @include('pharmacist.partials.medicine-search-combobox', [
                                            'fieldName' => 'sales['.$index.'][medicine_id]',
                                            'availableMedicines' => $availableMedicines,
                                            'optionsPartial' => 'pharmacist.partials.inventory-medicine-option',
                                            'selectedId' => $selectedMedicineId,
                                            'theme' => 'green',
                                            'compact' => true,
                                        ])
                                        @include('pharmacist.partials.prescription-inventory-notice', ['alert' => $inventoryAlert])
                                    </div>

                                    <!-- Quantity -->
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Quantity <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" 
                                               name="sales[{{ $index }}][quantity]" 
                                               id="quantity_{{ $index }}"
                                               min="1" 
                                               required 
                                               value="{{ old('sales.'.$index.'.quantity', $prescribed['quantity']) }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="prescription-qty-input w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                        <p class="stock-available-hint mt-1 text-xs text-gray-500 leading-tight hidden"></p>
                                        <p class="stock-warning-msg mt-1 text-xs font-semibold text-red-600 leading-tight hidden"></p>
                                    </div>

                                    <!-- Selling Price -->
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Selling Price (₹) <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" 
                                               name="sales[{{ $index }}][unit_price]" 
                                               id="unit_price_{{ $index }}"
                                               step="0.01" 
                                               min="0" 
                                               required 
                                               value="{{ old('sales.'.$index.'.unit_price', $prescribed['unit_price'] ?? '') }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>

                                    <!-- Line Discount -->
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Discount (₹)
                                        </label>
                                        <input type="number"
                                               name="sales[{{ $index }}][discount]"
                                               id="line_discount_{{ $index }}"
                                               step="0.01"
                                               min="0"
                                               value="{{ old('sales.'.$index.'.discount', $prescribed['discount'] ?? 0) }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>

                                <!-- Total Display -->
                                <div class="mt-3 flex justify-between items-center">
                                    <div class="text-sm space-x-3">
                                        <span><strong>Gross:</strong> <span id="gross_{{ $index }}" class="font-semibold text-gray-700">₹0.00</span></span>
                                        <span><strong>Discount:</strong> <span id="discount_{{ $index }}" class="font-semibold text-orange-600">-₹0.00</span></span>
                                        <span><strong>Total Cost:</strong> <span id="total_{{ $index }}" class="text-green-600 font-bold">₹0.00</span></span>
                                    </div>
                                    @if($index > 0)
                                        <button type="button" 
                                                onclick="removeSale(this)" 
                                                class="text-red-600 hover:text-red-800 text-sm">
                                            <i class="fas fa-trash mr-1"></i>Remove
                                        </button>
                                    @endif
                                </div>

                                <!-- Notes -->
                                <div class="mt-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                                    <input type="text" 
                                           name="sales[{{ $index }}][notes]" 
                                           placeholder="Any notes about this sale..."
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                </div>
                            </div>
                            @endforeach
                        @else
                            <!-- If no medicine data, show empty form -->
                            @php $selectedMedicineId = old('sales.0.medicine_id'); @endphp
                            <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50"
                                 data-prescribed-name=""
                                 data-prescribed-type="">
                                @include('pharmacist.partials.doctor-prescribed-readonly', [
                                    'entry' => null,
                                    'fallback' => 'No prescribed medicine details on file for this prescription.',
                                ])
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                    <div class="md:col-span-5">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Medicine from inventory <span class="text-red-500">*</span></label>
                                        @include('pharmacist.partials.medicine-search-combobox', [
                                            'fieldName' => 'sales[0][medicine_id]',
                                            'availableMedicines' => $availableMedicines,
                                            'optionsPartial' => 'pharmacist.partials.inventory-medicine-option',
                                            'selectedId' => $selectedMedicineId,
                                            'theme' => 'green',
                                            'compact' => true,
                                        ])
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                        <input type="number" name="sales[0][quantity]" id="quantity_0" min="1" required value="{{ old('sales.0.quantity', 1) }}"
                                               oninput="calculateTotal(0)"
                                               class="prescription-qty-input w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                        <p class="stock-available-hint mt-1 text-xs text-gray-500 leading-tight hidden"></p>
                                        <p class="stock-warning-msg mt-1 text-xs font-semibold text-red-600 leading-tight hidden"></p>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price (₹) <span class="text-red-500">*</span></label>
                                        <input type="number" name="sales[0][unit_price]" id="unit_price_0" step="0.01" min="0" required
                                               value="{{ old('sales.0.unit_price') }}"
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Discount (₹)</label>
                                        <input type="number" name="sales[0][discount]" id="line_discount_0" step="0.01" min="0" value="{{ old('sales.0.discount', 0) }}"
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="text-sm space-x-3">
                                        <span><strong>Gross:</strong> <span id="gross_0" class="font-semibold text-gray-700">₹0.00</span></span>
                                        <span><strong>Discount:</strong> <span id="discount_0" class="font-semibold text-orange-600">-₹0.00</span></span>
                                        <span><strong>Total Cost:</strong> <span id="total_0" class="text-green-600 font-bold">₹0.00</span></span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                                    <input type="text" name="sales[0][notes]" placeholder="Any notes..."
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                </div>
                            </div>
                        @endif
                    </div>

                    <template id="prescription-medicine-combobox-tpl">
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'fieldName' => 'sales[__INDEX__][medicine_id]',
                            'availableMedicines' => $availableMedicines,
                            'optionsPartial' => 'pharmacist.partials.inventory-medicine-option',
                            'theme' => 'green',
                            'compact' => true,
                        ])
                    </template>

                    <!-- Add More Button -->
                    <button type="button" 
                            onclick="addSaleRow()" 
                            class="mb-6 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i>Add More Medicine
                    </button>

                    <!-- Discount -->
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4 mb-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Discount (₹)
                                </label>
                                <input type="number" name="discount" id="discount"
                                       step="0.01" min="0"
                                       value="{{ old('discount', (($isEditMode ?? false) && isset($existingInvoice)) ? ($existingInvoice->discount ?? 0) : 0) }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                       oninput="calculateGrandTotal(); updatePaymentAmount()">
                                <p class="text-xs text-gray-500 mt-1">Discount will be deducted from subtotal automatically.</p>
                            </div>
                            <div class="text-sm text-right">
                                <span class="text-gray-600">Discount Applied:</span>
                                <span id="main-discount-display" class="font-bold text-orange-600">-₹0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Grand Total -->
                    <div class="bg-green-50 border border-green-300 rounded-lg p-4 mb-6">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-gray-900">Grand Total:</span>
                            <span id="grand-total" class="text-2xl font-bold text-green-600">₹0.00</span>
                        </div>
                    </div>

                    <!-- Payment Method Selection -->
                    @php
                        $paymentEditInvoice = isset($existingInvoice) ? $existingInvoice : null;
                        $defaultPaymentMethod = old('payment_method', $paymentEditInvoice !== null ? ($paymentEditInvoice->financial_account_id ? 'direct_payment' : 'invoice') : '');
                    @endphp
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">
                            <i class="fas fa-money-bill-wave text-blue-600 mr-2"></i>
                            Payment Method <span class="text-red-500">*</span>
                        </h3>
                        
                        <div class="space-y-4">
                            <!-- Direct Payment Option -->
                            <div class="border-2 border-gray-300 rounded-lg p-4 payment-method-option" 
                                 onclick="selectPaymentMethod('direct_payment')"
                                 id="direct_payment_option">
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="payment_method" value="direct_payment"
                                           class="mr-3" {{ $defaultPaymentMethod === 'direct_payment' ? 'checked' : '' }} required onchange="togglePaymentFields()">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900">💰 Direct Payment</span>
                                        <p class="text-sm text-gray-600 mt-1">
                                            Customer pays immediately. Account balance will be updated.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <!-- Invoice Option -->
                            <div class="border-2 border-gray-300 rounded-lg p-4 payment-method-option"
                                 onclick="selectPaymentMethod('invoice')"
                                 id="invoice_option">
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="payment_method" value="invoice"
                                           class="mr-3" {{ $defaultPaymentMethod === 'invoice' ? 'checked' : '' }} required onchange="togglePaymentFields()">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900">📄 Invoice (Pay Later)</span>
                                        <p class="text-sm text-gray-600 mt-1">
                                            Create invoice for later payment. No account update at this time.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Direct payment fields hidden unless this method applies (shown on toggle or edit prefill). -->
                        <div id="direct_payment_fields" class="mt-4 {{ $defaultPaymentMethod === 'direct_payment' ? '' : 'hidden' }}">
                            <div class="bg-white rounded-lg p-4 border border-blue-300">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <!-- Financial Account Selection -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Select Account <span class="text-red-500">*</span>
                                        </label>
                                        <select name="financial_account_id" id="financial_account_id"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            <option value="">-- Select Account --</option>
                                            @foreach($financialAccounts as $account)
                                                <option value="{{ $account->id }}" @selected((string) old('financial_account_id', $paymentEditInvoice !== null ? $paymentEditInvoice->financial_account_id : '') === (string) $account->id)>
                                                    {{ $account->account_name }} 
                                                    @if($account->account_number)
                                                        (#{{ $account->account_number }})
                                                    @endif
                                                    ({{ $account->account_type }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($financialAccounts->isEmpty())
                                            <p class="text-xs text-red-500 mt-1">
                                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                                No active accounts available. Please 
                                                <a href="{{ route('financial-accounts.create') }}" class="text-blue-600 hover:underline">create an account</a> first.
                                            </p>
                                        @endif
                                    </div>

                                    <!-- Payment Amount -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Payment Amount <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="payment_amount" id="payment_amount"
                                               step="0.01" min="0" readonly
                                               value="{{ old('payment_amount', $defaultPaymentMethod === 'direct_payment' && $paymentEditInvoice !== null ? $paymentEditInvoice->amount_paid : '') }}"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100 text-gray-800 cursor-not-allowed"
                                               title="Calculated from sale lines and discount">
                                        <p id="payment_amount_hint" class="text-xs text-gray-500 mt-1">Auto-filled from amount due (not editable).</p>
                                        <div id="payment_amount_warning" class="mt-2 hidden rounded-md border border-red-300 bg-red-50 px-3 py-2 text-xs font-semibold text-red-800" role="alert"></div>
                                    </div>

                                    <!-- Payment Status -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Payment Status <span class="text-red-500">*</span>
                                        </label>
                                        @php $defaultPayStatus = old('payment_status', $paymentEditInvoice && in_array(($paymentEditInvoice->payment_status ?? ''), ['partially_paid'], true) ? 'partially_paid' : 'paid'); @endphp
                                        <select name="payment_status" id="payment_status"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                                onchange="syncPaymentAmountEditability()">
                                            <option value="paid" @selected($defaultPayStatus === 'paid')>Fully Paid</option>
                                            <option value="partially_paid" @selected($defaultPayStatus === 'partially_paid')>Partially Paid</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Payment Summary -->
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <div class="space-y-2">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-700">Subtotal:</span>
                                            <span id="payment-subtotal" class="font-semibold text-gray-900">₹0.00</span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-700">Discount:</span>
                                            <span id="payment-discount" class="font-semibold text-orange-600">-₹0.00</span>
                                        </div>
                                        <div id="payment-amount-paid-row" class="flex justify-between text-sm hidden">
                                            <span class="text-gray-700">Amount Paid:</span>
                                            <span id="payment-amount-paid" class="font-semibold text-blue-600">₹0.00</span>
                                        </div>
                                        <div class="flex justify-between text-base border-t border-gray-300 pt-2 mt-2">
                                            <span id="payment-due-label" class="font-bold text-gray-900">Amount Due:</span>
                                            <span id="payment-grand-total" class="font-bold text-green-600" data-amount="0.00">₹0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Invoice (pay later): show same total as read-only reference -->
                        <div id="invoice_payment_fields" class="mt-4 {{ $defaultPaymentMethod === 'invoice' ? '' : 'hidden' }}">
                            <div class="bg-white rounded-lg p-4 border border-blue-300">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Invoice amount (pay later)
                                </label>
                                <input type="text" id="invoice_payment_amount_display" readonly
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100 text-gray-800 cursor-not-allowed font-mono"
                                       value=""
                                       title="Total to invoice — matches Grand Total">
                                <p class="text-xs text-gray-500 mt-1">Matches <strong>Grand Total</strong>; customer pays when the invoice is settled.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end gap-4">
                        <a href="{{ route('pharmacist.prescriptions') }}" 
                           class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" id="submit-btn"
                                class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600">
                            @if(($isEditMode ?? false) === true)
                                <i class="fas fa-save mr-2"></i>Update Prescription Sale
                            @else
                                <i class="fas fa-check-circle mr-2"></i>Process Prescription
                            @endif
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let saleCount = {{ $prescription->medicines_data && is_array($prescription->medicines_data) ? count($prescription->medicines_data) : 1 }};

function escAttrPrescription(val) {
    return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function getPrescriptionRowMedicineOptions(row) {
    const combobox = row.querySelector('.medicine-search-combobox');
    if (combobox && Array.isArray(combobox._mscOptions)) {
        return combobox._mscOptions;
    }
    const select = row.querySelector('.medicine-select');
    if (!select) return [];
    return Array.from(select.options)
        .filter(o => o.value)
        .map(o => ({
            value: o.value,
            label: o.getAttribute('data-medicine-label') || o.textContent.trim(),
            stock: parseInt(o.getAttribute('data-stock') || '0', 10) || 0,
        }));
}

function getPrescriptionOptionMeta(medicineId, row) {
    const list = getPrescriptionRowMedicineOptions(row);
    return list.find(o => String(o.value) === String(medicineId)) || null;
}

function getPrescriptionMedicineMetaFromAnyRow(medId, rows) {
    for (const row of rows) {
        const meta = getPrescriptionOptionMeta(medId, row);
        if (meta) return meta;
    }
    return null;
}

function syncPrescriptionStockUi() {
    const banner = document.getElementById('prescription-stock-alert');
    const rows = document.querySelectorAll('#sales-container .sale-row');

    rows.forEach(row => {
        const qtyInput = row.querySelector('.prescription-qty-input, input[name*="[quantity]"]');
        const warn = row.querySelector('.stock-warning-msg');
        const hint = row.querySelector('.stock-available-hint');
        if (warn) {
            warn.classList.add('hidden');
            warn.innerHTML = '';
        }
        if (hint) {
            hint.classList.add('hidden');
            hint.textContent = '';
        }
        if (qtyInput) {
            qtyInput.classList.remove('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
        }

        const sel = row.querySelector('.medicine-select');
        const medId = sel && sel.value ? String(sel.value) : '';
        if (medId && hint) {
            const meta = getPrescriptionOptionMeta(medId, row);
            const stock = meta ? (parseInt(meta.stock, 10) || 0) : 0;
            hint.textContent = `Remaining stock: ${stock} unit${stock === 1 ? '' : 's'}`;
            hint.classList.remove('hidden');
        }
    });

    if (banner) {
        banner.classList.add('hidden');
        banner.innerHTML = '';
    }

    const agg = {};
    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const id = sel && sel.value ? String(sel.value) : '';
        if (!id) return;
        const qty = parseInt(row.querySelector('input[name*="[quantity]"]')?.value, 10) || 0;
        agg[id] = (agg[id] || 0) + qty;
    });

    const problems = [];
    Object.keys(agg).forEach(medId => {
        const needed = agg[medId];
        const meta = getPrescriptionMedicineMetaFromAnyRow(medId, rows);
        if (!meta) return;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (needed > stockSafe) {
            problems.push({
                medId,
                needed,
                stock: stockSafe,
                name: (meta.label && String(meta.label).trim()) ? String(meta.label).trim() : 'This medicine',
            });
        }
    });

    problems.forEach(p => {
        rows.forEach(row => {
            const sel = row.querySelector('.medicine-select');
            if (!sel || String(sel.value) !== String(p.medId)) return;
            const qtyInput = row.querySelector('input[name*="[quantity]"]');
            const rowQty = parseInt(qtyInput?.value, 10) || 0;
            const warn = row.querySelector('.stock-warning-msg');
            if (qtyInput) {
                qtyInput.classList.add('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
            }
            if (warn) {
                const lineMsg = rowQty > p.stock
                    ? `Warning: quantity (${rowQty}) is greater than remaining stock (${p.stock}).`
                    : `Warning: total for this medicine on this sale is ${p.needed}; only ${p.stock} in stock.`;
                warn.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i>' + lineMsg;
                warn.classList.remove('hidden');
            }
        });
    });

    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const medId = sel && sel.value ? String(sel.value) : '';
        if (!medId || problems.some(p => String(p.medId) === medId)) return;
        const meta = getPrescriptionOptionMeta(medId, row);
        if (!meta) return;
        const stock = parseInt(meta.stock, 10) || 0;
        const rowQty = parseInt(row.querySelector('input[name*="[quantity]"]')?.value, 10) || 0;
        if (rowQty > stock) {
            const qtyInput = row.querySelector('input[name*="[quantity]"]');
            const warn = row.querySelector('.stock-warning-msg');
            if (qtyInput) {
                qtyInput.classList.add('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
            }
            if (warn) {
                warn.innerHTML = `<i class="fas fa-exclamation-triangle mr-1"></i>Warning: quantity (${rowQty}) is greater than remaining stock (${stock}).`;
                warn.classList.remove('hidden');
            }
        }
    });

    if (banner && problems.length > 0) {
        banner.classList.remove('hidden');
        banner.innerHTML =
            '<p class="font-bold text-red-800"><i class="fas fa-exclamation-triangle mr-2"></i>Insufficient stock — cannot dispense more than available quantity</p>' +
            '<ul class="mt-2 list-disc list-inside space-y-1 text-red-700">' +
            problems.map(pr =>
                `<li><strong>${escAttrPrescription(pr.name)}</strong>: remaining <strong>${pr.stock}</strong>, requested <strong>${pr.needed}</strong> on this sale.</li>`
            ).join('') +
            '</ul>';
    }

    updatePrescriptionSubmitState();
}

function prescriptionHasStockViolations() {
    const rows = document.querySelectorAll('#sales-container .sale-row');
    const agg = {};
    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const id = sel && sel.value ? String(sel.value) : '';
        if (!id) return;
        const qty = parseInt(row.querySelector('input[name*="[quantity]"]')?.value, 10) || 0;
        agg[id] = (agg[id] || 0) + qty;
    });
    for (const medId of Object.keys(agg)) {
        const meta = getPrescriptionMedicineMetaFromAnyRow(medId, rows);
        if (!meta) continue;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (agg[medId] > stockSafe) return true;
    }
    return false;
}

function openPrescriptionStockWarningModal() {
    const modal = document.getElementById('prescriptionStockModal');
    const body = document.getElementById('prescriptionStockModalBody');
    const banner = document.getElementById('prescription-stock-alert');
    if (!modal || !body) return;
    body.innerHTML = banner && !banner.classList.contains('hidden')
        ? banner.innerHTML
        : '<p class="text-red-700">One or more quantities exceed remaining stock. Please reduce them before continuing.</p>';
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closePrescriptionStockWarningModal() {
    const modal = document.getElementById('prescriptionStockModal');
    if (modal) modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function parseMoneyText(text) {
    if (text == null || text === '') {
        return 0;
    }
    const cleaned = String(text).replace(/[^\d.-]/g, '');
    const value = parseFloat(cleaned);
    return Number.isFinite(value) ? value : 0;
}

function readGrandTotalFromDom() {
    const grandTotal = document.getElementById('grand-total');
    if (grandTotal?.dataset?.amount != null && grandTotal.dataset.amount !== '') {
        return parseMoneyText(grandTotal.dataset.amount);
    }
    const paymentGrandTotal = document.getElementById('payment-grand-total');
    if (paymentGrandTotal?.dataset?.amount != null && paymentGrandTotal.dataset.amount !== '') {
        return parseMoneyText(paymentGrandTotal.dataset.amount);
    }
    return parseMoneyText(grandTotal?.textContent || paymentGrandTotal?.textContent);
}

function readAmountDueFromDom() {
    return readGrandTotalFromDom();
}

function updatePaymentSummaryDisplay() {
    const grandTotal = readGrandTotalFromDom();
    const paymentStatus = document.getElementById('payment_status')?.value;
    const paidNow = parseFloat(document.getElementById('payment_amount')?.value) || 0;
    const paidRow = document.getElementById('payment-amount-paid-row');
    const paidEl = document.getElementById('payment-amount-paid');
    const dueLabel = document.getElementById('payment-due-label');
    const paymentGrandTotal = document.getElementById('payment-grand-total');

    if (paymentStatus === 'partially_paid') {
        const remaining = Math.max(0, grandTotal - paidNow);
        if (paidRow) {
            paidRow.classList.remove('hidden');
        }
        if (paidEl) {
            paidEl.textContent = '₹' + paidNow.toFixed(2);
        }
        if (dueLabel) {
            dueLabel.textContent = 'Balance Due:';
        }
        if (paymentGrandTotal) {
            paymentGrandTotal.textContent = '₹' + remaining.toFixed(2);
        }
        return;
    }

    if (paidRow) {
        paidRow.classList.add('hidden');
    }
    if (dueLabel) {
        dueLabel.textContent = 'Amount Due:';
    }
    if (paymentGrandTotal) {
        paymentGrandTotal.textContent = '₹' + grandTotal.toFixed(2);
    }
}

// Payment Method Selection
function selectPaymentMethod(method) {
    document.querySelector(`input[value="${method}"]`).checked = true;
    togglePaymentFields();
}

function togglePaymentFields() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    const directPaymentFields = document.getElementById('direct_payment_fields');
    const invoicePaymentFields = document.getElementById('invoice_payment_fields');
    const financialAccountId = document.getElementById('financial_account_id');
    const paymentAmount = document.getElementById('payment_amount');
    const paymentStatus = document.getElementById('payment_status');
    
    // Update visual selection
    document.querySelectorAll('.payment-method-option').forEach(opt => {
        opt.classList.remove('border-blue-500', 'bg-blue-50');
        opt.classList.add('border-gray-300');
    });
    
    if (paymentMethod === 'direct_payment') {
        directPaymentFields.classList.remove('hidden');
        if (invoicePaymentFields) invoicePaymentFields.classList.add('hidden');
        if (paymentAmount) {
            paymentAmount.removeAttribute('disabled');
        }
        if (financialAccountId) financialAccountId.setAttribute('required', 'required');
        if (paymentAmount) paymentAmount.setAttribute('required', 'required');
        if (paymentStatus) paymentStatus.setAttribute('required', 'required');
        document.getElementById('direct_payment_option').classList.add('border-blue-500', 'bg-blue-50');
        document.getElementById('direct_payment_option').classList.remove('border-gray-300');
        updatePaymentAmount();
        syncPaymentAmountEditability();
    } else if (paymentMethod === 'invoice') {
        directPaymentFields.classList.add('hidden');
        if (invoicePaymentFields) invoicePaymentFields.classList.remove('hidden');
        if (financialAccountId) {
            financialAccountId.removeAttribute('required');
            financialAccountId.value = '';
        }
        if (paymentAmount) {
            paymentAmount.removeAttribute('required');
            paymentAmount.setAttribute('disabled', 'disabled');
        }
        if (paymentStatus) {
            paymentStatus.removeAttribute('required');
        }
        document.getElementById('invoice_option').classList.add('border-blue-500', 'bg-blue-50');
        document.getElementById('invoice_option').classList.remove('border-gray-300');
        updatePaymentAmount();
    }
}

function readPaymentSubtotalFromDom() {
    return parseMoneyText(document.getElementById('payment-subtotal')?.textContent);
}

/** Maximum collectible amount (subtotal after line discounts, before order discount). */
function getPaymentAmountCap() {
    const amountDue = readGrandTotalFromDom();
    const subtotal = readPaymentSubtotalFromDom();
    if (subtotal > 0.009) {
        return Math.min(subtotal, amountDue > 0.009 ? amountDue : subtotal);
    }

    return amountDue;
}

function getPaymentAmountValidation() {
    const field = document.getElementById('payment_amount');
    const status = document.getElementById('payment_status')?.value;
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;

    if (paymentMethod !== 'direct_payment' || status !== 'partially_paid') {
        return { valid: true, message: '' };
    }

    const cap = getPaymentAmountCap();
    const raw = String(field?.value ?? '').trim();

    if (raw === '') {
        return {
            valid: false,
            message: 'Enter the payment amount collected now.',
        };
    }

    const val = parseFloat(raw);
    if (!Number.isFinite(val) || val <= 0) {
        return {
            valid: false,
            message: 'Payment amount must be greater than $0.00.',
        };
    }

    if (val >= cap - 0.001) {
        return {
            valid: false,
            message: 'Payment amount ($' + val.toFixed(2) + ') cannot be greater than or equal to subtotal ($' + cap.toFixed(2) + ').',
        };
    }

    return { valid: true, message: '' };
}

function validatePaymentAmountInput() {
    const field = document.getElementById('payment_amount');
    const status = document.getElementById('payment_status')?.value;
    const hint = document.getElementById('payment_amount_hint');
    const warn = document.getElementById('payment_amount_warning');
    const validation = getPaymentAmountValidation();

    if (!field || status !== 'partially_paid') {
        field?.classList.remove('border-red-500', 'ring-2', 'ring-red-500');
        if (warn) {
            warn.classList.add('hidden');
            warn.innerHTML = '';
        }
        updatePrescriptionSubmitState();
        updatePaymentSummaryDisplay();
        return true;
    }

    const cap = getPaymentAmountCap();

    if (!validation.valid) {
        field.classList.add('border-red-500', 'ring-2', 'ring-red-500');
        if (hint) {
            hint.textContent = validation.message;
            hint.classList.remove('text-gray-500');
            hint.classList.add('text-red-600', 'font-semibold');
        }
        if (warn) {
            warn.classList.remove('hidden');
            warn.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i>' + escAttrPrescription(validation.message);
        }
    } else {
        field.classList.remove('border-red-500', 'ring-2', 'ring-red-500');
        if (hint) {
            hint.textContent = 'Enter amount collected now (greater than $0.00 and less than $' + cap.toFixed(2) + ').';
            hint.classList.remove('text-red-600', 'font-semibold');
            hint.classList.add('text-gray-500');
        }
        if (warn) {
            warn.classList.add('hidden');
            warn.innerHTML = '';
        }
    }

    updatePaymentSummaryDisplay();
    updatePrescriptionSubmitState();
    return validation.valid;
}

function updatePrescriptionSubmitState() {
    const btn = document.getElementById('submit-btn');
    if (!btn) {
        return;
    }

    let disabled = false;
    let title = '';

    if (prescriptionHasStockViolations()) {
        disabled = true;
        title = 'Reduce quantities to available stock before processing';
    }

    const paymentValidation = getPaymentAmountValidation();
    if (!paymentValidation.valid) {
        disabled = true;
        title = paymentValidation.message || 'Fix payment amount before processing';
    }

    btn.disabled = disabled;
    btn.title = title;
}

function syncPaymentAmountEditability() {
    const paymentAmountField = document.getElementById('payment_amount');
    const paymentStatus = document.getElementById('payment_status');
    const hint = document.getElementById('payment_amount_hint');
    if (!paymentAmountField || !paymentStatus) {
        return;
    }

    const amountDue = readGrandTotalFromDom();
    const cap = getPaymentAmountCap();

    if (paymentStatus.value === 'partially_paid') {
        paymentAmountField.removeAttribute('readonly');
        paymentAmountField.removeAttribute('max');
        paymentAmountField.step = '0.01';
        paymentAmountField.min = '0';
        paymentAmountField.classList.remove('bg-gray-100', 'cursor-not-allowed');
        paymentAmountField.classList.add('bg-white');
        validatePaymentAmountInput();
        return;
    }

    paymentAmountField.classList.remove('border-red-500', 'ring-2', 'ring-red-500');
    paymentAmountField.value = amountDue.toFixed(2);
    paymentAmountField.setAttribute('readonly', 'readonly');
    paymentAmountField.classList.add('bg-gray-100', 'cursor-not-allowed');
    paymentAmountField.classList.remove('bg-white');
    if (hint) {
        hint.textContent = 'Auto-filled from amount due (not editable).';
        hint.classList.remove('text-red-600', 'font-semibold');
        hint.classList.add('text-gray-500');
    }
    const warn = document.getElementById('payment_amount_warning');
    if (warn) {
        warn.classList.add('hidden');
        warn.innerHTML = '';
    }
    updatePaymentSummaryDisplay();
    updatePrescriptionSubmitState();
}

function updatePaymentStatus() {
    const paymentAmount = parseFloat(document.getElementById('payment_amount').value) || 0;
    const amountDue = readAmountDueFromDom();
    const paymentStatus = document.getElementById('payment_status');

    if (!paymentStatus || paymentStatus.value === 'partially_paid') {
        return;
    }
    
    if (paymentAmount >= amountDue) {
        paymentStatus.value = 'paid';
    } else if (paymentAmount > 0) {
        paymentStatus.value = 'partially_paid';
        syncPaymentAmountEditability();
    }
}

// Form validation before submit
document.getElementById('salesForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submit-btn');
    if (submitBtn?.disabled) {
        e.preventDefault();
        validatePaymentAmountInput();
        return false;
    }

    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    const saleRows = document.querySelectorAll('#sales-container .sale-row');

    for (const row of saleRows) {
        const medicineSelect = row.querySelector('select[name*="[medicine_id]"]');
        if (!medicineSelect) continue;
        if (!medicineSelect.value) {
            e.preventDefault();
            medicineSelect.focus();
            alert('Please select a medicine from inventory for each line.');
            return false;
        }
    }

    syncPrescriptionStockUi();
    if (prescriptionHasStockViolations()) {
        e.preventDefault();
        openPrescriptionStockWarningModal();
        const banner = document.getElementById('prescription-stock-alert');
        if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return false;
    }
    
    if (!paymentMethod) {
        e.preventDefault();
        alert('Please select a payment method (Direct Payment or Invoice)');
        return false;
    }
    
    if (paymentMethod === 'direct_payment') {
        const accountId = document.getElementById('financial_account_id').value;
        const paymentAmountEl = document.getElementById('payment_amount');
        const paymentAmount = paymentAmountEl.value;
        const paymentStatus = document.getElementById('payment_status')?.value;
        const amountDue = readGrandTotalFromDom();
        
        if (!accountId) {
            e.preventDefault();
            alert('Please select a financial account for direct payment');
            document.getElementById('financial_account_id').focus();
            return false;
        }
        
        if (!paymentAmount || parseFloat(paymentAmount) <= 0) {
            if (amountDue > 0 && paymentStatus !== 'partially_paid') {
                paymentAmountEl.value = amountDue.toFixed(2);
            } else {
                e.preventDefault();
                alert('Please enter a valid payment amount');
                paymentAmountEl.focus();
                return false;
            }
        }

        const paid = parseFloat(paymentAmountEl.value) || 0;
        const cap = getPaymentAmountCap();
        if (paymentStatus === 'partially_paid') {
            if (!getPaymentAmountValidation().valid) {
                e.preventDefault();
                validatePaymentAmountInput();
                paymentAmountEl.focus();
                return false;
            }
        } else if (paid < amountDue - 0.001) {
            e.preventDefault();
            alert('Fully paid requires payment amount to match amount due ($' + amountDue.toFixed(2) + '). Choose Partially Paid to collect less.');
            paymentAmountEl.focus();
            return false;
        }
    }
});

function fillMedicineDetails(select, index) {
    const selectedOption = select.value
        ? Array.from(select.options).find(function (opt) { return opt.value === select.value; })
        : null;
    const priceInput = document.getElementById('unit_price_' + index);
    if (selectedOption && selectedOption.value && priceInput) {
        priceInput.value = selectedOption.dataset.price || '';
        calculateTotal(index);
    } else if (priceInput) {
        priceInput.value = '';
        calculateTotal(index);
    }
}

function normalizePrescribedText(text) {
    return String(text || '').toLowerCase().trim().replace(/\s+/g, ' ');
}

function parsePrescribedFromRow(row) {
    let name = row.dataset.prescribedName || '';
    let type = row.dataset.prescribedType || '';

    if (!name) {
        const readonly = row.querySelector('.prescribed-medicine-readonly');
        const raw = readonly ? readonly.value : '';
        const match = raw.match(/^(.+?)(?:\s*\(([^)]+)\))?\s*—/);
        if (match) {
            name = (match[1] || '').trim();
            type = (match[2] || '').trim();
        }
    }

    return {
        name: normalizePrescribedText(name),
        type: normalizePrescribedText(type),
        displayName: name,
    };
}

function scorePrescriptionInventoryMatch(opt, prescribedName, prescribedType) {
    if (!prescribedName) {
        return 0;
    }

    const medicineName = normalizePrescribedText(opt.label);
    const medicineType = normalizePrescribedText(opt.type);
    const haystack = normalizePrescribedText(opt.search || opt.label);

    let score = 0;
    if (medicineName === prescribedName) {
        score = 100;
    } else if (prescribedType && medicineType && !prescriptionTypesCompatible(prescribedType, medicineType)) {
        return 0;
    }

    if (haystack.includes(prescribedName) || prescribedName.includes(medicineName)) {
        score = Math.max(score, 86);
    }
    const prefix = prescribedName.slice(0, Math.min(6, prescribedName.length));
    if (prefix.length >= 4 && (medicineName.startsWith(prefix) || haystack.includes(prefix))) {
        score = Math.max(score, 82);
    }
    if (prescribedType && medicineType && prescriptionTypesCompatible(prescribedType, medicineType)) {
        score += 8;
    }

    return score;
}

function prescriptionTypesCompatible(prescribedType, inventoryType) {
    if (!prescribedType || !inventoryType) {
        return true;
    }
    if (prescribedType === inventoryType
        || inventoryType.includes(prescribedType)
        || prescribedType.includes(inventoryType)) {
        return true;
    }
    const a = prescribedType;
    const b = inventoryType;
    const maxLen = Math.max(a.length, b.length);
    if (!maxLen) {
        return true;
    }
    let same = 0;
    const minLen = Math.min(a.length, b.length);
    for (let i = 0; i < minLen; i++) {
        if (a[i] === b[i]) {
            same++;
        }
    }
    return (same / maxLen) >= 0.75;
}

function syncPrescriptionMedicineDisplay(row) {
    const combobox = row.querySelector('.medicine-search-combobox');
    const select = row.querySelector('.medicine-select');
    if (!combobox || !select || !window.MedicineSearchCombobox) {
        return;
    }

    const idx = saleIndexFromSelect(select);
    if (select.value) {
        MedicineSearchCombobox.syncDisplay(combobox);
        if (idx !== null) {
            fillMedicineDetails(select, idx);
        }
    }
}

function saleIndexFromSelect(select) {
    const match = select.name.match(/sales\[(\d+)\]\[medicine_id\]/);
    return match ? parseInt(match[1], 10) : null;
}

function initPrescriptionSaleRow(row) {
    if (!row || row.dataset.prescriptionInit === '1') {
        return;
    }
    row.dataset.prescriptionInit = '1';

    const combobox = row.querySelector('.medicine-search-combobox');
    if (combobox && window.MedicineSearchCombobox) {
        MedicineSearchCombobox.init(combobox);
    }

    const select = row.querySelector('.medicine-select');
    if (select) {
        select.addEventListener('change', function () {
            const idx = saleIndexFromSelect(this);
            if (idx !== null) {
                fillMedicineDetails(this, idx);
            }
            updatePrescriptionInventoryNotice(row);
            syncPrescriptionStockUi();
        });
    }

    const qtyInput = row.querySelector('input[name*="[quantity]"]');
    if (qtyInput) {
        qtyInput.addEventListener('blur', function () {
            syncPrescriptionStockUi();
            if (prescriptionHasStockViolations()) {
                openPrescriptionStockWarningModal();
            }
        });
    }

    syncPrescriptionMedicineDisplay(row);
    updatePrescriptionInventoryNotice(row);
    syncPrescriptionStockUi();
}

function updatePrescriptionInventoryNotice(row) {
    if (!row) {
        return;
    }

    const notice = row.querySelector('.prescription-inventory-notice');
    const select = row.querySelector('.medicine-select');
    const originalStatus = row.dataset.inventoryStatus || 'available';
    const hasSelection = !!(select && select.value);

    if (hasSelection) {
        row.classList.remove('ring-2', 'ring-red-200');
        if (notice) {
            notice.classList.add('hidden');
        }
        row.dataset.inventoryResolved = '1';
    } else if (originalStatus !== 'available') {
        row.classList.add('ring-2', 'ring-red-200');
        if (notice) {
            notice.classList.remove('hidden');
        }
        delete row.dataset.inventoryResolved;
    }

    refreshPrescriptionInventorySummary();
}

function refreshPrescriptionInventorySummary() {
    const summary = document.getElementById('prescription-inventory-summary');
    if (!summary) {
        return;
    }

    const unresolved = document.querySelectorAll(
        '#sales-container .sale-row[data-inventory-status]:not([data-inventory-status="available"]):not([data-inventory-resolved="1"])'
    ).length;

    if (unresolved === 0) {
        summary.classList.add('hidden');
        return;
    }

    summary.classList.remove('hidden');
    const title = summary.querySelector('p.font-semibold');
    if (title) {
        title.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i> '
            + unresolved + ' prescribed medicine' + (unresolved === 1 ? '' : 's')
            + ' cannot be dispensed from current stock';
    }
}

function hasUnresolvedPrescriptionInventoryIssues() {
    return document.querySelectorAll(
        '#sales-container .sale-row[data-inventory-status]:not([data-inventory-status="available"]):not([data-inventory-resolved="1"])'
    ).length > 0;
}

function calculateTotal(index) {
    const quantity = parseFloat(document.getElementById('quantity_' + index).value) || 0;
    const unitPrice = parseFloat(document.getElementById('unit_price_' + index).value) || 0;
    const gross = quantity * unitPrice;
    const lineDiscount = parseFloat(document.getElementById('line_discount_' + index)?.value || 0) || 0;
    const net = Math.max(0, gross - lineDiscount);
    const grossElem = document.getElementById('gross_' + index);
    const discountElem = document.getElementById('discount_' + index);
    const totalElem = document.getElementById('total_' + index);
    if (grossElem) grossElem.textContent = '₹' + gross.toFixed(2);
    if (discountElem) discountElem.textContent = '-₹' + lineDiscount.toFixed(2);
    if (totalElem) totalElem.textContent = '₹' + net.toFixed(2);
    calculateGrandTotal();
    syncPrescriptionStockUi();
}

function calculateGrandTotal() {
    let subtotal = 0;
    document.querySelectorAll('#sales-container .sale-row').forEach(row => {
        const quantityInput = row.querySelector('input[name*="[quantity]"]');
        const unitPriceInput = row.querySelector('input[name*="[unit_price]"]');
        const lineDiscountInput = row.querySelector('input[name*="[discount]"]');

        const quantity = parseFloat(quantityInput?.value || 0) || 0;
        const unitPrice = parseFloat(unitPriceInput?.value || 0) || 0;
        const lineDiscount = parseFloat(lineDiscountInput?.value || 0) || 0;
        const rowNet = Math.max(0, (quantity * unitPrice) - lineDiscount);

        subtotal += rowNet;
    });
    
    const discount = parseFloat(document.getElementById('discount')?.value || 0) || 0;
    const grandTotal = Math.max(0, subtotal - discount);
    
    // Update main discount display
    const mainDiscountDisplay = document.getElementById('main-discount-display');
    if (mainDiscountDisplay) {
        mainDiscountDisplay.textContent = '-₹' + discount.toFixed(2);
    }
    
    // Update payment summary display (used in direct payment section)
    const paymentSubtotal = document.getElementById('payment-subtotal');
    const paymentDiscount = document.getElementById('payment-discount');
    const paymentGrandTotal = document.getElementById('payment-grand-total');
    
    if (paymentSubtotal) paymentSubtotal.textContent = '₹' + subtotal.toFixed(2);
    if (paymentDiscount) paymentDiscount.textContent = '-₹' + discount.toFixed(2);
    if (paymentGrandTotal) {
        paymentGrandTotal.dataset.amount = grandTotal.toFixed(2);
    }
    
    // Auto-update payment amount when totals change
    updatePaymentAmount();
    if (document.getElementById('payment_status')?.value === 'partially_paid') {
        validatePaymentAmountInput();
    }
    updatePaymentSummaryDisplay();
    
    // Update main grand total display
    const grandTotalEl = document.getElementById('grand-total');
    if (grandTotalEl) {
        grandTotalEl.textContent = '₹' + grandTotal.toFixed(2);
        grandTotalEl.dataset.amount = grandTotal.toFixed(2);
    }
}

function updatePaymentAmount() {
    const amountDue = readGrandTotalFromDom();

    const invoiceDisplay = document.getElementById('invoice_payment_amount_display');
    if (invoiceDisplay) {
        invoiceDisplay.value = '₹' + amountDue.toFixed(2);
    }

    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (paymentMethod === 'direct_payment') {
        const paymentAmountField = document.getElementById('payment_amount');
        const paymentStatus = document.getElementById('payment_status');
        if (paymentAmountField) {
            if (!paymentStatus || paymentStatus.value !== 'partially_paid') {
                paymentAmountField.value = amountDue.toFixed(2);
            }
            syncPaymentAmountEditability();
        }
    } else {
        updatePaymentSummaryDisplay();
    }
}

function removeSale(button) {
    button.closest('.sale-row').remove();
    calculateGrandTotal();
    syncPrescriptionStockUi();
}

function addSaleRow() {
    const container = document.getElementById('sales-container');
    const tpl = document.getElementById('prescription-medicine-combobox-tpl');
    const medicineCell = tpl ? tpl.innerHTML.replace(/__INDEX__/g, saleCount) : '';
    const rowHtml = `
        <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">
                    Medicine as prescribed <span class="text-gray-400 font-normal">(read-only)</span>
                </label>
                <input type="text" readonly tabindex="-1"
                       value="— Extra dispensing line (not listed on doctor's prescription sheet) —"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-100 text-gray-600 cursor-default">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-5">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Medicine from inventory <span class="text-red-500">*</span></label>
                    ${medicineCell}
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                    <input type="number" name="sales[${saleCount}][quantity]" id="quantity_${saleCount}" min="1" required value="1"
                           oninput="calculateTotal(${saleCount})"
                           class="prescription-qty-input w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                    <p class="stock-available-hint mt-1 text-xs text-gray-500 leading-tight hidden"></p>
                    <p class="stock-warning-msg mt-1 text-xs font-semibold text-red-600 leading-tight hidden"></p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="sales[${saleCount}][unit_price]" id="unit_price_${saleCount}" step="0.01" min="0" required 
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Discount (₹)</label>
                    <input type="number" name="sales[${saleCount}][discount]" id="line_discount_${saleCount}" step="0.01" min="0" value="0"
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
            </div>
            <div class="mt-3 flex justify-between items-center">
                <div class="text-sm space-x-3">
                    <span><strong>Gross:</strong> <span id="gross_${saleCount}" class="font-semibold text-gray-700">₹0.00</span></span>
                    <span><strong>Discount:</strong> <span id="discount_${saleCount}" class="font-semibold text-orange-600">-₹0.00</span></span>
                    <span><strong>Total Cost:</strong> <span id="total_${saleCount}" class="text-green-600 font-bold">₹0.00</span></span>
                </div>
                <button type="button" onclick="removeSale(this)" class="text-red-600 hover:text-red-800 text-sm">
                    <i class="fas fa-trash mr-1"></i>Remove
                </button>
            </div>
            <div class="mt-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                <input type="text" name="sales[${saleCount}][notes]" placeholder="Any notes..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', rowHtml);
    const rows = container.querySelectorAll('.sale-row');
    initPrescriptionSaleRow(rows[rows.length - 1]);
    saleCount++;
}

// On load: calculate line totals from prescribed quantity + suggested selling price (inventory dropdown stays empty).
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#sales-container .sale-row').forEach(function (row) {
        initPrescriptionSaleRow(row);
        const sel = row.querySelector('select[name*="[medicine_id]"]');
        if (!sel) {
            return;
        }
        const idx = saleIndexFromSelect(sel);
        if (idx === null) {
            return;
        }
        calculateTotal(idx);
    });

    const form = document.getElementById('salesForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (hasUnresolvedPrescriptionInventoryIssues()) {
                const proceed = window.confirm(
                    'Some prescribed medicines are not in stock or missing from inventory.\n\n'
                    + 'You can add stock, restock, or pick a substitute before completing.\n\n'
                    + 'Continue anyway?'
                );
                if (!proceed) {
                    e.preventDefault();
                }
            }
        });
    }

    togglePaymentFields();
    syncPaymentAmountEditability();

    const paymentAmountField = document.getElementById('payment_amount');
    if (paymentAmountField) {
        paymentAmountField.addEventListener('input', function () {
            validatePaymentAmountInput();
        });
        paymentAmountField.addEventListener('change', function () {
            validatePaymentAmountInput();
        });
        paymentAmountField.addEventListener('blur', function () {
            validatePaymentAmountInput();
        });
    }

    syncPrescriptionStockUi();
    updatePrescriptionSubmitState();
});
</script>

{{-- Stock quantity warning modal --}}
<div id="prescriptionStockModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50" role="alertdialog" aria-modal="true">
    <div class="relative w-full max-w-lg rounded-xl bg-white shadow-2xl border border-red-200 overflow-hidden" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                <i class="fas fa-exclamation-triangle text-white text-lg"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Stock Warning</h3>
                <p class="text-red-100 text-sm">Quantity exceeds remaining stock</p>
            </div>
            <button type="button" onclick="closePrescriptionStockWarningModal()" class="ml-auto text-white/80 hover:text-white text-xl" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="prescriptionStockModalBody" class="px-6 py-5 text-sm"></div>
        <div class="border-t border-gray-200 px-6 py-4 bg-gray-50">
            <button type="button" onclick="closePrescriptionStockWarningModal()"
                    class="w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                OK, I will fix quantities
            </button>
        </div>
    </div>
</div>
@endsection

