@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">New Sale</h1>

        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('sales.store') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Customer Name</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}" class="w-full px-3 py-2 border rounded-md">
                </div>

                <div id="items" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 item-row">
                        <div class="md:col-span-7">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                            <select name="items[0][medicine_id]" class="w-full px-2 py-2 border rounded">
                                @foreach($medicines as $medicine)
                                    <option value="{{ $medicine->id }}" data-price="{{ $medicine->unit_price }}">{{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Qty</label>
                            <input type="number" name="items[0][quantity]" value="1" min="1" class="w-full px-2 py-2 border rounded">
                        </div>
                        <div class="md:col-span-2 flex items-end">
                            <button type="button" class="px-3 py-2 bg-gray-200 rounded remove-row hidden">Remove</button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-between mt-6">
                    <button type="button" id="addRow" class="px-4 py-2 bg-gray-600 text-white rounded">Add Item</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Save Sale</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('addRow').addEventListener('click', function() {
    const container = document.getElementById('items');
    const index = container.querySelectorAll('.item-row').length;
    const template = `
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 item-row">
            <div class="md:col-span-7">
                <label class="block text-xs font-medium text-gray-700 mb-1">Medicine</label>
                <select name="items[${index}][medicine_id]" class="w-full px-2 py-2 border rounded">
                    @foreach($medicines as $medicine)
                        <option value="{{ $medicine->id }}">{{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Qty</label>
                <input type="number" name="items[${index}][quantity]" value="1" min="1" class="w-full px-2 py-2 border rounded">
            </div>
            <div class="md:col-span-2 flex items-end">
                <button type="button" class="px-3 py-2 bg-gray-200 rounded remove-row">Remove</button>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', template);
    bindRemove();
});

function bindRemove() {
    document.querySelectorAll('.remove-row').forEach(btn => {
        btn.onclick = function() {
            this.closest('.item-row').remove();
        };
    });
}
bindRemove();
</script>
@endsection









