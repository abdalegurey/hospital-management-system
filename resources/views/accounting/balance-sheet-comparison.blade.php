@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.balance-sheet-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.balance-sheet.comparison') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Period Date</label>
                    <input type="date" name="as_of_date" value="{{ $comparison['current_period']['as_of_date'] ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Previous Period Date</label>
                    <input type="date" name="previous_as_of_date" value="{{ $comparison['previous_period']['as_of_date'] ?? \Carbon\Carbon::parse($comparison['current_period']['as_of_date'] ?? now())->subMonth()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Comparison Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Balance Sheet Comparison</h2>
                <p class="text-sm text-gray-600">
                    Current: {{ \Carbon\Carbon::parse($comparison['current_period']['as_of_date'])->format('M d, Y') }} 
                    vs Previous: {{ \Carbon\Carbon::parse($comparison['previous_period']['as_of_date'])->format('M d, Y') }}
                </p>
            </div>

            <div class="p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Current Period</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Previous Period</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Change</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">% Change</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <!-- ASSETS -->
                        <tr class="bg-gray-100">
                            <td class="px-6 py-4 font-bold text-gray-900">ASSETS</td>
                            <td colspan="4"></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-gray-700 pl-8">Current Assets</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['current_period']['assets']['current_assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['previous_period']['assets']['current_assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono {{ ($comparison['changes']['assets'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['changes']['assets'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono {{ ($comparison['changes']['assets_percent'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['assets_percent'] ?? 0, 2) }}%
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-gray-700 pl-8">Fixed Assets</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['current_period']['assets']['fixed_assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['previous_period']['assets']['fixed_assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">
                                ${{ number_format(($comparison['current_period']['assets']['fixed_assets']['total'] ?? 0) - ($comparison['previous_period']['assets']['fixed_assets']['total'] ?? 0), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                {{ $comparison['previous_period']['assets']['fixed_assets']['total'] > 0 ? number_format((($comparison['current_period']['assets']['fixed_assets']['total'] ?? 0) - ($comparison['previous_period']['assets']['fixed_assets']['total'] ?? 0)) / $comparison['previous_period']['assets']['fixed_assets']['total'] * 100, 2) : '0.00' }}%
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 font-bold text-gray-900">Total Assets</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['current_period']['assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['previous_period']['assets']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold {{ ($comparison['changes']['assets'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['changes']['assets'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-bold {{ ($comparison['changes']['assets_percent'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['assets_percent'] ?? 0, 2) }}%
                            </td>
                        </tr>

                        <!-- LIABILITIES -->
                        <tr class="bg-gray-100">
                            <td class="px-6 py-4 font-bold text-gray-900">LIABILITIES</td>
                            <td colspan="4"></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-gray-700 pl-8">Current Liabilities</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['current_period']['liabilities']['current_liabilities']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['previous_period']['liabilities']['current_liabilities']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">
                                ${{ number_format(($comparison['current_period']['liabilities']['current_liabilities']['total'] ?? 0) - ($comparison['previous_period']['liabilities']['current_liabilities']['total'] ?? 0), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                {{ $comparison['previous_period']['liabilities']['current_liabilities']['total'] > 0 ? number_format((($comparison['current_period']['liabilities']['current_liabilities']['total'] ?? 0) - ($comparison['previous_period']['liabilities']['current_liabilities']['total'] ?? 0)) / $comparison['previous_period']['liabilities']['current_liabilities']['total'] * 100, 2) : '0.00' }}%
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 font-bold text-gray-900">Total Liabilities</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['current_period']['liabilities']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['previous_period']['liabilities']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">
                                ${{ number_format($comparison['changes']['liabilities'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-bold">
                                {{ number_format($comparison['changes']['liabilities_percent'] ?? 0, 2) }}%
                            </td>
                        </tr>

                        <!-- EQUITY -->
                        <tr class="bg-gray-100">
                            <td class="px-6 py-4 font-bold text-gray-900">EQUITY</td>
                            <td colspan="4"></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-gray-700 pl-8">Retained Earnings</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['current_period']['equity']['retained_earnings'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">${{ number_format($comparison['previous_period']['equity']['retained_earnings'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono">
                                ${{ number_format(($comparison['current_period']['equity']['retained_earnings'] ?? 0) - ($comparison['previous_period']['equity']['retained_earnings'] ?? 0), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                {{ $comparison['previous_period']['equity']['retained_earnings'] > 0 ? number_format((($comparison['current_period']['equity']['retained_earnings'] ?? 0) - ($comparison['previous_period']['equity']['retained_earnings'] ?? 0)) / $comparison['previous_period']['equity']['retained_earnings'] * 100, 2) : '0.00' }}%
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 font-bold text-gray-900">Total Equity</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['current_period']['equity']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold">${{ number_format($comparison['previous_period']['equity']['total'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-mono font-bold {{ ($comparison['changes']['equity'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['changes']['equity'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-bold {{ ($comparison['changes']['equity_percent'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['equity_percent'] ?? 0, 2) }}%
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection








