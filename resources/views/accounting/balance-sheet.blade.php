@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">⚖️ Balance Sheet</h1>
                @if(isset($balanceSheet) && $balanceSheet)
                    <p class="text-gray-600 mt-1">Financial position as of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</p>
                    <p class="text-xs text-gray-500 mt-1">Prepared by: {{ $balanceSheet['prepared_by'] }} | {{ $balanceSheet['prepared_at']->format('M d, Y h:i A') }}</p>
                @else
                    <p class="text-gray-600 mt-1">Financial position</p>
                @endif
            </div>
            <div class="flex gap-3">
                @if(isset($balanceSheet) && $balanceSheet)
                <a href="{{ route('accounting.balance-sheet.excel', ['as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                   class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700"
                   title="Export to Excel">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                </a>
                @if(isset($balanceSheet['is_balanced']) && $balanceSheet['is_balanced'])
                <a href="{{ route('accounting.balance-sheet.pdf', ['as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                @else
                <button disabled class="px-4 py-2 bg-gray-400 text-white rounded cursor-not-allowed" title="Cannot export PDF: Balance Sheet not balanced">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF (Disabled)
                </button>
                @endif
                @endif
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
                    <input type="date" name="as_of_date" value="{{ $balanceSheet['as_of_date'] ?? $as_of_date ?? now()->format('Y-m-d') }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Error Alert (if balance sheet error occurred) -->
        @if(isset($error))
        <div class="bg-red-50 border-l-4 border-red-600 p-4 mb-6 rounded">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl mr-3"></i>
                <div>
                    <h3 class="text-red-800 font-bold">CRITICAL ACCOUNTING ERROR</h3>
                    <p class="text-red-700 mt-1">{{ $error }}</p>
                    <p class="text-xs text-red-600 mt-2">Please check the application logs for more details.</p>
                </div>
            </div>
        </div>
        @endif

        @if($errors->has('balance_error'))
        <div class="bg-red-50 border-l-4 border-red-600 p-4 mb-6 rounded">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl mr-3"></i>
                <div>
                    <h3 class="text-red-800 font-bold">CRITICAL ACCOUNTING ERROR</h3>
                    <p class="text-red-700 mt-1">{{ $errors->first('balance_error') }}</p>
                </div>
            </div>
        </div>
        @endif

        @if(!isset($balanceSheet) || !$balanceSheet)
            <!-- Show error message only, no balance sheet content -->
        @else
        <!-- Balance Check Alert -->
        @if(isset($balanceSheet['is_balanced']) && !$balanceSheet['is_balanced'])
        <div class="bg-red-50 border-l-4 border-red-600 p-4 mb-6 rounded">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl mr-3"></i>
                <div>
                    <h3 class="font-bold text-red-900">⚠️ Balance Sheet Imbalance Detected</h3>
                    <p class="text-sm text-red-700 mt-1">
                        Assets (${{ number_format($balanceSheet['equation']['assets'], 2) }}) ≠ 
                        Liabilities + Equity (${{ number_format($balanceSheet['equation']['liabilities_plus_equity'], 2) }})
                        <br>
                        Difference: ${{ number_format(abs($balanceSheet['balance_check']), 2) }}
                    </p>
                    <p class="text-xs text-red-600 mt-2">Please review all transactions and ensure data integrity.</p>
                </div>
            </div>
        </div>
        @endif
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
                            
                            <!-- Cash Accounts -->
                            @if(count($balanceSheet['assets']['current_assets']['cash']['cash_accounts']) > 0)
                            <div class="ml-4 mb-2">
                                <a href="{{ route('financial-accounts.index') }}" 
                                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                    Cash:
                                </a>
                                @foreach($balanceSheet['assets']['current_assets']['cash']['cash_accounts'] as $account)
                                <div class="flex justify-between text-sm text-gray-600 ml-2 mb-1">
                                    <span>
                                        <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'account', 'id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                           class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                            {{ $account->account_name }}
                                        </a>
                                        @if($account->account_number)(#{{ $account->account_number }})@endif
                                    </span>
                                    <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            
                            <!-- Bank Accounts -->
                            @if(count($balanceSheet['assets']['current_assets']['cash']['bank_accounts']) > 0)
                            <div class="ml-4 mb-2">
                                <a href="{{ route('financial-accounts.index') }}" 
                                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                    Bank:
                                </a>
                                @foreach($balanceSheet['assets']['current_assets']['cash']['bank_accounts'] as $account)
                                <div class="flex justify-between text-sm text-gray-600 ml-2 mb-1">
                                    <span>
                                        <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'account', 'id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                           class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                            {{ $account->account_name }}
                                        </a>
                                        @if($account->account_number)(#{{ $account->account_number }})@endif
                                    </span>
                                    <span class="font-mono">${{ number_format($account->current_balance, 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            
                            <!-- Mobile Money Accounts -->
                            @if(count($balanceSheet['assets']['current_assets']['cash']['mobile_accounts']) > 0)
                            <div class="ml-4 mb-2">
                                <a href="{{ route('financial-accounts.index') }}" 
                                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                    Mobile Money (EVC, Sahal, etc.):
                                </a>
                                @foreach($balanceSheet['assets']['current_assets']['cash']['mobile_accounts'] as $account)
                                <div class="flex justify-between text-sm text-gray-600 ml-2 mb-1">
                                    <span>
                                        <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'account', 'id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                           class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                            {{ $account->account_name }}
                                        </a>
                                        @if($account->account_number)(#{{ $account->account_number }})@endif
                                    </span>
                                    <span class="font-mono">${{ number_format($account->current_balance ?? 0, 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            
                            <!-- Other Accounts (any uncategorized account types) -->
                            @if(isset($balanceSheet['assets']['current_assets']['cash']['other_accounts']) && count($balanceSheet['assets']['current_assets']['cash']['other_accounts']) > 0)
                            <div class="ml-4 mb-2">
                                <a href="{{ route('financial-accounts.index') }}" 
                                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                    Other Accounts:
                                </a>
                                @foreach($balanceSheet['assets']['current_assets']['cash']['other_accounts'] as $account)
                                <div class="flex justify-between text-sm text-gray-600 ml-2 mb-1">
                                    <span>
                                        <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'account', 'id' => $account->id, 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                           class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                            {{ $account->account_name }}
                                        </a>
                                        @if($account->account_number)(#{{ $account->account_number }})@endif
                                        <span class="text-xs text-gray-500">({{ $account->account_type }})</span>
                                    </span>
                                    <span class="font-mono">${{ number_format($account->current_balance ?? 0, 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            
                            <div class="flex justify-between font-semibold text-gray-800 ml-4 pt-2 border-t">
                                <span>Total Cash & Cash Equivalents</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">Sum of all active financial accounts (Cash, Bank, Mobile Money, and other account types)</p>
                        </div>
                        
                        <!-- Accounts Receivable -->
                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-semibold text-gray-700">Accounts Receivable</span>
                            </div>
                            <div class="ml-4 space-y-1">
                                @if(isset($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']))
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_appointments', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Appointments
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['appointments'] ?? 0, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_lab', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Lab Requests
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['lab_requests'] ?? 0, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_radiology', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Radiology Requests
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['radiology_requests'] ?? 0, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_surgery', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Surgeries
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['surgeries'] ?? 0, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_admissions', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Admissions
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['admissions'] ?? 0, 2) }}</span>
                                    </div>
                                    @if($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['pharmacy'] > 0)
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_pharmacy', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Pharmacy
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['pharmacy'], 2) }}</span>
                                    </div>
                                    @endif
                                    @if($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['emergency'] > 0)
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ar_emergency', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                Emergency Services
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown']['emergency'], 2) }}</span>
                                    </div>
                                    @endif
                                @endif
                            </div>
                            <div class="flex justify-between font-semibold text-gray-800 ml-4 pt-2 border-t mt-2">
                                <span>Total Accounts Receivable</span>
                                <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['total'], 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">Outstanding payments from patients</p>
                        </div>
                        
                        <!-- Inventory -->
                        <div class="mb-4">
                            <div class="flex justify-between items-center text-gray-700">
                                <span class="font-semibold">
                                        <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'inventory', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                       class="text-blue-600 hover:text-blue-800 hover:underline">
                                        Inventory Assets
                                    </a>
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['inventory']['value'], 2) }}</span>
                                    <a href="{{ route('accounting.inventory-valuation.index') }}" 
                                       class="text-xs text-gray-500 hover:text-blue-600" 
                                       title="Configure valuation method">
                                        <i class="fas fa-cog"></i>
                                    </a>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">
                                Pharmacy stock value 
                                @php
                                    $valuationMethod = \App\Services\InventoryValuationService::getValuationMethod();
                                    $methodNames = \App\Services\InventoryValuationService::getAvailableMethods();
                                @endphp
                                ({{ $methodNames[$valuationMethod] ?? 'Weighted Average Cost' }})
                            </p>
                        </div>
                        
                        <!-- Total Current Assets -->
                        <div class="flex justify-between font-bold text-blue-700 pt-3 border-t-2 border-blue-300 text-lg">
                            <span>Total Current Assets</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['current_assets']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- Fixed Assets -->
                    <div class="px-6 pb-6">
                        <h3 class="text-lg font-bold text-blue-600 mb-4 border-b-2 border-blue-200 pb-2">
                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'fixed_assets', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                               class="text-blue-600 hover:text-blue-800 hover:underline">
                                Non-Current Assets (Fixed Assets)
                            </a>
                        </h3>
                        <div class="flex justify-between text-gray-700 mb-1">
                            <span class="font-semibold">Asset Cost</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['cost'] ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 mb-1">
                            <span class="font-semibold">Accumulated Depreciation</span>
                            <span class="font-mono text-red-600">- ${{ number_format($balanceSheet['assets']['fixed_assets']['accumulated_depreciation'] ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-700 mb-2">
                            <span class="font-semibold">Net Asset Value</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['net_value'] ?? 0, 2) }}</span>
                        </div>
                        <p class="text-xs text-gray-500 ml-4 mt-1">Fixed assets from Assets Management module (cost minus accumulated depreciation).</p>
                        <div class="flex justify-between font-bold text-blue-700 pt-3 border-t-2 border-blue-300 text-lg">
                            <span>Total Fixed Assets</span>
                            <span class="font-mono">${{ number_format($balanceSheet['assets']['fixed_assets']['total'] ?? 0, 2) }}</span>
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
                        
                        <!-- Accounts Payable -->
                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-semibold text-gray-700">
                                    <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ap_supplier', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                       class="text-blue-600 hover:text-blue-800 hover:underline">
                                        Accounts Payable
                                    </a>
                                </span>
                            </div>
                            @if(isset($balanceSheet['liabilities']['current_liabilities']['accounts_payable']['breakdown']) && count($balanceSheet['liabilities']['current_liabilities']['accounts_payable']['breakdown']) > 0)
                            <div class="ml-4 space-y-1 mb-2">
                                @php
                                    $supplierBreakdown = $balanceSheet['liabilities']['current_liabilities']['accounts_payable']['supplier_breakdown'] ?? [];
                                    $payableInvoicesBreakdown = $balanceSheet['liabilities']['current_liabilities']['accounts_payable']['payable_invoices_breakdown'] ?? [];
                                @endphp
                                
                                @if(count($supplierBreakdown) > 0)
                                    @foreach($supplierBreakdown as $supplier)
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ap_supplier', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                {{ $supplier['supplier'] }}
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($supplier['amount'], 2) }}</span>
                                    </div>
                                    @endforeach
                                @endif
                                
                                @if(count($payableInvoicesBreakdown) > 0)
                                    @foreach($payableInvoicesBreakdown as $invoice)
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>
                                            <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ap_supplier', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                               class="text-blue-600 hover:text-blue-800 hover:underline font-medium">
                                                {{ $invoice['supplier'] }} ({{ $invoice['invoice_number'] ?? 'Invoice' }})
                                            </a>
                                        </span>
                                        <span class="font-mono">${{ number_format($invoice['amount'], 2) }}</span>
                                    </div>
                                    @endforeach
                                @endif
                            </div>
                            @endif
                            <div class="flex justify-between font-semibold text-gray-800 ml-4 pt-2 border-t">
                                <span>
                                    <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'ap_supplier', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                       class="text-blue-600 hover:text-blue-800 hover:underline">
                                        Total Accounts Payable
                                    </a>
                                </span>
                                <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable']['total'], 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 ml-4 mt-1">Outstanding supplier payments (unpaid inventory purchases and payable invoices)</p>
                        </div>
                        
                        <!-- Total Current Liabilities -->
                        <div class="flex justify-between font-bold text-red-700 pt-3 border-t-2 border-red-300 text-lg">
                            <span>Total Current Liabilities</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2) }}</span>
                        </div>
                    </div>
                    
                    <!-- Long-Term Liabilities -->
                    @if($balanceSheet['liabilities']['long_term_liabilities']['total'] > 0)
                    <div class="px-6 pb-6">
                        <h3 class="text-lg font-bold text-red-600 mb-4 border-b-2 border-red-200 pb-2">Long-Term Liabilities</h3>
                        <div class="flex justify-between text-gray-700 mb-2">
                            <span class="font-semibold">Loans & Long-term Obligations</span>
                            <span class="font-mono">${{ number_format($balanceSheet['liabilities']['long_term_liabilities']['total'], 2) }}</span>
                        </div>
                    </div>
                    @endif
                    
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
                        <h3 class="text-lg font-bold text-green-600 mb-4 border-b-2 border-green-200 pb-2">
                            <a href="{{ route('accounting.income-statement', ['as_of_date' => $balanceSheet['as_of_date']]) }}" 
                               class="text-green-600 hover:text-green-800 hover:underline">
                                Owner's Equity
                            </a>
                        </h3>
                        
                        <div class="space-y-3">
                            @if($balanceSheet['equity']['owner_capital'] > 0)
                            <div class="flex justify-between text-gray-700">
                                <span class="font-semibold">Owner Capital</span>
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['owner_capital'], 2) }}</span>
                            </div>
                            @endif
                            
                            <div class="flex justify-between font-bold text-green-700 pt-3 border-t-2">
                                <span>
                                    <a href="{{ route('accounting.balance-sheet.transactions', ['type' => 'retained_earnings', 'as_of_date' => $balanceSheet['as_of_date'] ?? now()->format('Y-m-d')]) }}" 
                                       class="text-green-700 hover:text-green-900 hover:underline">
                                        Retained Earnings
                                    </a>
                                </span>
                                <span class="font-mono">${{ number_format($balanceSheet['equity']['retained_earnings']['net_profit'] ?? $balanceSheet['equity']['retained_earnings']['net_earnings'] ?? 0, 2) }}</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Retained Earnings = Revenue - Expenses (as of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('M d, Y') }})</p>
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
                    <div class="bg-gradient-to-r {{ $balanceSheet['is_balanced'] ? 'from-green-600 to-green-700' : 'from-red-600 to-red-700' }} px-6 py-4">
                        <h2 class="text-xl font-bold text-white">ACCOUNTING EQUATION</h2>
                    </div>
                    <div class="p-6">
                        <div class="text-center space-y-4">
                            <div class="text-lg font-semibold text-gray-700">
                                Assets = Liabilities + Equity
                            </div>
                            <div class="text-2xl font-bold {{ $balanceSheet['is_balanced'] ? 'text-green-600' : 'text-red-600' }}">
                                ${{ number_format($balanceSheet['equation']['assets'], 2) }} = 
                                ${{ number_format($balanceSheet['liabilities']['total'], 2) }} + 
                                ${{ number_format($balanceSheet['equity']['total'], 2) }}
                            </div>
                            @if($balanceSheet['is_balanced'])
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
                <li>• Cash balances are from active financial accounts (Cash, Bank, Mobile Money)</li>
                <li>• Accounts Receivable includes all unpaid/partial payments from all services (with discounts applied)</li>
                <li>• Inventory value is based on pharmacy stock at purchase price (cost or average_purchase_price)</li>
                <li>• Accounts Payable includes unpaid supplier balances from inventory purchases</li>
                <li>• Retained Earnings = Total Revenue - Total Expenses (from all financial transactions)</li>
                <li>• Balance Sheet follows the accounting equation: Assets = Liabilities + Equity</li>
                <li>• All calculations are based on data as of {{ \Carbon\Carbon::parse($balanceSheet['as_of_date'])->format('F d, Y') }}</li>
            </ul>
        </div>
        @endif
    </div>
</div>
@endsection
