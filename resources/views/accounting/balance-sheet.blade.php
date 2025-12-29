@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">⚖️ Balance Sheet</h1>
                <p class="text-gray-600 mt-1">Financial position as of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.balance-sheet.pdf', ['as_of_date' => $balanceSheet['as_of_date']]) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.balance-sheet') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $balanceSheet['as_of_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- LEFT SIDE: ASSETS -->
            <div class="space-y-6">
                <!-- ASSETS Section -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
                        <h2 class="text-xl font-bold text-white">ASSETS</h2>
                    </div>
                    
                    <!-- Current Assets -->
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-blue-600 mb-4 border-b-2 border-blue-200 pb-2">Current Assets</h3>
                        
                        <!-- Cash and Cash Equivalents -->
                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-semibold text-gray-700">Cash and Cash Equivalents</span>
                            </div>
                            @foreach($balanceSheet['assets']['current_assets']['cash']['accounts'] as $account)
                            <div class="flex justify-between text-sm text-gray-600 ml-4 mb-1">
                                <span>{{ $account->account_name }}</span>
                                <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                            </div>
                            @endforeach
                            <div class="flex justify-between font-semibold text-gray-800 ml-4 pt-1 border-t">
                                <span>Total Cash</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                            </div>
                        </div>
                        
                        <!-- Accounts Receivable -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Accounts Receivable</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable'], 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">Outstanding payments from patients</p>
                        </div>
                        
                        <!-- Inventory -->
                        <div class="mb-4">
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Inventory</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['inventory'], 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">Pharmacy medicines and supplies</p>
                        </div>
                        
                        <!-- Total Current Assets -->
                        <div class="flex justify-between font-bold text-blue-700 pt-3 border-t-2 border-blue-300 text-lg">
                            <span>Total Current Assets</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- Fixed Assets -->
                    <div class="px-6 pb-6">
                        <h3 class="text-lg font-bold text-blue-600 mb-4 border-b-2 border-blue-200 pb-2">Fixed Assets</h3>
                        <div class="flex justify-between text-gray-700 mb-2">
                            <span class="font-semibold">Equipment and Property</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['equipment'], 2) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-blue-700 pt-3 border-t-2 border-blue-300 text-lg">
                            <span>Total Fixed Assets</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- TOTAL ASSETS -->
                    <div class="bg-blue-50 px-6 py-4 border-t-4 border-blue-600">
                        <div class="flex justify-between font-bold text-blue-900 text-xl">
                            <span>TOTAL ASSETS</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['total'], 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT SIDE: LIABILITIES & EQUITY -->
            <div class="space-y-6">
                <!-- LIABILITIES Section -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gradient-to-r from-red-600 to-red-700 px-6 py-4">
                        <h2 class="text-xl font-bold text-white">LIABILITIES</h2>
                    </div>
                    
                    <!-- Current Liabilities -->
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-red-600 mb-4 border-b-2 border-red-200 pb-2">Current Liabilities</h3>
                        
                        <div class="flex justify-between text-gray-700 mb-2">
                            <span class="font-semibold">Accounts Payable</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable'], 2) }}</span>
                        </div>
                        <p class="text-xs text-gray-500 ml-4 mb-4">Outstanding vendor payments</p>
                        
                        <!-- Total Current Liabilities -->
                        <div class="flex justify-between font-bold text-red-700 pt-3 border-t-2 border-red-300 text-lg">
                            <span>Total Current Liabilities</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- TOTAL LIABILITIES -->
                    <div class="bg-red-50 px-6 py-4 border-t-4 border-red-600">
                        <div class="flex justify-between font-bold text-red-900 text-xl">
                            <span>TOTAL LIABILITIES</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['total'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- EQUITY Section -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-4">
                        <h2 class="text-xl font-bold text-white">EQUITY</h2>
                    </div>
                    
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-green-600 mb-4 border-b-2 border-green-200 pb-2">Owner's Equity</h3>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Total Revenue (All Time)</span>
                                <span class="font-mono text-green-600">${{ number_format($balanceSheet['equity']['total_revenue'], 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Total Expenses (All Time)</span>
                                <span class="font-mono text-red-600">-${{ number_format($balanceSheet['equity']['total_expenses'], 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between font-bold text-green-700 pt-3 border-t-2">
                                <span>Retained Earnings</span>
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['retained_earnings'], 2) }}</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- TOTAL EQUITY -->
                    <div class="bg-green-50 px-6 py-4 border-t-4 border-green-600">
                        <div class="flex justify-between font-bold text-green-900 text-xl">
                            <span>TOTAL EQUITY</span>
                            <span class="font-mono">${{ number_format($balanceSheet['equity']['total'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Balance Verification -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gradient-to-r from-purple-600 to-purple-700 px-6 py-4">
                        <h2 class="text-xl font-bold text-white">ACCOUNTING EQUATION</h2>
                    </div>
                    <div class="p-6">
                        <div class="text-center space-y-4">
                            <div class="text-lg font-semibold text-gray-700">
                                Assets = Liabilities + Equity
                            </div>
                            <div class="text-2xl font-bold text-purple-600">
                                ${{ number_format($balanceSheet['assets']['total'], 2) }} = 
                                ${{ number_format($balanceSheet['liabilities']['total'], 2) }} + 
                                ${{ number_format($balanceSheet['equity']['total'], 2) }}
                            </div>
                            @if(abs($balanceSheet['balance_check']) < 0.01)
                                <div class="flex items-center justify-center text-green-600 font-semibold">
                                    <i class="fas fa-check-circle mr-2"></i> Balance Sheet is Balanced ✓
                                </div>
                            @else
                                <div class="flex items-center justify-center text-red-600 font-semibold">
                                    <i class="fas fa-exclamation-triangle mr-2"></i> 
                                    Imbalance: ${{ number_format(abs($balanceSheet['balance_check']), 2) }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="mt-6 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4">Financial Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="text-center p-4 bg-blue-50 rounded">
                    <div class="text-sm text-gray-600">Total Assets</div>
                    <div class="text-2xl font-bold text-blue-600">${{ number_format($balanceSheet['assets']['total'], 2) }}</div>
                </div>
                <div class="text-center p-4 bg-red-50 rounded">
                    <div class="text-sm text-gray-600">Total Liabilities</div>
                    <div class="text-2xl font-bold text-red-600">${{ number_format($balanceSheet['liabilities']['total'], 2) }}</div>
                </div>
                <div class="text-center p-4 bg-green-50 rounded">
                    <div class="text-sm text-gray-600">Total Equity</div>
                    <div class="text-2xl font-bold text-green-600">${{ number_format($balanceSheet['equity']['total'], 2) }}</div>
                </div>
                <div class="text-center p-4 bg-purple-50 rounded">
                    <div class="text-sm text-gray-600">Current Ratio</div>
                    <div class="text-2xl font-bold text-purple-600">
                        @if($balanceSheet['liabilities']['current_liabilities']['total'] > 0)
                            {{ number_format($balanceSheet['assets']['current_assets']['total'] / $balanceSheet['liabilities']['current_liabilities']['total'], 2) }}
                        @else
                            ∞
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Current Assets / Current Liabilities</p>
                </div>
            </div>
        </div>

        <!-- Notes -->
        <div class="mt-6 bg-blue-50 border-l-4 border-blue-600 p-4 rounded">
            <h4 class="font-bold text-blue-900 mb-2">📝 Notes:</h4>
            <ul class="text-sm text-gray-700 space-y-1 ml-4">
                <li>• Cash balances are from active financial accounts</li>
                <li>• Accounts Receivable includes all unpaid/partial payments from all services</li>
                <li>• Inventory value is based on current pharmacy stock</li>
                <li>• Retained Earnings = Total Revenue - Total Expenses</li>
                <li>• Balance Sheet follows the accounting equation: Assets = Liabilities + Equity</li>
            </ul>
        </div>
    </div>
</div>
@endsection















