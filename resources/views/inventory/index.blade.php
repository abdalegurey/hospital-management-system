@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Medicine Inventory</h1>
            <a href="{{ route('inventory.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add Medicine
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white shadow rounded-lg p-4 mb-6">
            <form method="GET" class="flex gap-4 items-end">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" 
                           placeholder="Search by name or SKU">
                </div>
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }}>
                        <span class="ml-2 text-sm">Low Stock</span>
                    </label>
                </div>
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="expiring_soon" value="1" {{ request('expiring_soon') ? 'checked' : '' }}>
                        <span class="ml-2 text-sm">Expiring Soon</span>
                    </label>
                </div>
                <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">Filter</button>
            </form>
        </div>

        <!-- Inventory Table -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stock</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Min Level</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($medicines as $medicine)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $medicine->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $medicine->sku }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $medicine->stock_quantity }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $medicine->min_stock_level }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">${{ number_format($medicine->unit_price, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $medicine->expiry_date ? $medicine->expiry_date->format('M d, Y') : '-' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($medicine->isLowStock())
                                <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Low Stock</span>
                            @elseif($medicine->isExpiringSoon())
                                <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Expiring Soon</span>
                            @else
                                <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">In Stock</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <a href="{{ route('inventory.show', $medicine) }}" class="text-blue-600 hover:text-blue-900">View</a>
                            <a href="{{ route('inventory.edit', $medicine) }}" class="text-blue-600 hover:text-blue-900 ml-2">Edit</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-6 py-4 text-center text-gray-500">No medicines found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $medicines->links() }}
        </div>
    </div>
</div>
@endsection




