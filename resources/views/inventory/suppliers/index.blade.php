@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🏢 Supplier Management</h1>
                <p class="text-gray-600 mt-1">Manage suppliers and track payments</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inventory.suppliers.payment-history') }}" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                    <i class="fas fa-history mr-2"></i>Payment History
                </a>
                <a href="{{ route('inventory.suppliers.create') }}" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i>Add Supplier
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        @can('inventory.view_profit')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">
                            Total Payable
                            @if(!empty($hasPeriod))
                                <span class="text-xs text-gray-400">(period)</span>
                            @endif
                        </p>
                        <p class="text-2xl font-bold text-gray-900">${{ number_format($totalPayable, 2) }}</p>
                    </div>
                    <div class="bg-gray-100 rounded-full p-3">
                        <i class="fas fa-file-invoice-dollar text-gray-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">
                            Total Paid
                            @if(!empty($hasPeriod))
                                <span class="text-xs text-gray-400">(period)</span>
                            @endif
                        </p>
                        <p class="text-2xl font-bold text-green-600">${{ number_format($totalPaid, 2) }}</p>
                    </div>
                    <div class="bg-green-100 rounded-full p-3">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">
                            Outstanding Balance
                            @if(!empty($hasPeriod))
                                <span class="text-xs text-gray-400">(period)</span>
                            @endif
                        </p>
                        <p class="text-2xl font-bold text-red-600">${{ number_format($totalBalance, 2) }}</p>
                    </div>
                    <div class="bg-red-100 rounded-full p-3">
                        <i class="fas fa-exclamation-circle text-red-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.suppliers.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Name, company, phone..."
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                @can('inventory.view_profit')
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>
                @endcan

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="flex items-end gap-2 flex-wrap">
                    @can('inventory.view_profit')
                    <a href="{{ route('inventory.suppliers.export-pdf', request()->only(['search', 'status', 'payment_status', 'date_from', 'date_to'])) }}"
                       target="_blank"
                       class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>PDF
                    </a>
                    @endcan
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.suppliers.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
            @if(!empty($hasPeriod))
            <p class="mt-3 text-sm text-gray-500">
                Showing supplier activity from {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}
                to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}.
            </p>
            @endif
        </div>

        <!-- Suppliers Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Supplier</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Contact</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Purchases</th>
                            @can('inventory.view_profit')
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Total Payable</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Paid</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Balance</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Payment Status</th>
                            @endcan
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($suppliers as $supplier)
                        @php
                            $totalPayable = (float) ($supplier->row_total_payable ?? $supplier->total_payable ?? 0);
                            $totalPaid = (float) ($supplier->row_total_paid ?? $supplier->total_paid ?? 0);
                            $balance = (float) ($supplier->row_balance ?? $supplier->balance ?? 0);
                            $paymentStatus = $supplier->row_payment_status ?? $supplier->payment_status ?? 'none';
                            $activityCount = (int) ($supplier->row_activity_count ?? $supplier->activity_count ?? 0);
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-4">
                                <div class="font-semibold text-gray-900">{{ $supplier->name }}</div>
                                @if($supplier->company_name)
                                <div class="text-sm text-gray-500">{{ $supplier->company_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if($supplier->phone)
                                <div class="text-sm text-gray-700">
                                    <i class="fas fa-phone text-gray-400 mr-1"></i>{{ $supplier->phone }}
                                </div>
                                @endif
                                @if($supplier->email)
                                <div class="text-sm text-gray-600">
                                    <i class="fas fa-envelope text-gray-400 mr-1"></i>{{ $supplier->email }}
                                </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center font-semibold text-gray-900">{{ $activityCount }}</td>
                            @can('inventory.view_profit')
                            <td class="px-4 py-4 text-right font-semibold text-gray-900">${{ number_format($totalPayable, 2) }}</td>
                            <td class="px-4 py-4 text-right font-semibold text-green-600">${{ number_format($totalPaid, 2) }}</td>
                            <td class="px-4 py-4 text-right font-semibold {{ $balance > 0 ? 'text-red-600' : 'text-gray-700' }}">
                                ${{ number_format($balance, 2) }}
                            </td>
                            <td class="px-4 py-4 text-center">
                                @if($paymentStatus == 'paid')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Paid</span>
                                @elseif($paymentStatus == 'partial')
                                    <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">Partial</span>
                                @elseif($paymentStatus == 'unpaid')
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Unpaid</span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">No Purchases</span>
                                @endif
                            </td>
                            @endcan
                            <td class="px-4 py-4 text-center">
                                @if($supplier->status == 'active')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Active</span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="flex justify-center gap-2">
                                    <a href="{{ route('inventory.suppliers.show', $supplier) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @can('inventory.manage')
                                    <a href="{{ route('inventory.suppliers.edit', $supplier) }}" class="text-green-600 hover:text-green-800" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if($balance > 0)
                                    <a href="{{ route('inventory.suppliers.payment', $supplier) }}" class="text-purple-600 hover:text-purple-800" title="Make Payment">
                                        <i class="fas fa-dollar-sign"></i>
                                    </a>
                                    @endif
                                    @if($totalPaid > 0)
                                    <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id]) }}" class="text-orange-600 hover:text-orange-800" title="Edit Payment">
                                        <i class="fas fa-file-invoice-dollar"></i>
                                    </a>
                                    @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-building text-4xl text-gray-300 mb-4"></i>
                                <p>No suppliers found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($suppliers->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $suppliers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection








