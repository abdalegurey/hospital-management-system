@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Inventory Report</h1>
            <p class="text-gray-600 mt-2">Pharmacy medication stock and status</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.inventory', ['export_type' => 'pdf']) }}" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <a href="javascript:window.print()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                <i class="fas fa-print mr-2"></i>Print
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Total Medicines</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalMedicines }}</p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <i class="fas fa-pills text-blue-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Low Stock Items</p>
                    <p class="text-3xl font-bold text-orange-600">{{ $lowStock }}</p>
                </div>
                <div class="bg-orange-100 p-3 rounded-full">
                    <i class="fas fa-exclamation-triangle text-orange-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Expired Items</p>
                    <p class="text-3xl font-bold text-red-600">{{ $expired }}</p>
                </div>
                <div class="bg-red-100 p-3 rounded-full">
                    <i class="fas fa-times-circle text-red-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Total Inventory Value</p>
                    <p class="text-3xl font-bold text-green-600">${{ number_format($totalValue, 2) }}</p>
                </div>
                <div class="bg-green-100 p-3 rounded-full">
                    <i class="fas fa-dollar-sign text-green-600 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Medicines Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Medicine Stock</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicine Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($medicines as $medicine)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $medicine->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $medicine->category->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900 font-medium">{{ $medicine->stock_quantity }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">${{ number_format($medicine->unit_price, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $medicine->expiry_date ? $medicine->expiry_date->format('M d, Y') : 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($medicine->stock_quantity <= $medicine->min_stock_level)
                                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-xs">Low Stock</span>
                                @elseif($medicine->expiry_date && $medicine->expiry_date->isPast())
                                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-xs">Expired</span>
                                @elseif($medicine->expiry_date && $medicine->expiry_date->isBefore(now()->addDays(30)))
                                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-xs">Expiring Soon</span>
                                @else
                                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-xs">In Stock</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No medicines found in inventory.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

















