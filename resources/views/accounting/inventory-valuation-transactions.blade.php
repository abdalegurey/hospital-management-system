@extends('layouts.app')

@section('content')
@php
    $summary = $data['inventory_summary'] ?? [];
    $filter = $data['filter'] ?? [];
    $journalEntries = $data['journal_entries'] ?? [];
    $transactions = $data['transactions'] ?? [];
    $currentBalance = (float) ($data['current_balance'] ?? 0);
    $totalDebit = (float) ($data['total_debit'] ?? 0);
    $totalCredit = (float) ($data['total_credit'] ?? 0);

    $opening = (float) ($summary['opening_balance'] ?? 0);
    $purchases = (float) ($summary['stock_purchases'] ?? 0);
    $salesCogs = (float) ($summary['sales_cogs'] ?? 0);
    $returnsCogs = (float) ($summary['returns_cogs'] ?? 0);
    $onHand = (float) ($summary['on_hand_balance'] ?? 0);
    $openingJournal = (float) ($summary['opening_journal_debit'] ?? 0);
    $isPeriodFiltered = !empty($summary['is_period_filtered']);

    if ($isPeriodFiltered) {
        $balanceFormula = 'Period activity: ';
        if ($opening > 0.009 || $openingJournal > 0.009) {
            $balanceFormula .= 'Beginning $' . number_format($openingJournal > 0.009 ? $openingJournal : $opening, 2);
        }
        if ($purchases > 0.009) {
            $balanceFormula .= ($opening > 0.009 || $openingJournal > 0.009 ? ' + ' : '') . 'Purchases $' . number_format($purchases, 2);
        }
        if ($salesCogs > 0.009) {
            $balanceFormula .= ' − Sales COGS $' . number_format($salesCogs, 2);
        }
        if ($returnsCogs > 0.009) {
            $balanceFormula .= ' + Returns COGS $' . number_format($returnsCogs, 2);
        }
        $balanceFormula .= ' | On hand (as of report date) $' . number_format($onHand, 2);
    } else {
        $balanceFormula = 'Stock on hand = ';
        if ($openingJournal > 0.009) {
            $balanceFormula .= 'Opening balance (journal) $' . number_format($openingJournal, 2);
        } elseif ($opening > 0.009) {
            $balanceFormula .= 'Opening stock at cost $' . number_format($opening, 2);
        }
        if ($purchases > 0.009) {
            $balanceFormula .= ($opening > 0.009 || $openingJournal > 0.009 ? ' + ' : '') . 'Purchases $' . number_format($purchases, 2);
        }
        if ($salesCogs > 0.009) {
            $balanceFormula .= ' − Sales COGS $' . number_format($salesCogs, 2);
        }
        if ($returnsCogs > 0.009) {
            $balanceFormula .= ' + Returns COGS $' . number_format($returnsCogs, 2);
        }
        $balanceFormula .= ' = $' . number_format($onHand, 2);
    }

    $backUrl = ($returnTo ?? 'balance-sheet') === 'chart-of-accounts'
        ? route('accounting.chart-of-accounts', ['as_of_date' => $asOfDate])
        : route('accounting.balance-sheet', ['as_of_date' => $asOfDate]);
    $backLabel = ($returnTo ?? 'balance-sheet') === 'chart-of-accounts'
        ? 'Back to Chart of Accounts'
        : 'Back to Balance Sheet';
@endphp

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $account->account_name }} — Transactions</h1>
                <p class="text-sm text-gray-500 mt-1">As of {{ \Carbon\Carbon::parse($asOfDate)->format('F d, Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $backUrl }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm">
                    <i class="fas fa-arrow-left mr-2"></i>{{ $backLabel }}
                </a>
                <a href="{{ route('accounting.inventory-valuation.index') }}"
                   class="inline-flex items-center px-4 py-2 border border-indigo-300 text-indigo-700 rounded-lg hover:bg-indigo-50 text-sm">
                    <i class="fas fa-boxes mr-2"></i>Inventory Valuation Settings
                </a>
            </div>
        </div>

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-600">Current Balance: <span class="font-semibold text-lg text-indigo-700">${{ number_format($currentBalance, 2) }}</span></p>
            <p class="text-xs text-gray-500 mt-1">{{ $balanceFormula }}</p>
            @if(!empty($filter['is_filtered']))
                <p class="text-xs text-indigo-600 mt-1">
                    Showing filtered activity
                    @if(!empty($filter['start_date'])) from {{ $filter['start_date'] }} @endif
                    @if(!empty($filter['end_date'])) to {{ $filter['end_date'] }} @endif
                    @if(!empty($filter['search'])) matching "{{ $filter['search'] }}" @endif
                    · Balance as of {{ $filter['as_of_date'] ?? $asOfDate }} remains ${{ number_format($currentBalance, 2) }}.
                </p>
            @endif
            @if(!empty($summary['has_unjournaled_opening_stock']))
                <p class="text-xs text-orange-800 bg-orange-50 border border-orange-300 rounded-md px-3 py-2 mt-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Some opening stock in inventory is not yet reflected on the balance sheet. Post opening stock journal entries from pharmacy purchases.
                </p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <form method="GET" action="{{ route('accounting.account-transactions') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="account_id" value="{{ $account->id }}">
                <input type="hidden" name="as_of_date" value="{{ $asOfDate }}">
                @if(!empty($returnTo))
                    <input type="hidden" name="return_to" value="{{ $returnTo }}">
                @endif
                <div>
                    <label for="start_date" class="block text-xs font-medium text-gray-600 mb-1">From</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                           max="{{ $asOfDate }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-medium text-gray-600 mb-1">To</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] ?? $asOfDate }}"
                           max="{{ $asOfDate }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <div class="flex-1 min-w-[180px]">
                    <label for="search" class="block text-xs font-medium text-gray-600 mb-1">Search</label>
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Description or reference…"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                    <i class="fas fa-filter mr-1"></i>Apply
                </button>
                <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $asOfDate, 'return_to' => $returnTo ?? 'balance-sheet']) }}"
                   class="px-4 py-1.5 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">Reset</a>
            </form>
        </div>

        @if(count($journalEntries) > 0)
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Posted Journal Entries</h2>
                @foreach($journalEntries as $entry)
                    <div class="bg-white border border-purple-200 rounded-lg shadow-sm overflow-hidden border-l-4 border-l-purple-500">
                        <div class="bg-purple-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('accounting.journal-entries.show', $entry['id']) }}"
                                   class="text-lg font-bold text-purple-900 hover:underline">{{ $entry['entry_number'] }}</a>
                                <span class="ml-2 text-xs text-gray-600">{{ $entry['accounting_date'] }} · {{ $entry['journal_type'] ?? 'Journal' }}</span>
                            </div>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Posted</span>
                        </div>
                        <div class="overflow-x-auto">
                            <p class="px-4 pt-3 text-xs font-bold text-gray-600 uppercase tracking-wide">Journal Items</p>
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Account</th>
                                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Partner</th>
                                        <th class="px-4 py-2 text-left text-xs font-bold text-gray-600 uppercase">Label</th>
                                        <th class="px-4 py-2 text-right text-xs font-bold text-gray-600 uppercase">Debit</th>
                                        <th class="px-4 py-2 text-right text-xs font-bold text-gray-600 uppercase">Credit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($entry['items'] as $item)
                                        <tr class="{{ !empty($item['is_inventory_line']) ? 'bg-amber-50' : '' }} hover:bg-gray-50">
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $item['account_name'] }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $item['partner'] ?? '—' }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-800">{{ $item['label'] ?? '—' }}</td>
                                            <td class="px-4 py-3 text-sm text-right font-mono">
                                                @if(($item['debit'] ?? 0) > 0)
                                                    <span class="text-blue-700 font-semibold">${{ number_format($item['debit'], 2) }}</span>
                                                @else
                                                    <span class="text-gray-400">$0.00</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-right font-mono">
                                                @if(($item['credit'] ?? 0) > 0)
                                                    <span class="text-red-700 font-semibold">${{ number_format($item['credit'], 2) }}</span>
                                                @else
                                                    <span class="text-gray-400">$0.00</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-100">
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-right font-bold text-gray-800">Total:</td>
                                        <td class="px-4 py-2 text-right font-bold text-blue-800 font-mono">${{ number_format($entry['total_debit'] ?? 0, 2) }}</td>
                                        <td class="px-4 py-2 text-right font-bold text-red-800 font-mono">${{ number_format($entry['total_credit'] ?? 0, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                            <p class="px-4 py-2 text-xs text-green-700"><i class="fas fa-check-circle mr-1"></i>Entry is balanced</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Inventory Activity</h2>
                <p class="text-xs text-gray-500">Purchases, sales COGS, returns, and journal lines</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                            @php
                                $isBroughtForward = !empty($transaction['is_brought_forward']);
                                $isJournal = ($transaction['type'] ?? '') === 'Journal Entry' && !empty($transaction['journal_entry_id']);
                                $rowClass = $isBroughtForward ? 'bg-indigo-50 italic' : ($isJournal ? 'bg-amber-50 hover:bg-amber-100' : 'hover:bg-gray-50');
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
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $transaction['description'] ?? '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if(!empty($transaction['journal_entry_id']))
                                        <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                           class="text-blue-600 hover:underline">{{ $transaction['reference'] ?? '—' }}</a>
                                    @else
                                        {{ $transaction['reference'] ?? '—' }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">
                                    @if(($transaction['debit'] ?? 0) > 0)
                                        @if(!empty($transaction['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                               class="text-red-600 hover:text-red-800">${{ number_format($transaction['debit'], 2) }}</a>
                                        @else
                                            <span class="text-red-600">${{ number_format($transaction['debit'], 2) }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">
                                    @if(($transaction['credit'] ?? 0) > 0)
                                        @if(!empty($transaction['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                               class="text-green-600 hover:text-green-800">${{ number_format($transaction['credit'], 2) }}</a>
                                        @else
                                            <span class="text-green-600">${{ number_format($transaction['credit'], 2) }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-indigo-700">
                                    ${{ number_format($transaction['balance'] ?? 0, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No transactions found for the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($totalDebit, 2) }}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($totalCredit, 2) }}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-indigo-700">${{ number_format($currentBalance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
