@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement.comparison') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ ($comparison['period'] ?? 'monthly') === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ ($comparison['period'] ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ ($comparison['period'] ?? 'monthly') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ ($comparison['period'] ?? 'monthly') === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $comparison['current_period']['start_date'] ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $comparison['current_period']['end_date'] ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Comparison Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Period Comparison</h2>
                <p class="text-sm text-gray-600">
                    Current: {{ \Carbon\Carbon::parse($comparison['current_period']['start_date'])->format('M d, Y') }} 
                    to {{ \Carbon\Carbon::parse($comparison['current_period']['end_date'])->format('M d, Y') }}
                    vs Previous: {{ \Carbon\Carbon::parse($comparison['previous_period']['start_date'])->format('M d, Y') }} 
                    to {{ \Carbon\Carbon::parse($comparison['previous_period']['end_date'])->format('M d, Y') }}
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
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Revenue</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($comparison['current_period']['revenue'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($comparison['previous_period']['revenue'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ ($comparison['current_period']['revenue'] - $comparison['previous_period']['revenue']) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['current_period']['revenue'] - $comparison['previous_period']['revenue'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $comparison['changes']['revenue'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['revenue'], 2) }}%
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Expenses</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($comparison['current_period']['expenses'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($comparison['previous_period']['expenses'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ ($comparison['current_period']['expenses'] - $comparison['previous_period']['expenses']) <= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['current_period']['expenses'] - $comparison['previous_period']['expenses'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $comparison['changes']['expenses'] <= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['expenses'], 2) }}%
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">Net Profit/Loss</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $comparison['current_period']['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['current_period']['net_profit'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $comparison['previous_period']['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['previous_period']['net_profit'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ ($comparison['current_period']['net_profit'] - $comparison['previous_period']['net_profit']) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($comparison['current_period']['net_profit'] - $comparison['previous_period']['net_profit'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $comparison['changes']['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['changes']['net_profit'], 2) }}%
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection







