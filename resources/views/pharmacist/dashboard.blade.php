@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">💊 Pharmacist Dashboard</h1>
            <p class="text-gray-600 mt-1">Manage prescriptions and pharmacy sales</p>
        </div>
        @php
            $unreadCount = \App\Models\Notification::unreadCountForRole(Auth::id(), Auth::user()->role);
        @endphp
        @if($unreadCount > 0)
            <a href="{{ route('notifications.index') }}" 
               class="flex items-center bg-orange-600 hover:bg-orange-700 text-white px-6 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-bell mr-2 text-xl"></i>
                <span class="font-bold">{{ $unreadCount }} New Notification{{ $unreadCount > 1 ? 's' : '' }}</span>
            </a>
        @endif
    </div>

    <!-- Notifications/Alerts -->
    @php
        // Only show prescription notifications for pharmacists
        $unreadNotifications = \App\Models\Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->forRole(Auth::user()->role) // Filter by role - only prescriptions
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();
    @endphp
    
    @if($unreadNotifications->count() > 0)
        <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-6 rounded-lg shadow">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <h3 class="text-lg font-semibold text-orange-800 mb-3">
                        <i class="fas fa-bell mr-2"></i>New Prescription Notifications ({{ $unreadNotifications->count() }})
                    </h3>
                    <div class="space-y-3">
                        @foreach($unreadNotifications as $notification)
                            <div class="bg-white p-4 rounded-lg shadow-sm border-l-4 border-orange-400 hover:shadow-md transition">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                                <i class="fas fa-pills mr-1"></i>Prescription
                                            </span>
                                            @if($notification->priority === 'high' || $notification->priority === 'urgent')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                    <i class="fas fa-exclamation-circle"></i> {{ ucfirst($notification->priority) }}
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="font-bold text-gray-900 mb-1">{{ $notification->title }}</h4>
                                        <p class="text-sm text-gray-700 mb-2">{{ $notification->message }}</p>
                                        <div class="flex items-center gap-4 text-xs text-gray-500">
                                            <span><i class="far fa-clock mr-1"></i>{{ $notification->created_at->diffForHumans() }}</span>
                                            @if($notification->data && isset($notification->data['patient_name']))
                                                <span><i class="fas fa-user mr-1"></i>{{ $notification->data['patient_name'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="ml-4 flex flex-col gap-2">
                                        @if($notification->action_url)
                                            <a href="{{ $notification->action_url }}" 
                                               class="bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold py-2 px-4 rounded transition">
                                                <i class="fas fa-arrow-right mr-1"></i>View
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <a href="{{ route('notifications.index') }}" class="ml-4 text-orange-600 hover:text-orange-800 font-medium whitespace-nowrap">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    @endif
    
    @if($pendingCount > 0)
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-6 rounded-lg shadow-md">
            <div class="flex items-center">
                <i class="fas fa-bell text-2xl mr-3"></i>
                <div>
                    <p class="font-bold">{{ $pendingCount }} New Prescription{{ $pendingCount > 1 ? 's' : '' }} Pending!</p>
                    <p class="text-sm">Click below to view and process prescriptions</p>
                </div>
                <a href="{{ route('pharmacist.prescriptions', ['status' => 'Pending']) }}" 
                   class="ml-auto bg-yellow-600 text-white px-4 py-2 rounded-lg hover:bg-yellow-700 transition">
                    View Now
                </a>
            </div>
        </div>
    @endif

    <!-- Overall Sales Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
        <!-- Daily Sales -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Today's Total Sales</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($dailySales, 2) }}</p>
                    <p class="text-xs mt-2 text-blue-100">{{ $dailyTransactions }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-day text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Monthly Sales -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">This Month</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($monthlySales, 2) }}</p>
                    <p class="text-xs mt-2 text-green-100">{{ $monthlyTransactions }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-alt text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Yearly Sales -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">This Year</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($yearlySales, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-100">{{ $yearlyTransactions }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-chart-line text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Pharmacy & Supermarket Sales Breakdown -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">
            <i class="fas fa-chart-pie text-indigo-600 mr-2"></i>
            Sales by Category
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Pharmacy Sales -->
            <div class="border-2 border-purple-200 rounded-lg p-6 bg-gradient-to-br from-purple-50 to-purple-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-purple-900">
                        <i class="fas fa-pills mr-2"></i>💊 Pharmacy Sales
                    </h3>
                    <span class="px-3 py-1 bg-purple-600 text-white rounded-full text-sm font-bold">
                        {{ $pharmacyDailyCount }} today
                    </span>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-purple-700 font-medium">Today:</span>
                        <span class="text-2xl font-bold text-purple-900">₹{{ number_format($pharmacyDailySales ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-purple-700 font-medium">This Month:</span>
                        <span class="text-xl font-bold text-purple-800">₹{{ number_format($pharmacyMonthlySales ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-purple-300">
                        <span class="text-purple-700 font-bold">Total:</span>
                        <span class="text-xl font-bold text-purple-900">₹{{ number_format($pharmacyTotalSales ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Supermarket Sales -->
            <div class="border-2 border-green-200 rounded-lg p-6 bg-gradient-to-br from-green-50 to-green-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-green-900">
                        <i class="fas fa-shopping-basket mr-2"></i>🛒 Supermarket Sales
                    </h3>
                    <span class="px-3 py-1 bg-green-600 text-white rounded-full text-sm font-bold">
                        {{ $supermarketDailyCount }} today
                    </span>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-green-700 font-medium">Today:</span>
                        <span class="text-2xl font-bold text-green-900">₹{{ number_format($supermarketDailySales ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-green-700 font-medium">This Month:</span>
                        <span class="text-xl font-bold text-green-800">₹{{ number_format($supermarketMonthlySales ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-green-300">
                        <span class="text-green-700 font-bold">Total:</span>
                        <span class="text-xl font-bold text-green-900">₹{{ number_format($supermarketTotalSales ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales by Type (Prescription, Walk-in, Invoice) -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">
            <i class="fas fa-list-alt text-indigo-600 mr-2"></i>
            Today's Sales by Type
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Prescription Sales -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-600 text-sm font-medium">Prescription Sales</p>
                        <p class="text-xl font-bold text-blue-700 mt-1">₹{{ number_format($prescriptionSales ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-prescription text-blue-400 text-2xl"></i>
                </div>
            </div>

            <!-- Walk-in Sales -->
            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-600 text-sm font-medium">Walk-in Sales</p>
                        <p class="text-xl font-bold text-green-700 mt-1">₹{{ number_format($walkInSales ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-shopping-cart text-green-400 text-2xl"></i>
                </div>
            </div>

            <!-- Invoice Sales -->
            <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-600 text-sm font-medium">Invoice Sales</p>
                        <p class="text-xl font-bold text-purple-700 mt-1">₹{{ number_format($invoiceSales ?? 0, 2) }}</p>
                    </div>
                    <i class="fas fa-file-invoice text-purple-400 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory & Purchase Statistics -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">
            <i class="fas fa-boxes text-indigo-600 mr-2"></i>
            Inventory & Purchase Management
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Medicines -->
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-indigo-100 text-xs font-medium">Total Medicines</p>
                        <p class="text-2xl font-bold mt-1">{{ $totalMedicines }}</p>
                        <p class="text-xs mt-1 text-indigo-100">{{ number_format($totalInStock) }} units in stock</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-pills text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Purchase Cost -->
            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-xs font-medium">Total Purchase Cost</p>
                        <p class="text-2xl font-bold mt-1">₹{{ number_format($totalPurchaseCost, 2) }}</p>
                        <p class="text-xs mt-1 text-red-100">All-time expenses</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-shopping-cart text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Inventory Value -->
            <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-teal-100 text-xs font-medium">Inventory Value</p>
                        <p class="text-2xl font-bold mt-1">₹{{ number_format($inventoryValue, 2) }}</p>
                        <p class="text-xs mt-1 text-teal-100">Current stock value</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-warehouse text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-xs font-medium">Low Stock Items</p>
                        <p class="text-2xl font-bold mt-1">{{ $lowStockCount }}</p>
                        <p class="text-xs mt-1 text-orange-100">Need restock</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-600 text-sm font-medium">Today's Purchases</p>
                        <p class="text-xl font-bold text-blue-700 mt-1">₹{{ number_format($dailyPurchaseCost, 2) }}</p>
                    </div>
                    <i class="fas fa-calendar-day text-blue-400 text-2xl"></i>
                </div>
            </div>

            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-600 text-sm font-medium">This Month</p>
                        <p class="text-xl font-bold text-green-700 mt-1">₹{{ number_format($monthlyPurchaseCost, 2) }}</p>
                    </div>
                    <i class="fas fa-calendar-alt text-green-400 text-2xl"></i>
                </div>
            </div>

            <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-600 text-sm font-medium">Suppliers</p>
                        <p class="text-xl font-bold text-purple-700 mt-1">{{ $activeSuppliers }}/{{ $totalSuppliers }}</p>
                        <p class="text-xs text-purple-600">Active suppliers</p>
                    </div>
                    <i class="fas fa-truck text-purple-400 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <a href="{{ route('pharmacist.prescriptions', ['status' => 'Pending']) }}" 
           class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition border-l-4 border-yellow-500">
            <div class="flex items-center">
                <div class="bg-yellow-100 rounded-full p-3 mr-3">
                    <i class="fas fa-prescription text-yellow-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-600 text-xs">Pending</p>
                    <p class="text-xl font-bold text-gray-900">{{ $pendingCount }}</p>
                </div>
            </div>
        </a>

        <a href="{{ route('pharmacist.purchases.create') }}" 
           class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition border-l-4 border-indigo-500">
            <div class="flex items-center">
                <div class="bg-indigo-100 rounded-full p-3 mr-3">
                    <i class="fas fa-shopping-cart text-indigo-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-600 text-xs">New Purchase</p>
                    <p class="text-sm font-bold text-indigo-600">Add Stock</p>
                </div>
            </div>
        </a>

        <a href="{{ route('pharmacist.suppliers') }}" 
           class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition border-l-4 border-purple-500">
            <div class="flex items-center">
                <div class="bg-purple-100 rounded-full p-3 mr-3">
                    <i class="fas fa-truck text-purple-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-600 text-xs">Suppliers</p>
                    <p class="text-xl font-bold text-gray-900">{{ $totalSuppliers }}</p>
                </div>
            </div>
        </a>

        <a href="{{ route('pharmacist.inventory') }}" 
           class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition border-l-4 border-teal-500">
            <div class="flex items-center">
                <div class="bg-teal-100 rounded-full p-3 mr-3">
                    <i class="fas fa-warehouse text-teal-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-600 text-xs">Inventory</p>
                    <p class="text-xl font-bold text-gray-900">{{ $totalMedicines }}</p>
                </div>
            </div>
        </a>

        <a href="{{ route('pharmacist.sales-report') }}" 
           class="bg-white rounded-lg shadow-md p-4 hover:shadow-lg transition border-l-4 border-blue-500">
            <div class="flex items-center">
                <div class="bg-blue-100 rounded-full p-3 mr-3">
                    <i class="fas fa-file-invoice text-blue-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-600 text-xs">Reports</p>
                    <p class="text-sm font-bold text-blue-600">Analytics</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Pending Prescriptions Table -->
    @if($pendingPrescriptions->count() > 0)
        <div class="bg-white rounded-lg shadow-lg mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-prescription-bottle-alt text-yellow-600 mr-2"></i>
                    Pending Prescriptions
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diagnosis</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($pendingPrescriptions as $prescription)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    #{{ $prescription->id }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ Str::limit($prescription->diagnosis, 40) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $prescription->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="{{ route('pharmacist.complete-prescription', $prescription->id) }}" 
                                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                        <i class="fas fa-check mr-1"></i>Process
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Recent Sales -->
    @if($recentSales->count() > 0)
        <div class="bg-white rounded-lg shadow-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-history text-blue-600 mr-2"></i>
                    Recent Sales
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicine</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacist</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($recentSales as $sale)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $sale->sold_at->format('M d, h:i A') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($sale->prescription && $sale->prescription->patient)
                                        {{ $sale->prescription->patient->first_name }} {{ $sale->prescription->patient->last_name }}
                                    @elseif($sale->patient)
                                        {{ $sale->patient->first_name }} {{ $sale->patient->last_name }}
                                    @elseif($sale->customer_name)
                                        {{ $sale->customer_name }}
                                    @else
                                        <span class="text-gray-400">Walk-in Customer</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div class="flex items-center gap-2">
                                        {{ $sale->medicine_name }}
                                        @if($sale->medicine && $sale->medicine->category)
                                            <span class="px-2 py-0.5 text-xs rounded-full {{ $sale->medicine->category->name === 'Pharmacy' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700' }}">
                                                {{ $sale->medicine->category->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $sale->quantity }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-green-600">
                                    ₹{{ number_format($sale->total_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $sale->pharmacist->name }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
