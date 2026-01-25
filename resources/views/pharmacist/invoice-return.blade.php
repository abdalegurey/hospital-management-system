@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="max-w-3xl mx-auto">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-undo-alt text-orange-600 mr-3"></i>
                        Process Invoice Return
                    </h1>
                    <p class="text-gray-600 mt-1">Invoice: <strong>{{ $invoice->invoice_number }}</strong></p>
                </div>
                <a href="{{ route('pharmacist.invoice-sale') }}" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Invoices
                </a>
            </div>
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

        <!-- Invoice Details Card -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Invoice Details</h2>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Customer</p>
                    <p class="font-semibold">{{ $invoice->customer_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Date</p>
                    <p class="font-semibold">{{ $invoice->invoice_date->format('M d, Y') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Total Amount</p>
                    <p class="font-semibold text-green-600">${{ number_format($invoice->grand_total, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Balance</p>
                    <p class="font-semibold text-orange-600">${{ number_format($invoice->balance, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Return Form -->
        <form action="{{ route('pharmacist.invoice.return.process') }}" method="POST" class="bg-white rounded-lg shadow-md p-6">
            @csrf
            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">

            <!-- Items to Return -->
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">
                    <i class="fas fa-box mr-2 text-blue-600"></i>Items to Return
                </h2>

                @php
                    $hasReturnableItems = false;
                    foreach($sales as $sale) {
                        $returnedQty = $sale->returns->sum('quantity');
                        $availableQty = $sale->quantity - $returnedQty;
                        if ($availableQty > 0) {
                            $hasReturnableItems = true;
                            break;
                        }
                    }
                @endphp

                @if(!$hasReturnableItems)
                    <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-400"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-blue-800">No Items Available for Return</h3>
                                <p class="mt-2 text-sm text-blue-700">
                                    All items in this invoice have already been fully returned. There are no items available for additional returns.
                                </p>
                                <a href="{{ route('pharmacist.invoice-sale') }}" 
                                   class="mt-3 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                    <i class="fas fa-arrow-left mr-2"></i>Back to Invoices
                                </a>
                            </div>
                        </div>
                    </div>
                @else

                @foreach($sales as $sale)
                    @php
                        $returnedQty = $sale->returns->sum('quantity');
                        $availableQty = $sale->quantity - $returnedQty;
                    @endphp

                    @if($availableQty > 0)
                        <div class="border-2 border-gray-300 rounded-lg p-4 mb-4 hover:border-orange-500 transition">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900 text-lg">{{ $sale->medicine_name }}</h3>
                                    <p class="text-sm text-gray-600 mt-1">
                                        <span class="inline-block mr-4">💊 Sold: <strong>{{ $sale->quantity }}</strong> units</span>
                                        @if($returnedQty > 0)
                                            <span class="inline-block mr-4 text-red-600">↩️ Returned: <strong>{{ $returnedQty }}</strong> units</span>
                                        @endif
                                        <span class="inline-block">✅ Available: <strong>{{ $availableQty }}</strong> units</span>
                                    </p>
                                    <p class="text-sm text-gray-600 mt-1">
                                        💵 Price: <strong>${{ number_format($sale->unit_price, 2) }}</strong> per unit
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-semibold text-gray-900">
                                        Max Return: ${{ number_format($availableQty * $sale->unit_price, 2) }}
                                    </p>
                                </div>
                            </div>

                            <div class="bg-orange-50 p-4 rounded-lg border-2 border-orange-300">
                                <div class="flex items-center gap-4">
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" name="items[{{ $sale->id }}][selected]" value="1" 
                                               class="h-5 w-5 text-orange-600 rounded focus:ring-orange-500 cursor-pointer"
                                               onchange="toggleQuantityInput(this, {{ $sale->id }})">
                                        <span class="ml-3 text-base font-semibold text-gray-800">☑️ Return this item</span>
                                    </label>
                                    
                                    <div class="flex items-center gap-2 flex-1">
                                        <label for="qty_{{ $sale->id }}" class="text-sm font-medium text-gray-700 whitespace-nowrap">
                                            Quantity:
                                        </label>
                                        <input type="number" 
                                               name="items[{{ $sale->id }}][quantity]" 
                                               id="qty_{{ $sale->id }}"
                                               min="1" 
                                               max="{{ $availableQty }}" 
                                               value="{{ $availableQty }}"
                                               disabled
                                               class="flex-1 px-3 py-2 border-2 border-gray-300 rounded-md text-base font-medium disabled:bg-gray-100 disabled:text-gray-500 enabled:border-orange-500 enabled:ring-2 enabled:ring-orange-200">
                                        <span class="text-sm text-gray-600 whitespace-nowrap">max: {{ $availableQty }}</span>
                                    </div>
                                </div>
                                <input type="hidden" name="items[{{ $sale->id }}][sale_id]" value="{{ $sale->id }}">
                            </div>
                        </div>
                    @endif
                @endforeach

                @endif
            </div>

            @if($hasReturnableItems)
            <!-- Return Reason -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Return Reason <span class="text-red-500">*</span>
                </label>
                <textarea name="reason" required rows="3" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                          placeholder="e.g., Customer requested return, Wrong medication, Damaged product...">{{ old('reason') }}</textarea>
            </div>

            <!-- Additional Notes -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Additional Notes (Optional)
                </label>
                <textarea name="notes" rows="2" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                          placeholder="Any additional information...">{{ old('notes') }}</textarea>
            </div>

            <!-- Important Notice -->
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <h3 class="font-semibold text-yellow-800 mb-2">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Important
                </h3>
                <p class="text-sm text-yellow-700 mb-2">Processing this return will:</p>
                <ul class="list-disc list-inside text-sm text-yellow-700 space-y-1">
                    <li>Update the invoice balance (reduce by return amount)</li>
                    <li>Restore medicine stock (add returned quantity to inventory)</li>
                    <li>Reduce Accounts Receivable</li>
                    <li>Reduce Pharmacy Sales (Revenue)</li>
                    <li>Reduce Cost of Sales</li>
                    <li>Create a return transaction record</li>
                </ul>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('pharmacist.invoice-sale') }}" 
                   class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" 
                        class="px-6 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 flex items-center">
                    <i class="fas fa-check mr-2"></i>Process Return
                </button>
            </div>
            @endif
        </form>
    </div>
</div>

<script>
function toggleQuantityInput(checkbox, itemId) {
    const quantityInput = document.getElementById('qty_' + itemId);
    quantityInput.disabled = !checkbox.checked;
    
    if (checkbox.checked) {
        quantityInput.focus();
    }
}
</script>
@endsection

