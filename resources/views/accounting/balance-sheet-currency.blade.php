@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.balance-sheet-tabs')

        <!-- Currency Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.balance-sheet.currency') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $currencyData['as_of_date'] ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                    <select name="currency" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="USD" {{ ($currencyData['currency'] ?? 'USD') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="EUR" {{ ($currencyData['currency'] ?? 'USD') === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                        <option value="GBP" {{ ($currencyData['currency'] ?? 'USD') === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                        <option value="JPY" {{ ($currencyData['currency'] ?? 'USD') === 'JPY' ? 'selected' : '' }}>JPY (¥)</option>
                        <option value="SOM" {{ ($currencyData['currency'] ?? 'USD') === 'SOM' ? 'selected' : '' }}>SOM (So'm)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Exchange Rate</label>
                    <input type="number" step="0.0001" name="exchange_rate" value="{{ $currencyData['exchange_rate'] ?? 1.0 }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Balance Sheet in Selected Currency -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Balance Sheet</h2>
                <p class="text-sm text-gray-600">
                    As of {{ \Carbon\Carbon::parse($currencyData['as_of_date'] ?? now())->format('F d, Y') }} 
                    in {{ $currencyData['currency'] ?? 'USD' }} 
                    (Exchange Rate: {{ number_format($currencyData['exchange_rate'] ?? 1.0, 4) }})
                </p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- ASSETS -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">ASSETS</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Current Assets</span>
                            </div>
                            <div class="ml-4 space-y-1">
                                <div class="flex justify-between text-gray-600">
                                    <span>Cash & Bank Accounts</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['current_assets']['cash']['total'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <span>Accounts Receivable</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['current_assets']['accounts_receivable'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <span>Inventory</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['current_assets']['inventory'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between font-bold text-gray-900 border-t pt-2">
                                <span>Total Current Assets</span>
                                <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['current_assets']['total'] ?? 0, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-700 mt-4">
                                <span class="font-semibold">Fixed Assets</span>
                            </div>
                            <div class="ml-4">
                                <div class="flex justify-between text-gray-600">
                                    <span>Equipment</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['fixed_assets']['equipment'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between font-bold text-gray-900 border-t pt-2 mt-2">
                                <span>Total Assets</span>
                                <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['assets']['total'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- LIABILITIES & EQUITY -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">LIABILITIES & EQUITY</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Current Liabilities</span>
                            </div>
                            <div class="ml-4">
                                <div class="flex justify-between text-gray-600">
                                    <span>Accounts Payable</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['liabilities']['current_liabilities']['accounts_payable'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between font-bold text-gray-900 border-t pt-2">
                                <span>Total Liabilities</span>
                                <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['liabilities']['total'] ?? 0, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-700 mt-4">
                                <span class="font-semibold">Equity</span>
                            </div>
                            <div class="ml-4">
                                <div class="flex justify-between text-gray-600">
                                    <span>Retained Earnings</span>
                                    <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['equity']['retained_earnings'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between font-bold text-gray-900 border-t pt-2 mt-2">
                                <span>Total Equity</span>
                                <span class="font-mono">{{ $currencyData['currency'] === 'USD' ? '$' : ($currencyData['currency'] === 'EUR' ? '€' : ($currencyData['currency'] === 'GBP' ? '£' : ($currencyData['currency'] === 'JPY' ? '¥' : 'So\'m'))) }}{{ number_format($currencyData['balance_sheet']['equity']['total'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection








