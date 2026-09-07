@extends('layouts.app')

@section('content')
@php
    $backUrl = route('accounting.balance-sheet', ['as_of_date' => $asOfDate]);
    $formParams = array_filter([
        'type' => $type,
        'as_of_date' => $asOfDate,
        'equity_type' => $equityType ?? null,
        'period' => $period ?? null,
    ]);
@endphp

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
                <p class="text-sm text-gray-500 mt-1">As of {{ \Carbon\Carbon::parse($asOfDate)->format('F d, Y') }}</p>
            </div>
            <a href="{{ $backUrl }}"
               class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm">
                <i class="fas fa-arrow-left mr-2"></i>Back to Balance Sheet
            </a>
        </div>

        @if(in_array($type, ['accounts-receivable', 'accounts-payable', 'supplier-payables', 'equity'], true))
            <div class="bg-white rounded-lg shadow p-4">
                @if($type === 'accounts-receivable')
                    <p class="text-xs text-gray-600 mb-3">
                        <span class="font-semibold">Legend:</span> REV = Invoice, RCPT = Payment, DISC = Discount
                    </p>
                @endif
                <form method="GET" action="{{ route('accounting.balance-sheet.details') }}" class="flex flex-wrap items-end gap-3">
                    @foreach($formParams as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <div>
                        <label for="start_date" class="block text-xs font-medium text-gray-600 mb-1">From</label>
                        <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                               max="{{ $asOfDate }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-medium text-gray-600 mb-1">To</label>
                        <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                               max="{{ $asOfDate }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="search" class="block text-xs font-medium text-gray-600 mb-1">Search</label>
                        <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                               placeholder="Description, reference, name…"
                               class="w-full px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                    </div>
                    <button type="submit" class="px-4 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-1"></i>Filter
                    </button>
                    <a href="{{ route('accounting.balance-sheet.details', $formParams) }}"
                       class="px-4 py-1.5 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">Reset</a>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                @if($type === 'accounts-receivable')
                    @php $rows = $data['receivables'] ?? []; @endphp
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entry</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Journal Entry</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient/Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Discount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($rows as $item)
                                @php
                                    $ref = (string) ($item['reference'] ?? '');
                                    $entryLabel = $item['type'] ?? 'Ledger';
                                    if (str_starts_with($ref, 'REV-')) $entryLabel = 'Invoice';
                                    elseif (str_starts_with($ref, 'RCPT-')) $entryLabel = 'Payment';
                                    elseif (str_starts_with($ref, 'DISC-')) $entryLabel = 'Discount';
                                    $name = $item['patient_name'] ?? $item['customer_name'] ?? $item['partner_name'] ?? '—';
                                    $phone = $item['patient_phone'] ?? $item['customer_phone'] ?? $item['phone'] ?? '—';
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item['date'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $entryLabel }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if(!empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}"
                                               class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800 hover:bg-blue-200">
                                                #{{ $item['journal_entry_id'] }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $phone }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        @if(!empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="text-blue-600 hover:underline">{{ $ref ?: '—' }}</a>
                                        @else
                                            {{ $ref ?: '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($item['total_amount'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-purple-600">${{ number_format($item['discount'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-green-600">${{ number_format($item['paid'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-red-600">
                                        @if(($item['debit'] ?? 0) > 0 && !empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="hover:underline">${{ number_format($item['debit'], 2) }}</a>
                                        @else
                                            ${{ number_format($item['debit'] ?? 0, 2) }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-green-600">
                                        @if(($item['credit'] ?? 0) > 0 && !empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="hover:underline">${{ number_format($item['credit'], 2) }}</a>
                                        @else
                                            ${{ number_format($item['credit'] ?? 0, 2) }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-red-600">${{ number_format($item['balance'] ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="12" class="px-6 py-8 text-center text-sm text-gray-500">No outstanding receivables found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="6" class="px-6 py-3 text-right font-bold">Total:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_amount'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_discount'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_paid'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_debit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_credit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_balance'] ?? 0, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @elseif(in_array($type, ['accounts-payable', 'supplier-payables'], true))
                    @php $rows = $data['payables'] ?? []; @endphp
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Company/Supplier</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($rows as $item)
                                @php
                                    $isJournal = ($item['type'] ?? '') === 'Ledger' && !empty($item['journal_entry_id']);
                                    $rowClass = $isJournal ? 'bg-amber-50 hover:bg-amber-100' : 'hover:bg-gray-50';
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item['date'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if(!empty($item['journal_entry_id']) && ($item['type'] ?? '') === 'Ledger')
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}"
                                               class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-900 hover:bg-amber-200">
                                                Journal Entry
                                            </a>
                                        @elseif(!empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}"
                                               class="text-blue-600 hover:underline">{{ $item['type'] ?? '—' }}</a>
                                        @else
                                            {{ $item['type'] ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item['supplier_name'] ?? $item['vendor_name'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $item['phone'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        @if(!empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="text-blue-600 hover:underline">{{ $item['reference'] ?? '—' }}</a>
                                        @else
                                            {{ $item['reference'] ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-red-600">
                                        @if(($item['debit'] ?? 0) > 0 && !empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="hover:underline">${{ number_format($item['debit'], 2) }}</a>
                                        @else
                                            ${{ number_format($item['debit'] ?? 0, 2) }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-green-600">
                                        @if(($item['credit'] ?? 0) > 0 && !empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="hover:underline">${{ number_format($item['credit'], 2) }}</a>
                                        @else
                                            ${{ number_format($item['credit'] ?? 0, 2) }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-red-600">${{ number_format($item['balance'] ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-8 text-center text-sm text-gray-500">No outstanding payables found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="5" class="px-6 py-3 text-right font-bold">Total:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_debit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_credit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_balance'] ?? 0, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @elseif($type === 'equity')
                    @php
                        $rows = $data['transactions'] ?? [];
                        $netRetained = (float) ($data['net_retained'] ?? (($data['total_credit'] ?? 0) - ($data['total_debit'] ?? 0)));
                    @endphp
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <p class="text-sm text-gray-600">
                            Net retained earnings:
                            <span class="font-semibold text-lg {{ $netRetained >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                ${{ number_format($netRetained, 2) }}
                            </span>
                            <span class="text-xs text-gray-500 ml-2">(balance sheet line)</span>
                        </p>
                    </div>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($rows as $item)
                                @php
                                    $rowClass = ($item['type'] ?? '') === 'Cost of Sales'
                                        ? 'bg-orange-50 hover:bg-orange-100'
                                        : 'hover:bg-gray-50';
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item['date'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $item['type'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item['description'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        @if(!empty($item['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $item['journal_entry_id']) }}" class="text-blue-600 hover:underline">{{ $item['reference'] ?? '—' }}</a>
                                        @else
                                            {{ $item['reference'] ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($item['amount'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($item['debit'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($item['credit'] ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No transactions found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_amount'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_debit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_credit'] ?? 0, 2) }}</td>
                            </tr>
                            <tr class="bg-indigo-50">
                                <td colspan="6" class="px-6 py-3 text-right font-bold text-indigo-900">Net retained earnings:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-indigo-900">${{ number_format($netRetained, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @elseif(in_array($type, ['cash-accounts', 'prepayments'], true))
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($accounts ?? [] as $account)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $account->account_name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $account->account_type }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-mono">${{ number_format($account->current_balance, 2) }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $asOfDate, 'return_to' => 'balance-sheet']) }}"
                                           class="text-blue-600 hover:text-blue-800 text-sm font-medium">View Transactions</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">No accounts found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="2" class="px-6 py-3 text-right font-bold">Total:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($data['total_balance'] ?? 0, 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
