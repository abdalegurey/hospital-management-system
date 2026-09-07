@extends('layouts.app')

@section('content')
<div class="inventory-page w-full min-w-0 max-w-full overflow-x-hidden">
    <div class="inventory-container mx-auto w-full max-w-7xl 2xl:max-w-[1400px] px-2 sm:px-4 lg:px-6">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between lg:items-center">
            <div class="min-w-0">
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 truncate">📦 Inventory Management</h2>
                <p class="text-gray-600 mt-1 text-sm sm:text-base">Current stock levels and inventory overview</p>
            </div>
            <div class="flex flex-col sm:flex-row flex-wrap gap-2 sm:gap-3 shrink-0 w-full sm:w-auto">
                <a href="{{ route('pharmacist.transactions') }}" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition text-center text-sm sm:text-base">
                    <i class="fas fa-exchange-alt mr-2"></i>Transaction History
                </a>
                <a href="{{ route('pharmacist.restock') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition shadow-lg text-center text-sm sm:text-base">
                    <i class="fas fa-plus-circle mr-2"></i>Restock Medicine
                </a>
            </div>
        </div>

        <!-- Quick Actions Panel -->
        <div class="bg-gradient-to-r from-green-50 to-purple-50 border-2 border-green-200 rounded-lg shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-bolt text-yellow-500 mr-2"></i>Quick Actions
                    </h3>
                    <p class="text-sm text-gray-600">Quick access to inventory management tools</p>
                </div>
                <div class="flex gap-4 flex-wrap">
                    <a href="{{ route('pharmacist.restock') }}" 
                       class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition shadow-lg flex items-center gap-3 font-semibold hover:shadow-xl">
                        <i class="fas fa-plus-circle text-2xl"></i>
                        <div class="text-left">
                            <div class="text-base font-bold">Restock Medicine</div>
                            <div class="text-xs opacity-90">Add stock to existing medicines</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        @if(($inventoryStats->low_stock ?? 0) > 0)
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-2xl mr-3"></i>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-yellow-800 mb-2">
                            Low Stock Alert ({{ $inventoryStats->low_stock }})
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @foreach($lowStockMedicines->take(6) as $medicine)
                                <div class="bg-white p-3 rounded shadow-sm">
                                    <p class="font-medium text-gray-900">{{ $medicine->name }}</p>
                                    <p class="text-sm text-red-600">
                                        Only {{ $medicine->stock_quantity }} left (Min: {{ $medicine->min_stock_level }})
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Expiry Date Alerts -->
        @if(($inventoryStats->expired ?? 0) > 0 || ($inventoryStats->expiring_soon ?? 0) > 0)
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                @if(($inventoryStats->expired ?? 0) > 0)
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-red-800 mb-2">
                            <i class="fas fa-calendar-times mr-2"></i>Expired Medicines ({{ $inventoryStats->expired }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($expiredMedicines->take(6) as $medicine)
                                <div class="bg-white p-2 rounded text-sm">
                                    <span class="font-medium text-gray-900">{{ $medicine->name }}</span>
                                    <span class="text-red-700 ml-2">
                                        Expired: {{ \Carbon\Carbon::parse($medicine->expiry_date)->format('M d, Y') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(($inventoryStats->expiring_soon ?? 0) > 0)
                    <div class="bg-orange-50 border-l-4 border-orange-500 p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-orange-800 mb-2">
                            <i class="fas fa-calendar-alt mr-2"></i>Expiring Soon (30 days) ({{ $inventoryStats->expiring_soon }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($expiringSoonMedicines->take(6) as $medicine)
                                <div class="bg-white p-2 rounded text-sm">
                                    <span class="font-medium text-gray-900">{{ $medicine->name }}</span>
                                    <span class="text-orange-700 ml-2">
                                        Expires: {{ \Carbon\Carbon::parse($medicine->expiry_date)->format('M d, Y') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Inventory Statistics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Total Medicines</p>
                        <p class="text-3xl font-bold mt-2">{{ $inventoryStats->total ?? 0 }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-pills text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">In Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $inventoryStats->in_stock ?? 0 }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white rounded-lg shadow-lg p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium">Low Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $inventoryStats->low_stock ?? 0 }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Out of Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $inventoryStats->out_of_stock ?? 0 }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-times-circle text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search & Filters -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 sm:p-6 mb-6 w-full min-w-0">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">
                        <i class="fas fa-search text-blue-600 mr-2"></i>Search & Filter Stock
                    </h3>
                        <p class="text-sm text-gray-500 mt-1">Search by name, SKU, or generic name · Press <kbd class="px-1.5 py-0.5 text-xs bg-gray-100 border border-gray-300 rounded">Ctrl+K</kbd> to focus</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-quick-filter="low_stock"
                            class="inventory-quick-filter px-3 py-1.5 text-sm font-medium rounded-full border border-yellow-300 bg-yellow-50 text-yellow-800 hover:bg-yellow-100 transition">
                        <i class="fas fa-exclamation-circle mr-1"></i>Low Stock
                    </button>
                    <button type="button" data-quick-filter="out_of_stock"
                            class="inventory-quick-filter px-3 py-1.5 text-sm font-medium rounded-full border border-red-300 bg-red-50 text-red-800 hover:bg-red-100 transition">
                        <i class="fas fa-times-circle mr-1"></i>Out of Stock
                    </button>
                    <button type="button" data-quick-filter="expiring_soon"
                            class="inventory-quick-filter px-3 py-1.5 text-sm font-medium rounded-full border border-orange-300 bg-orange-50 text-orange-800 hover:bg-orange-100 transition">
                        <i class="fas fa-calendar-alt mr-1"></i>Expiring Soon
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="lg:col-span-2">
                    <label for="inventory-search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="search" id="inventory-search" autocomplete="off"
                               placeholder="Medicine name, SKU, generic name..."
                               class="w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="button" id="inventory-search-clear"
                                class="hidden absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600"
                                title="Clear search">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="inventory-filter-category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select id="inventory-filter-category"
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="inventory-filter-type" class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                    <select id="inventory-filter-type"
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Types</option>
                        @foreach($typeOfMedicines as $type)
                            <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="inventory-filter-stock" class="block text-sm font-medium text-gray-700 mb-1">Stock Status</label>
                    <select id="inventory-filter-stock"
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Status</option>
                        <option value="in_stock">In Stock</option>
                        <option value="low_stock">Low Stock</option>
                        <option value="out_of_stock">Out of Stock</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mt-4">
                <div>
                    <label for="inventory-filter-expiry" class="block text-sm font-medium text-gray-700 mb-1">Expiry</label>
                    <select id="inventory-filter-expiry"
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Expiry</option>
                        <option value="expired">Expired</option>
                        <option value="expiring_soon">Expiring Soon (30 days)</option>
                        <option value="ok">Valid</option>
                        <option value="none">No Expiry Date</option>
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-4 flex items-end justify-between gap-3">
                    <p id="inventory-filter-count" class="text-sm text-gray-600">
                        Showing <span class="font-semibold text-gray-900" id="inventory-visible-count">{{ $medicines->count() }}</span>
                        of <span class="font-semibold text-gray-900">{{ $medicines->count() }}</span> medicines
                    </p>
                    <button type="button" id="inventory-clear-filters"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition whitespace-nowrap">
                        <i class="fas fa-redo mr-1"></i>Clear All
                    </button>
                </div>
            </div>
        </div>

        <!-- Current Stock Cards -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden w-full min-w-0">
            <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-purple-50">
                <h3 class="text-lg sm:text-xl leading-6 font-bold text-gray-900">
                    <i class="fas fa-boxes text-blue-600 mr-2"></i>Current Stock
                </h3>
            </div>

            <div class="p-4 sm:p-6">
                <div id="medicines-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3 sm:gap-4 lg:gap-5 w-full min-w-0">
                    @foreach($medicines as $medicine)
                    @php
                        $stockStatus = $medicine->stock_quantity <= 0
                            ? 'out_of_stock'
                            : ($medicine->isLowStock() ? 'low_stock' : 'in_stock');
                        $expiryStatus = 'none';
                        if ($medicine->expiry_date) {
                            $expiryDate = \Carbon\Carbon::parse($medicine->expiry_date);
                            $expiryStatus = $expiryDate->isPast()
                                ? 'expired'
                                : ($expiryDate->lte(now()->addDays(30)) ? 'expiring_soon' : 'ok');
                        }
                        $typeKey = (string) ($medicine->type_of_medicine_id ?: ($medicine->medicine_type ?? ''));
                        $typeLabel = $medicine->typeOfMedicine?->type_name ?? $medicine->medicine_type ?? '';
                        $searchText = strtolower(trim(implode(' ', array_filter([
                            $medicine->name,
                            $medicine->generic_name,
                            $medicine->sku,
                            $medicine->manufacturer,
                            $typeLabel,
                            $medicine->category?->name,
                        ]))));
                        $unitCost = (float) ($medicine->inventory_unit_cost ?? 0);
                        $totalCost = (float) ($medicine->inventory_total_cost ?? 0);
                        $totalValue = $medicine->stock_quantity * $medicine->unit_price;
                        $borderClass = match($stockStatus) {
                            'out_of_stock' => 'border-red-300 ring-1 ring-red-100',
                            'low_stock' => 'border-yellow-300 ring-1 ring-yellow-100',
                            default => 'border-gray-200 hover:border-blue-300',
                        };
                        $stockColor = $medicine->stock_quantity <= 0
                            ? 'text-red-600 bg-red-50'
                            : ($medicine->isLowStock() ? 'text-yellow-700 bg-yellow-50' : 'text-green-700 bg-green-50');
                    @endphp
                    <div class="medicine-row flex flex-col rounded-xl border-2 {{ $borderClass }} bg-white shadow-sm hover:shadow-md transition-shadow overflow-hidden min-w-0 max-w-full w-full"
                         data-search="{{ $searchText }}"
                         data-category="{{ $medicine->category_id ?? '' }}"
                         data-type="{{ $typeKey }}"
                         data-stock="{{ $stockStatus }}"
                         data-expiry="{{ $expiryStatus }}">

                        {{-- Card header --}}
                        <div class="px-4 pt-4 pb-3 border-b border-gray-100 bg-gradient-to-br from-gray-50 to-white">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <h4 class="font-bold text-gray-900 text-sm leading-snug line-clamp-2" title="{{ $medicine->name }}">
                                    {{ $medicine->name }}
                                </h4>
                                @if($medicine->stock_quantity <= 0)
                                    <span class="shrink-0 px-2 py-0.5 bg-red-100 text-red-800 rounded text-[10px] font-bold uppercase">Out</span>
                                @elseif($medicine->isLowStock())
                                    <span class="shrink-0 px-2 py-0.5 bg-yellow-100 text-yellow-800 rounded text-[10px] font-bold uppercase">Low</span>
                                @else
                                    <span class="shrink-0 px-2 py-0.5 bg-green-100 text-green-800 rounded text-[10px] font-bold uppercase">OK</span>
                                @endif
                            </div>
                            @if($medicine->generic_name)
                                <p class="text-xs text-gray-500 truncate mb-2">{{ $medicine->generic_name }}</p>
                            @endif
                            <p class="text-xs text-gray-400 font-mono">{{ $medicine->sku ?? 'N/A' }}</p>
                        </div>

                        {{-- Stock highlight --}}
                        <div class="px-4 py-3 flex items-center justify-between {{ $stockColor }}">
                            <span class="text-xs font-semibold uppercase tracking-wide opacity-80">Current Stock</span>
                            <span class="text-2xl font-extrabold">{{ $medicine->stock_quantity }}</span>
                        </div>

                        {{-- Details --}}
                        <div class="px-4 py-3 flex-1 space-y-2.5 text-sm">
                            <div class="flex flex-wrap gap-1.5">
                                @if($medicine->typeOfMedicine)
                                    <span class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                        {{ $medicine->typeOfMedicine->type_name }}
                                    </span>
                                @elseif($medicine->medicine_type)
                                    @php
                                        $legacyTypeLabel = match($medicine->medicine_type) {
                                            'syrup' => 'Syrup / Sharoobo',
                                            'tablet' => 'Tablet / Pills / Kaniiniyaal',
                                            'injection' => 'Injection / Irbado',
                                            'iv_fluid' => 'IV Fluid / Drip / Faleembo',
                                            default => '—',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                        {{ $legacyTypeLabel }}
                                    </span>
                                @endif
                                @if($medicine->category)
                                    <span class="px-2 py-0.5 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                        {{ $medicine->category->name }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full text-xs font-semibold">
                                        Uncategorized
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                                <div>
                                    <span class="text-gray-500">Min Level</span>
                                    <p class="font-semibold text-gray-800">{{ $medicine->min_stock_level ?? 0 }}</p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Expiry</span>
                                    <p class="font-semibold text-gray-800">
                                        @if($medicine->expiry_date)
                                            @if($expiryDate->isPast())
                                                <span class="text-red-600">{{ $expiryDate->format('M d, Y') }}</span>
                                            @elseif($expiryDate->lte(now()->addDays(30)))
                                                <span class="text-orange-600">{{ $expiryDate->format('M d, Y') }}</span>
                                            @else
                                                {{ $expiryDate->format('M d, Y') }}
                                            @endif
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Cost</span>
                                    <p class="font-semibold text-gray-800">${{ \App\Support\MoneyFormat::cost($unitCost) }}</p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Sell Price</span>
                                    <p class="font-semibold text-gray-800">${{ number_format($medicine->unit_price, 2) }}</p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Total Cost</span>
                                    <p class="font-semibold text-gray-800">${{ \App\Support\MoneyFormat::amount($totalCost) }}</p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Total Value</span>
                                    <p class="font-semibold text-green-700">${{ number_format($totalValue, 2) }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="px-4 py-3 border-t border-gray-100 bg-gray-50 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <button onclick="viewMedicine({{ $medicine->id }})"
                                        class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editMedicine({{ $medicine->id }})"
                                        class="p-2 text-yellow-600 hover:bg-yellow-100 rounded-lg transition" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deleteMedicine({{ $medicine->id }}, @json($medicine->name))"
                                        class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <a href="{{ route('pharmacist.restock', ['medicine_id' => $medicine->id]) }}"
                               class="px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 text-xs font-semibold transition whitespace-nowrap">
                                <i class="fas fa-plus-circle mr-1"></i>Restock
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div id="inventory-no-results" class="hidden py-16 text-center">
                    <div class="text-gray-400">
                        <i class="fas fa-search text-4xl mb-3"></i>
                        <p class="text-lg font-medium text-gray-600">No medicines match your search</p>
                        <p class="text-sm text-gray-500 mt-1">Try different keywords or clear your filters</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Medicine Modal -->
<div id="viewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4 border-b pb-3">
            <h3 class="text-2xl font-bold text-gray-900">Medicine Details</h3>
            <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="viewModalContent" class="mt-4">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Edit Medicine Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4 border-b pb-3">
            <h3 class="text-2xl font-bold text-gray-900">Edit Medicine</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="editModalContent" class="mt-4">
            <!-- Edit form will be loaded here -->
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Medicine</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500" id="deleteMessage">
                    Are you sure you want to delete this medicine?
                </p>
            </div>
            <div class="flex gap-3 px-4 py-3">
                <button onclick="closeDeleteModal()" 
                        class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                    Cancel
                </button>
                <button onclick="confirmDelete()" 
                        class="flex-1 px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const searchInput = document.getElementById('inventory-search');
    const searchClearBtn = document.getElementById('inventory-search-clear');
    const categoryFilter = document.getElementById('inventory-filter-category');
    const typeFilter = document.getElementById('inventory-filter-type');
    const stockFilter = document.getElementById('inventory-filter-stock');
    const expiryFilter = document.getElementById('inventory-filter-expiry');
    const visibleCountEl = document.getElementById('inventory-visible-count');
    const clearFiltersBtn = document.getElementById('inventory-clear-filters');
    const noResultsRow = document.getElementById('inventory-no-results');
    const medicinesGrid = document.getElementById('medicines-grid');
    const rows = Array.from(document.querySelectorAll('.medicine-row'));
    const quickFilterBtns = document.querySelectorAll('.inventory-quick-filter');

    function tokenizeSearch(term) {
        return term.toLowerCase().trim().split(/\s+/).filter(Boolean);
    }

    function rowMatchesSearch(row, tokens) {
        if (!tokens.length) return true;
        const haystack = row.dataset.search || '';
        return tokens.every(token => haystack.includes(token));
    }

    function setQuickFilterActive(stock, expiry) {
        quickFilterBtns.forEach(btn => {
            const qf = btn.dataset.quickFilter;
            const active = (qf === stock) || (qf === expiry && !stock);
            btn.classList.toggle('ring-2', active);
            btn.classList.toggle('ring-offset-1', active);
            btn.classList.toggle('ring-blue-500', active);
        });
    }

    function applyInventoryFilters() {
        const tokens = tokenizeSearch(searchInput.value);
        const category = categoryFilter.value;
        const type = typeFilter.value;
        const stock = stockFilter.value;
        const expiry = expiryFilter.value;

        searchClearBtn.classList.toggle('hidden', !searchInput.value);

        let visible = 0;
        rows.forEach(row => {
            const matches =
                rowMatchesSearch(row, tokens) &&
                (!category || row.dataset.category === category) &&
                (!type || row.dataset.type === type) &&
                (!stock || row.dataset.stock === stock) &&
                (!expiry || row.dataset.expiry === expiry);

            row.style.display = matches ? '' : 'none';
            if (matches) visible++;
        });

        visibleCountEl.textContent = visible;
        noResultsRow.classList.toggle('hidden', visible > 0);
        if (medicinesGrid) {
            medicinesGrid.classList.toggle('hidden', visible === 0);
        }

        setQuickFilterActive(stock, expiry);
    }

    function clearAllFilters() {
        searchInput.value = '';
        categoryFilter.value = '';
        typeFilter.value = '';
        stockFilter.value = '';
        expiryFilter.value = '';
        applyInventoryFilters();
        searchInput.focus();
    }

    [searchInput, categoryFilter, typeFilter, stockFilter, expiryFilter].forEach(el => {
        el.addEventListener('input', applyInventoryFilters);
        el.addEventListener('change', applyInventoryFilters);
    });

    searchClearBtn.addEventListener('click', () => {
        searchInput.value = '';
        applyInventoryFilters();
        searchInput.focus();
    });

    clearFiltersBtn.addEventListener('click', clearAllFilters);

    quickFilterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const qf = btn.dataset.quickFilter;
            stockFilter.value = ['low_stock', 'out_of_stock'].includes(qf) ? qf : '';
            expiryFilter.value = ['expiring_soon', 'expired'].includes(qf) ? qf : '';
            applyInventoryFilters();
        });
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
        if (e.key === 'Escape' && document.activeElement === searchInput) {
            clearAllFilters();
        }
    });

    applyInventoryFilters();
})();

// Global variable to store medicine ID for deletion
let medicineToDelete = null;

// View Medicine Details
function viewMedicine(id) {
    document.getElementById('viewModal').classList.remove('hidden');
    document.getElementById('viewModalContent').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i></div>';
    
    fetch(`/pharmacy/inventory/${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const html = `
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2 bg-blue-50 p-4 rounded-lg">
                        <h4 class="font-bold text-xl text-gray-900">${data.name}</h4>
                        ${data.generic_name ? `<p class="text-sm text-gray-600">Generic: ${data.generic_name}</p>` : ''}
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">SKU</p>
                        <p class="font-semibold">${data.sku || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Manufacturer</p>
                        <p class="font-semibold">${data.manufacturer || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Current Stock</p>
                        <p class="font-semibold text-lg ${data.stock_quantity <= 0 ? 'text-red-600' : 'text-green-600'}">${data.stock_quantity}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Min Stock Level</p>
                        <p class="font-semibold">${data.min_stock_level}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Selling Price (Unit)</p>
                        <p class="font-semibold">$${parseFloat(data.unit_price).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Unit Cost (on hand)</p>
                        <p class="font-semibold">$${parseFloat(data.inventory_unit_cost || 0).toFixed(4).replace(/\.?0+$/, '')}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Cost (on hand)</p>
                        <p class="font-semibold">$${parseFloat(data.inventory_total_cost || 0).toFixed(3)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Value</p>
                        <p class="font-semibold">$${(data.stock_quantity * data.unit_price).toFixed(2)}</p>
                    </div>

                    <!-- Inventory Analytics -->
                    <div class="col-span-2 mt-4 border-t pt-4">
                        <h5 class="text-md font-bold text-gray-900 mb-2">Inventory Statistics</h5>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                            <div>
                                <p class="text-gray-600">Purchase Price (Unit)</p>
                                <p class="font-semibold">
                                    ${data.purchase_unit_cost && data.purchase_unit_cost > 0 ? `$${parseFloat(data.purchase_unit_cost).toFixed(2)}` : 'N/A'}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Purchased</p>
                                <p class="font-semibold">${data.total_purchased_qty}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Remaining</p>
                                <p class="font-semibold">${data.stock_quantity}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Sold</p>
                                <p class="font-semibold">${data.total_sold_qty}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Total Purchase Cost</p>
                                <p class="font-semibold">
                                    $${parseFloat(data.total_purchase_cost || 0).toFixed(2)}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Total Selling Value</p>
                                <p class="font-semibold text-green-700">
                                    $${parseFloat(data.total_selling_value || 0).toFixed(2)}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Profit Earned</p>
                                <p class="font-semibold ${data.profit >= 0 ? 'text-green-700' : 'text-red-700'}">
                                    $${parseFloat(data.profit || 0).toFixed(2)}
                                </p>
                            </div>
                        </div>
                    </div>
                    ${data.expiry_date ? `
                    <div class="col-span-2">
                        <p class="text-sm text-gray-600">Expiry Date</p>
                        <p class="font-semibold">${data.expiry_date}</p>
                    </div>
                    ` : ''}
                    ${data.description ? `
                    <div class="col-span-2">
                        <p class="text-sm text-gray-600">Description</p>
                        <p class="text-sm">${data.description}</p>
                    </div>
                    ` : ''}
                </div>
            `;
            document.getElementById('viewModalContent').innerHTML = html;
        })
        .catch(error => {
            console.error('Error loading medicine details:', error);
            document.getElementById('viewModalContent').innerHTML = '<p class="text-red-600">Error loading medicine details. Please try again.</p>';
        });
}

function closeViewModal() {
    document.getElementById('viewModal').classList.add('hidden');
}

// Edit Medicine
function editMedicine(id) {
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModalContent').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i></div>';
    
    fetch(`/pharmacy/inventory/${id}/edit`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const currentType = data.medicine_type || '';
            const currentTypeOfMedicineId = data.type_of_medicine_id || '';
            const currentCategoryId = data.category_id || '';
            
            // Build TypeOfMedicine options
            let typeOfMedicineOptions = '<option value="">Select type</option>';
            if (data.type_of_medicines && data.type_of_medicines.length > 0) {
                data.type_of_medicines.forEach(type => {
                    const selected = currentTypeOfMedicineId == type.id ? 'selected' : '';
                    typeOfMedicineOptions += `<option value="${type.id}" ${selected}>${type.type_name}</option>`;
                });
            }
            
            // Build Category options
            let categoryOptions = '<option value="">Select category</option>';
            if (data.categories && data.categories.length > 0) {
                data.categories.forEach(category => {
                    const selected = currentCategoryId == category.id ? 'selected' : '';
                    categoryOptions += `<option value="${category.id}" ${selected}>${category.name}</option>`;
                });
            } else {
                // If no categories exist, create default ones or show message
                categoryOptions += '<option value="">No categories available - Please create categories first</option>';
            }
            
            const html = `
                <form onsubmit="updateMedicine(event, ${id})" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Name *</label>
                            <input type="text" name="name" value="${data.name || ''}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Generic Name</label>
                            <input type="text" name="generic_name" value="${data.generic_name || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                            <select name="category_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                ${categoryOptions}
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Select medicine category (e.g., Pharmacy, Supermarket)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Type / Dosage Form *</label>
                            <select name="type_of_medicine_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                ${typeOfMedicineOptions}
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Select from available medicine types</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Manufacturer</label>
                            <input type="text" name="manufacturer" value="${data.manufacturer || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity *</label>
                            <input type="number" name="stock_quantity" value="${data.stock_quantity || 0}" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Current stock quantity (editable)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Price (per unit)</label>
                            <input type="number" name="cost" value="${data.cost || 0}" step="0.01" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Average purchase price per unit</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Selling Price (per unit) *</label>
                            <input type="number" name="unit_price" value="${data.unit_price || 0}" step="0.01" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Min Stock Level *</label>
                            <input type="number" name="min_stock_level" value="${data.min_stock_level || 10}" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">${data.description || ''}</textarea>
                        </div>
                    </div>
                    <div class="flex gap-3 pt-4 border-t">
                        <button type="button" onclick="closeEditModal()" 
                                class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                            <i class="fas fa-save mr-2"></i>Update Medicine
                        </button>
                    </div>
                </form>
            `;
            document.getElementById('editModalContent').innerHTML = html;
        })
        .catch(error => {
            console.error('Error loading medicine data:', error);
            document.getElementById('editModalContent').innerHTML = '<p class="text-red-600">Error loading medicine data. Please try again.</p>';
        });
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function updateMedicine(event, id) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);
    
    // Convert numeric fields to proper types
    if (data.stock_quantity) data.stock_quantity = parseInt(data.stock_quantity) || 0;
    if (data.cost) data.cost = parseFloat(data.cost) || 0;
    if (data.unit_price) data.unit_price = parseFloat(data.unit_price) || 0;
    if (data.min_stock_level) data.min_stock_level = parseInt(data.min_stock_level) || 0;
    if (data.type_of_medicine_id && data.type_of_medicine_id === '') delete data.type_of_medicine_id;
    if (data.category_id && data.category_id === '') delete data.category_id;
    
    fetch(`/pharmacy/inventory/${id}`, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => {
                throw new Error(err.message || 'Update failed');
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Medicine updated successfully!');
            closeEditModal();
            location.reload();
        } else {
            alert(data.message || 'Error updating medicine');
        }
    })
    .catch(error => {
        console.error('Update error:', error);
        alert('Error updating medicine: ' + error.message);
    });
}

// Delete Medicine
function deleteMedicine(id, name) {
    medicineToDelete = id;
    document.getElementById('deleteMessage').textContent = `Are you sure you want to delete "${name}"? This action cannot be undone.`;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    medicineToDelete = null;
    document.getElementById('deleteModal').classList.add('hidden');
}

function confirmDelete() {
    if (!medicineToDelete) return;
    
    fetch(`/pharmacy/inventory/${medicineToDelete}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Medicine deleted successfully!');
            closeDeleteModal();
            location.reload();
        } else {
            alert(data.message || 'Error deleting medicine');
        }
    })
    .catch(error => {
        alert('Error deleting medicine');
    });
}
</script>

<style>
    .inventory-page {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }
    .inventory-container {
        width: 100%;
        max-width: min(1400px, 100%);
        margin-left: auto;
        margin-right: auto;
        box-sizing: border-box;
    }
    @media (max-width: 639px) {
        .inventory-container .grid > .medicine-row {
            max-width: 100%;
        }
    }
</style>
@endsection




