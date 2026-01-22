@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement.budget') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ ($budget['period'] ?? 'monthly') === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ ($budget['period'] ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ ($budget['period'] ?? 'monthly') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ ($budget['period'] ?? 'monthly') === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $budget['start_date'] ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $budget['end_date'] ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Budget vs Actual Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Budget vs Actual</h2>
                <p class="text-sm text-gray-600">
                    Period: {{ \Carbon\Carbon::parse($budget['start_date'])->format('M d, Y') }} 
                    to {{ \Carbon\Carbon::parse($budget['end_date'])->format('M d, Y') }}
                </p>
            </div>

            <div class="p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Budget</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actual</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Variance</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">% Variance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Revenue</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($budget['revenue']['budget'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($budget['revenue']['actual'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $budget['revenue']['variance'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($budget['revenue']['variance'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $budget['revenue']['variance_percent'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($budget['revenue']['variance_percent'], 2) }}%
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Expenses</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($budget['expenses']['budget'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($budget['expenses']['actual'], 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $budget['expenses']['variance'] <= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($budget['expenses']['variance'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $budget['expenses']['variance_percent'] <= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($budget['expenses']['variance_percent'], 2) }}%
                            </td>
                        </tr>
                        <tr class="bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">Net Profit/Loss</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $budget['net_profit']['budget'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($budget['net_profit']['budget'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $budget['net_profit']['actual'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($budget['net_profit']['actual'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $budget['net_profit']['variance'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($budget['net_profit']['variance'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">
                                -
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection







