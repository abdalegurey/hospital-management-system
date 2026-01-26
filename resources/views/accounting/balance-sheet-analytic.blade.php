@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.balance-sheet-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.balance-sheet.analytic') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Financial Ratios -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Current Ratio</h3>
                <p class="text-3xl font-bold text-blue-600">{{ number_format($analytics['current_ratio'] ?? 0, 2) }}</p>
                <p class="text-sm text-gray-500 mt-2">Current Assets / Current Liabilities</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Quick Ratio</h3>
                <p class="text-3xl font-bold text-green-600">{{ number_format($analytics['quick_ratio'] ?? 0, 2) }}</p>
                <p class="text-sm text-gray-500 mt-2">(Current Assets - Inventory) / Current Liabilities</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Debt to Equity</h3>
                <p class="text-3xl font-bold text-purple-600">{{ number_format($analytics['debt_to_equity'] ?? 0, 2) }}</p>
                <p class="text-sm text-gray-500 mt-2">Total Liabilities / Total Equity</p>
            </div>
        </div>

        <!-- Asset Composition -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Asset Composition</h2>
            </div>
            <div class="p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asset Type</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Percentage</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Visual</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Cash & Bank Accounts</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">{{ number_format($analytics['asset_composition']['cash_percent'] ?? 0, 2) }}%</td>
                            <td class="px-6 py-4">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: {{ min(100, $analytics['asset_composition']['cash_percent'] ?? 0) }}%"></div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Accounts Receivable</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">{{ number_format($analytics['asset_composition']['receivables_percent'] ?? 0, 2) }}%</td>
                            <td class="px-6 py-4">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-600 h-2 rounded-full" style="width: {{ min(100, $analytics['asset_composition']['receivables_percent'] ?? 0) }}%"></div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Inventory</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($balanceSheet['assets']['current_assets']['inventory'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">{{ number_format($analytics['asset_composition']['inventory_percent'] ?? 0, 2) }}%</td>
                            <td class="px-6 py-4">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-yellow-600 h-2 rounded-full" style="width: {{ min(100, $analytics['asset_composition']['inventory_percent'] ?? 0) }}%"></div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Fixed Assets</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right font-mono">{{ number_format($analytics['asset_composition']['fixed_assets_percent'] ?? 0, 2) }}%</td>
                            <td class="px-6 py-4">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-purple-600 h-2 rounded-full" style="width: {{ min(100, $analytics['asset_composition']['fixed_assets_percent'] ?? 0) }}%"></div>
                                </div>
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 text-sm font-bold text-gray-900">Total Assets</td>
                            <td class="px-6 py-4 text-sm text-right font-mono font-bold">${{ number_format($balanceSheet['assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right font-mono font-bold">100.00%</td>
                            <td class="px-6 py-4">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-gray-600 h-2 rounded-full" style="width: 100%"></div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Balance Sheet Summary</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Total Assets</h3>
                        <p class="text-2xl font-bold text-blue-600">${{ number_format($balanceSheet['assets']['total'] ?? 0, 2) }}</p>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Total Liabilities</h3>
                        <p class="text-2xl font-bold text-red-600">${{ number_format($balanceSheet['liabilities']['total'] ?? 0, 2) }}</p>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Total Equity</h3>
                        <p class="text-2xl font-bold text-green-600">${{ number_format($balanceSheet['equity']['total'] ?? 0, 2) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection








