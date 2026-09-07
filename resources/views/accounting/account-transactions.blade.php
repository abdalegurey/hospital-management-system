@extends('layouts.app')

@section('content')
@php
    use App\Support\MoneyFormat;
    $transactions = $data['transactions'] ?? [];
    $currentBalance = (float) ($data['current_balance'] ?? 0);
    $totalDebit = (float) ($data['total_debit'] ?? 0);
    $totalCredit = (float) ($data['total_credit'] ?? 0);
    $breakdown = $data['breakdown'] ?? null;
    $category = strtolower($data['account_category'] ?? $account->account_category ?? '');
    $isDebitNormal = in_array($category, ['asset', 'expense']);
    $leftLabel = $isDebitNormal ? 'Total Debit' : 'Total Credit';
    $rightLabel = $isDebitNormal ? 'Total Credit' : 'Total Debit';
    $leftAmount = $isDebitNormal ? $totalDebit : $totalCredit;
    $rightAmount = $isDebitNormal ? $totalCredit : $totalDebit;
    $impliedBalance = $isDebitNormal ? ($totalDebit - $totalCredit) : ($totalCredit - $totalDebit);

    $backUrl = ($returnTo ?? 'balance-sheet') === 'chart-of-accounts'
        ? route('accounting.chart-of-accounts', ['as_of_date' => $asOfDate])
        : route('accounting.balance-sheet', ['as_of_date' => $asOfDate]);
    $backLabel = ($returnTo ?? 'balance-sheet') === 'chart-of-accounts'
        ? 'Back to Chart of Accounts'
        : 'Back to Balance Sheet';

    $hasContactInfo = collect($transactions)->contains(fn ($t) => !empty($t['patient_name']) || !empty($t['supplier_name']));
@endphp

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $account->account_name }} — Transactions</h1>
                <p class="text-sm text-gray-500 mt-1">As of {{ \Carbon\Carbon::parse($asOfDate)->format('F d, Y') }}</p>
            </div>
            <a href="{{ $backUrl }}"
               class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm">
                <i class="fas fa-arrow-left mr-2"></i>{{ $backLabel }}
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-600">
                Current Balance:
                <span class="font-semibold text-lg {{ $currentBalance >= 0 ? 'text-green-700' : 'text-red-700' }}">
                    ${{ MoneyFormat::amount(abs($currentBalance)) }}
                </span>
            </p>
            <p class="text-xs text-gray-500 mt-1">
                Current balance = {{ $leftLabel }} ${{ MoneyFormat::amount($leftAmount) }}
                − {{ $rightLabel }} ${{ MoneyFormat::amount($rightAmount) }}
                = ${{ MoneyFormat::amount($impliedBalance) }}
            </p>

            @if($breakdown && $account->account_category === 'Income')
                <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="bg-blue-50 p-3 rounded-lg">
                        <p class="text-xs text-gray-600">Total Revenue</p>
                        <p class="text-lg font-bold text-blue-600">${{ number_format($breakdown['total_revenue'] ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-green-50 p-3 rounded-lg">
                        <p class="text-xs text-gray-600">Paid</p>
                        <p class="text-lg font-bold text-green-600">${{ number_format($breakdown['total_paid'] ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-red-50 p-3 rounded-lg">
                        <p class="text-xs text-gray-600">Unpaid</p>
                        <p class="text-lg font-bold text-red-600">${{ number_format($breakdown['total_unpaid'] ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-orange-50 p-3 rounded-lg">
                        <p class="text-xs text-gray-600">Partial</p>
                        <p class="text-lg font-bold text-orange-600">${{ number_format($breakdown['total_partial'] ?? 0, 2) }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Transaction History</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            @if($hasContactInfo)
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                            @endif
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                            @php
                                $journalEntryId = $transaction['journal_entry_id'] ?? null;
                                $journalEntryUrl = $journalEntryId
                                    ? route('accounting.journal-entries.show', $journalEntryId)
                                    : null;
                                $isJournal = !empty($journalEntryId);
                                $rowClass = $isJournal ? 'bg-amber-50 hover:bg-amber-100' : 'hover:bg-gray-50';
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $transaction['date'] ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @if($isJournal)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-900">Journal Entry</span>
                                    @else
                                        {{ $transaction['type'] ?? '—' }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    @if($journalEntryUrl)
                                        <a href="{{ $journalEntryUrl }}" class="text-blue-600 hover:underline">{{ $transaction['description'] ?? '—' }}</a>
                                    @else
                                        {{ $transaction['description'] ?? '—' }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($journalEntryUrl)
                                        <a href="{{ $journalEntryUrl }}"
                                           class="text-blue-600 hover:underline">{{ $transaction['reference'] ?? '—' }}</a>
                                    @else
                                        {{ $transaction['reference'] ?? '—' }}
                                    @endif
                                </td>
                                @if($hasContactInfo)
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $transaction['patient_name'] ?? $transaction['supplier_name'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $transaction['patient_phone'] ?? $transaction['supplier_phone'] ?? '—' }}</td>
                                @endif
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">
                                    @if(($transaction['debit'] ?? 0) > 0)
                                        @if($journalEntryUrl)
                                            <a href="{{ $journalEntryUrl }}"
                                               class="text-red-600 hover:text-red-800">${{ MoneyFormat::amount($transaction['debit']) }}</a>
                                        @else
                                            <span class="text-red-600">${{ MoneyFormat::amount($transaction['debit']) }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">
                                    @if(($transaction['credit'] ?? 0) > 0)
                                        @if($journalEntryUrl)
                                            <a href="{{ $journalEntryUrl }}"
                                               class="text-green-600 hover:text-green-800">${{ MoneyFormat::amount($transaction['credit']) }}</a>
                                        @else
                                            <span class="text-green-600">${{ MoneyFormat::amount($transaction['credit']) }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-700">
                                    ${{ MoneyFormat::amount($transaction['balance'] ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $hasContactInfo ? 9 : 7 }}" class="px-6 py-8 text-center text-sm text-gray-500">No transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="{{ $hasContactInfo ? 6 : 4 }}" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-red-800">${{ MoneyFormat::amount($totalDebit) }}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-green-800">${{ MoneyFormat::amount($totalCredit) }}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-indigo-700">${{ MoneyFormat::amount($currentBalance) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
