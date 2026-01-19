@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 {{ $title }}</h1>
                <p class="text-gray-600 mt-1">{{ $subtitle }}</p>
                <p class="text-xs text-gray-500 mt-1">As of {{ \Carbon\Carbon::parse($asOfDate)->format('F d, Y') }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.balance-sheet', ['as_of_date' => $asOfDate]) }}" 
                   class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Balance Sheet
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        @php
            // Calculate totals including opening balance
            $openingBalance = isset($account) && $account ? (float)($account->opening_balance ?? 0) : 0;
            $currentBalance = isset($account) && $account ? (float)($account->current_balance ?? 0) : 0;
            $transactionsDebits = $transactions->sum(function($t) { return (float)($t['debit'] ?? 0); });
            $transactionsCredits = $transactions->sum(function($t) { return (float)($t['credit'] ?? 0); });
            $calculatedStartingBalance = $currentBalance - $transactionsDebits + $transactionsCredits;
            $startingBalance = ($calculatedStartingBalance > 0 || $calculatedStartingBalance < 0) ? $calculatedStartingBalance : $openingBalance;
            $showOpeningBalanceRow = ($startingBalance > 0 || abs($startingBalance - $openingBalance) > 0.01) && $startingBalance != 0;
            
            // Include opening balance in totals if shown
            $totalDebits = $transactionsDebits;
            $totalCredits = $transactionsCredits;
            if ($showOpeningBalanceRow && $startingBalance > 0) {
                $totalDebits += $startingBalance; // Opening balance is a DEBIT
            }
            
            $totalTransactions = $transactions->count();
            if ($showOpeningBalanceRow) {
                $totalTransactions += 1; // Include opening balance row
            }
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Debits</div>
                <div class="text-3xl font-bold text-red-600">
                    ${{ number_format($totalDebits, 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Credits</div>
                <div class="text-3xl font-bold text-green-600">
                    ${{ number_format($totalCredits, 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Balance</div>
                <div class="text-3xl font-bold {{ ($currentBalance >= 0 ? 'text-blue-600' : 'text-red-600') }}">
                    @if(isset($account) && $account)
                        {{-- For Financial Account: Use actual account balance --}}
                        ${{ number_format($account->current_balance, 2) }}
                    @else
                        {{-- For other types: Calculate from transactions (Debits - Credits) --}}
                        ${{ number_format($totalDebits - $totalCredits, 2) }}
                    @endif
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Transactions</div>
                <div class="text-3xl font-bold text-gray-600">
                    {{ $totalTransactions }}
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.balance-sheet.transactions') }}" class="flex items-end gap-4">
                <input type="hidden" name="type" value="{{ $type }}">
                @if(request('id'))
                <input type="hidden" name="id" value="{{ request('id') }}">
                @endif
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Debit/Credit Transactions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-xl font-bold">Transaction Ledger (Debit/Credit)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            @if($type !== 'inventory')
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Contact</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Source</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @php
                            // Accounting Rule: Cash/Account is an ASSET - Start from opening balance or 0
                            // Only show opening balance row if there's a gap in transactions
                            // If we have actual transactions, they should explain the balance
                            $openingBalance = isset($account) && $account ? (float)($account->opening_balance ?? 0) : 0;
                            $currentBalance = isset($account) && $account ? (float)($account->current_balance ?? 0) : 0;
                            
                            // Calculate totals from actual transactions
                            $totalDebits = $transactions->sum(function($t) { return (float)($t['debit'] ?? 0); });
                            $totalCredits = $transactions->sum(function($t) { return (float)($t['credit'] ?? 0); });
                            
                            // Calculate starting balance needed: Current Balance = Starting Balance + Debits - Credits
                            // Starting Balance = Current Balance - Debits + Credits
                            $calculatedStartingBalance = $currentBalance - $totalDebits + $totalCredits;
                            
                            // CRITICAL: Only show opening balance if we have NO transactions
                            // If transactions exist (even if they don't fully explain balance), don't show opening balance
                            // Real transactions should be displayed, not replaced by "Opening Balance"
                            $showOpeningBalanceRow = false;
                            $startingBalance = 0;
                            
                            if ($transactions->isEmpty() && $currentBalance > 0) {
                                // NO transactions but balance exists - show opening balance (true opening balance)
                                $showOpeningBalanceRow = true;
                                $startingBalance = ($openingBalance > 0) ? $openingBalance : $currentBalance;
                            } else {
                                // We have transactions - DON'T show opening balance row
                                // Let the actual transactions (appointments, etc.) explain the balance
                                // Start from 0 if no opening balance, otherwise use opening_balance
                                $startingBalance = $openingBalance;
                            }
                            
                            $runningBalance = $startingBalance;
                        @endphp
                        @if($showOpeningBalanceRow)
                        <tr class="hover:bg-gray-50 bg-blue-50">
                            <td class="px-6 py-4 text-sm whitespace-nowrap">
                                {{ $account && $account->created_at ? \Carbon\Carbon::parse($account->created_at)->format('M d, Y') : 'Opening' }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-semibold">Opening Balance</div>
                            </td>
                            @if($type !== 'inventory')
                            <td class="px-6 py-4 text-sm">
                                <span class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="text-gray-400">-</span>
                            </td>
                            @endif
                            <td class="px-6 py-4 text-sm text-gray-600">
                                Opening Balance
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-red-600">
                                @if($startingBalance > 0)
                                    ${{ number_format($startingBalance, 2) }}
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-green-600">
                                <span class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-mono {{ $startingBalance >= 0 ? 'text-blue-600' : 'text-red-600' }}">
                                ${{ number_format($startingBalance, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                System
                            </td>
                        </tr>
                        @endif
                        @forelse($transactions as $index => $transaction)
                        @php
                            // Accounting Rule: Cash/Account is an ASSET
                            // ASSETS: DEBIT increases, CREDIT decreases
                            // DEBIT = Money coming IN (income/revenue) → Asset increases
                            // CREDIT = Money going OUT (expense) → Asset decreases
                            // Balance AFTER = Balance BEFORE + Debit - Credit
                            $debitAmount = (float)($transaction['debit'] ?? 0);
                            $creditAmount = (float)($transaction['credit'] ?? 0);
                            
                            // Calculate: Apply transaction to get balance AFTER this transaction
                            // Balance AFTER = Balance BEFORE + Debit - Credit
                            $balanceBefore = $runningBalance;
                            $runningBalance = $balanceBefore + $debitAmount - $creditAmount;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($transaction['date'])->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-semibold">{{ $transaction['description'] ?? 'N/A' }}</div>
                                @if(isset($transaction['reference']))
                                <span class="text-xs text-gray-400">#{{ $transaction['reference'] }}</span>
                                @endif
                                @if(isset($transaction['total_amount']) || isset($transaction['paid_amount']) || isset($transaction['discount']))
                                <div class="text-xs text-gray-500 mt-1">
                                    @if(isset($transaction['total_amount']))
                                    Total: ${{ number_format($transaction['total_amount'], 2) }}
                                    @endif
                                    @if(isset($transaction['paid_amount']) && $transaction['paid_amount'] > 0)
                                    | Paid: ${{ number_format($transaction['paid_amount'], 2) }}
                                    @endif
                                    @if(isset($transaction['discount']) && $transaction['discount'] > 0)
                                    | Discount: ${{ number_format($transaction['discount'], 2) }}
                                    @endif
                                    @if(isset($transaction['payment_status']))
                                    | Status: <span class="font-semibold {{ $transaction['payment_status'] === 'Partial' || $transaction['payment_status'] === 'partially_paid' ? 'text-orange-600' : 'text-red-600' }}">{{ $transaction['payment_status'] }}</span>
                                    @endif
                                </div>
                                @endif
                            </td>
                            @if($type !== 'inventory')
                            <td class="px-6 py-4 text-sm">
                                @if(isset($transaction['patient_name']) && $transaction['patient_name'] !== 'N/A')
                                <div class="font-semibold text-gray-800">{{ $transaction['patient_name'] }}</div>
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @if(isset($transaction['patient_phone']) && $transaction['patient_phone'] !== 'N/A')
                                <div class="text-xs mb-1">
                                    <i class="fas fa-phone text-gray-400 mr-1"></i>{{ $transaction['patient_phone'] }}
                                </div>
                                @endif
                                @if(isset($transaction['patient_email']) && $transaction['patient_email'] !== 'N/A')
                                <div class="text-xs mb-1">
                                    <i class="fas fa-envelope text-gray-400 mr-1"></i>{{ $transaction['patient_email'] }}
                                </div>
                                @endif
                                @if(isset($transaction['patient_address']) && $transaction['patient_address'] !== 'N/A')
                                <div class="text-xs">
                                    <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>{{ $transaction['patient_address'] }}
                                </div>
                                @endif
                                @if((!isset($transaction['patient_phone']) || $transaction['patient_phone'] === 'N/A') && (!isset($transaction['patient_email']) || $transaction['patient_email'] === 'N/A') && (!isset($transaction['patient_address']) || $transaction['patient_address'] === 'N/A'))
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            @endif
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $transaction['source'] ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-red-600">
                                @if(($transaction['debit'] ?? 0) > 0)
                                    ${{ number_format($transaction['debit'], 2) }}
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-green-600">
                                @if(($transaction['credit'] ?? 0) > 0)
                                    ${{ number_format($transaction['credit'], 2) }}
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-mono {{ $runningBalance >= 0 ? 'text-blue-600' : 'text-red-600' }}">
                                ${{ number_format($runningBalance, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $transaction['created_by'] ?? 'System' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $type === 'inventory' ? 7 : 9 }}" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2"></i>
                                <p>No transactions found for this period.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="{{ $type === 'inventory' ? 3 : 5 }}" class="px-6 py-4 text-right font-bold text-gray-700">
                                Totals:
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">
                                ${{ number_format($totalDebits, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">
                                ${{ number_format($totalCredits, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-gray-700">
                                @php
                                    // For Financial Account: Use account's current_balance (most accurate)
                                    // Accounting Rule: Balance = Opening Balance + Debits - Credits
                                    if (isset($account) && $account) {
                                        $netBalance = (float)($account->current_balance ?? 0);
                                    } else {
                                        $netBalance = $totalDebits - $totalCredits;
                                    }
                                @endphp
                                ${{ number_format($netBalance, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

