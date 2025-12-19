@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🔄 Restore Inventory</h1>
                <p class="text-gray-600 mt-1">View all inventory restore history</p>
            </div>
            <a href="{{ route('pharmacist.dashboard') }}" 
               class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
                <i class="fas fa-arrow-left mr-2"></i>Dashboard
            </a>
        </div>

        <!-- Summary Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Total Restores</p>
                        <p class="text-3xl font-bold mt-2">{{ $totalRestores }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-history text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">Today's Restores</p>
                        <p class="text-3xl font-bold mt-2">{{ $todayRestores }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-day text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">This Month</p>
                        <p class="text-3xl font-bold mt-2">{{ $monthRestores }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Total Quantity Restored</p>
                        <p class="text-3xl font-bold mt-2">{{ $totalQuantityRestored }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-boxes text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.restore-inventory') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Medicine, user, notes..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Medicine</label>
                    <select name="medicine_id" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All Medicines</option>
                        @foreach($medicines as $medicine)
                            <option value="{{ $medicine->id }}" {{ request('medicine_id') == $medicine->id ? 'selected' : '' }}>
                                {{ $medicine->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Restore Type</label>
                    <select name="restore_type" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="partial" {{ request('restore_type') == 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="full" {{ request('restore_type') == 'full' ? 'selected' : '' }}>Full</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="md:col-span-5 flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.restore-inventory') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Restore Inventory Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-list text-blue-600 mr-2"></i>
                    Restore History ({{ $restores->total() }})
                </h2>
                <span class="text-sm text-gray-600">Showing {{ $restores->firstItem() ?? 0 }} - {{ $restores->lastItem() ?? 0 }} of {{ $restores->total() }} records</span>
            </div>

            @if($restores->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">DATE</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">MEDICINE</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">CATEGORY</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">TYPE</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">QUANTITY</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">STOCK FROM → TO</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">COST FROM → TO</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">PERFORMED BY</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">NOTES</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($restores as $restore)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="font-medium">{{ $restore->created_at->format('M d, Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $restore->created_at->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <div class="font-medium text-gray-900">{{ $restore->medicine->name ?? 'N/A' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @if($restore->medicine && $restore->medicine->category)
                                            <span class="px-2 py-1 rounded-full text-xs font-medium {{ $restore->medicine->category->name === 'Pharmacy' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700' }}">
                                                {{ $restore->medicine->category->name }}
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($restore->restore_type === 'full')
                                            <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                                Full
                                            </span>
                                        @else
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                Partial
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-red-600">
                                        <span class="px-2 py-1 bg-red-100 rounded">-{{ $restore->restored_quantity }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <span class="font-medium text-gray-900">{{ $restore->previous_quantity }}</span>
                                        <span class="mx-2 text-gray-400">→</span>
                                        <span class="font-medium text-gray-900">{{ $restore->new_quantity }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <span class="font-medium text-gray-900">₹{{ number_format($restore->previous_total_cost ?? 0, 2) }}</span>
                                        <span class="mx-2 text-gray-400">→</span>
                                        <span class="font-medium text-gray-900">₹{{ number_format($restore->new_total_cost ?? 0, 2) }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-user-circle text-gray-400"></i>
                                            <span>{{ $restore->performedBy->name ?? 'System' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $restore->notes ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-right font-bold text-gray-900">Total Quantity Restored (This Page):</td>
                                <td colspan="4" class="px-6 py-4 font-bold text-red-600">
                                    -{{ $restores->sum('restored_quantity') }} units
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $restores->links() }}
                </div>
            @else
                <div class="p-12 text-center">
                    <i class="fas fa-history text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg font-semibold mb-2">No restore records found</p>
                    <p class="text-gray-400 text-sm">
                        @if(request()->has('search') || request()->has('from_date') || request()->has('to_date') || request()->has('medicine_id') || request()->has('restore_type'))
                            No restore records match your search criteria. Try adjusting your filters.
                        @else
                            There are no restore records in the system yet. Restores will appear here after processing inventory restores.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

