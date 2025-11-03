@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">Add Medicine to Inventory</h1>
        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('inventory.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full px-3 py-2 border rounded-md" required>
                    @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">SKU <span class="text-red-500">*</span></label>
                    <input type="text" name="sku" value="{{ old('sku') }}" class="w-full px-3 py-2 border rounded-md" required>
                    @error('sku') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Generic Name</label>
                    <input type="text" name="generic_name" value="{{ old('generic_name') }}" class="w-full px-3 py-2 border rounded-md">
                    @error('generic_name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Batch No.</label>
                    <input type="text" name="batch_no" value="{{ old('batch_no') }}" class="w-full px-3 py-2 border rounded-md">
                    @error('batch_no') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Manufacturer</label>
                    <input type="text" name="manufacturer" value="{{ old('manufacturer') }}" class="w-full px-3 py-2 border rounded-md">
                    @error('manufacturer') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity <span class="text-red-500">*</span></label>
                    <input type="number" name="stock_quantity" value="{{ old('stock_quantity', 0) }}" min="0" class="w-full px-3 py-2 border rounded-md" required>
                    @error('stock_quantity') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" name="unit_price" value="{{ old('unit_price', 0) }}" min="0" class="w-full px-3 py-2 border rounded-md" required>
                    @error('unit_price') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cost</label>
                    <input type="number" step="0.01" name="cost" value="{{ old('cost') }}" min="0" class="w-full px-3 py-2 border rounded-md">
                    @error('cost') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stock Level <span class="text-red-500">*</span></label>
                    <input type="number" name="min_stock_level" value="{{ old('min_stock_level', 0) }}" min="0" class="w-full px-3 py-2 border rounded-md" required>
                    @error('min_stock_level') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="w-full px-3 py-2 border rounded-md">
                    @error('expiry_date') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                    <input type="text" name="location" value="{{ old('location') }}" class="w-full px-3 py-2 border rounded-md">
                    @error('location') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border rounded-md">{{ old('description') }}</textarea>
                    @error('description') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2 flex justify-end gap-3">
                    <a href="{{ route('inventory.index') }}" class="px-4 py-2 border rounded-md">Cancel</a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Save Medicine</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection







