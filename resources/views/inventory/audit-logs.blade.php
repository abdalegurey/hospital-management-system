@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">📋 Audit Logs</h1>
            <p class="text-gray-600 mt-1">Complete audit trail of all inventory activities</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.audit-logs') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Action Type</label>
                    <select name="action_type" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Actions</option>
                        @foreach($actionTypes as $type)
                        <option value="{{ $type }}" {{ request('action_type') == $type ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $type)) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.audit-logs') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Audit Logs Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date & Time</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">User</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Action Type</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Module</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Old Values</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">New Values</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($logs as $log)
                        @php
                            // Determine module
                            $module = match(true) {
                                str_contains($log->action_type, 'inventory') => 'Inventory',
                                str_contains($log->action_type, 'supplier') => 'Supplier',
                                str_contains($log->action_type, 'sale') => 'Sales',
                                str_contains($log->action_type, 'payment') => 'Payments',
                                str_contains($log->action_type, 'price') => 'Pricing',
                                str_contains($log->action_type, 'stock') => 'Stock',
                                default => 'General'
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div>{{ $log->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $log->created_at->format('H:i:s') }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $log->user->name ?? 'System' }}</div>
                                @if($log->user)
                                <div class="text-xs text-gray-500">{{ $log->user->role ?? '' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="px-2 py-1 rounded text-xs font-semibold
                                    {{ in_array($log->action_type, ['inventory_sale', 'inventory_restock']) ? 'bg-green-100 text-green-800' : '' }}
                                    {{ in_array($log->action_type, ['supplier_payment', 'price_update']) ? 'bg-blue-100 text-blue-800' : '' }}
                                    {{ $log->action_type == 'stock_adjustment' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ str_contains($log->action_type, 'account') ? 'bg-purple-100 text-purple-800' : '' }}
                                ">
                                    {{ ucwords(str_replace('_', ' ', $log->action_type)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs font-semibold">
                                    {{ $module }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                @if($log->old_values && count($log->old_values) > 0)
                                <div class="max-w-xs space-y-1">
                                    @foreach($log->old_values as $key => $value)
                                    <div class="text-xs">
                                        <span class="font-semibold">{{ ucwords(str_replace('_', ' ', $key)) }}:</span>
                                        @if(is_numeric($value) && str_contains($key, 'price') || str_contains($key, 'amount') || str_contains($key, 'cost'))
                                            ${{ number_format($value, 2) }}
                                        @else
                                            {{ $value }}
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                                @else
                                <span class="text-gray-400 text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900">
                                @if($log->new_values && count($log->new_values) > 0)
                                <div class="max-w-xs space-y-1">
                                    @foreach($log->new_values as $key => $value)
                                    <div class="text-xs">
                                        <span class="font-semibold">{{ ucwords(str_replace('_', ' ', $key)) }}:</span>
                                        @if(is_numeric($value) && (str_contains($key, 'price') || str_contains($key, 'amount') || str_contains($key, 'cost')))
                                            <span class="text-green-600 font-semibold">${{ number_format($value, 2) }}</span>
                                        @elseif(is_numeric($value))
                                            <span class="text-green-600 font-semibold">{{ $value }}</span>
                                        @else
                                            {{ $value }}
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                                @else
                                <span class="text-gray-400 text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                @if($log->new_values)
                                <div class="max-w-md text-xs">
                                    @if(isset($log->new_values['medicine_name']))
                                        <div><strong>Item:</strong> {{ $log->new_values['medicine_name'] }}</div>
                                    @endif
                                    @if(isset($log->new_values['supplier_name']))
                                        <div><strong>Supplier:</strong> {{ $log->new_values['supplier_name'] }}</div>
                                    @endif
                                    @if(isset($log->new_values['account']))
                                        <div><strong>Account:</strong> {{ $log->new_values['account'] }}</div>
                                    @endif
                                    @if(isset($log->new_values['reason']))
                                        <div><strong>Reason:</strong> {{ $log->new_values['reason'] }}</div>
                                    @endif
                                </div>
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-history text-4xl text-gray-300 mb-4"></i>
                                <p>No audit logs found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $logs->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

