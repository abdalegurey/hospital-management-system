@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Date Filter & Currency Selector -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement.currency') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ $currencyData['period'] === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $currencyData['period'] === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $currencyData['period'] === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $currencyData['period'] === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $currencyData['start_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $currencyData['end_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                    <select name="currency" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="USD" {{ $currencyData['currency'] === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="EUR" {{ $currencyData['currency'] === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                        <option value="GBP" {{ $currencyData['currency'] === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                        <option value="JPY" {{ $currencyData['currency'] === 'JPY' ? 'selected' : '' }}>JPY (¥)</option>
                        <option value="SOM" {{ $currencyData['currency'] === 'SOM' ? 'selected' : '' }}>SOM (Sh)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Currency Conversion Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Income Statement - Currency Conversion</h2>
                <p class="text-sm text-gray-600">
                    Period: {{ \Carbon\Carbon::parse($currencyData['start_date'])->format('M d, Y') }} 
                    to {{ \Carbon\Carbon::parse($currencyData['end_date'])->format('M d, Y') }}
                    | Exchange Rate: 1 USD = {{ number_format($currencyData['exchange_rate'], 4) }} {{ $currencyData['currency'] }}
                </p>
            </div>

            <div class="p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">USD ($)</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ $currencyData['currency'] }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Revenue</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-green-600">
                                ${{ number_format($currencyData['revenue']['usd'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-green-600">
                                {{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'Sh'))) }}{{ number_format($currencyData['revenue']['converted'], 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Expenses</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">
                                ${{ number_format($currencyData['expenses']['usd'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">
                                {{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'Sh'))) }}{{ number_format($currencyData['expenses']['converted'], 2) }}
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">Net Profit/Loss</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $currencyData['net_profit']['usd'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($currencyData['net_profit']['usd'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $currencyData['net_profit']['converted'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'Sh'))) }}{{ number_format($currencyData['net_profit']['converted'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection














