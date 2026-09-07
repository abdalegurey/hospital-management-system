@extends('layouts.app')

@section('content')
@php
    $breakdown = $data['breakdown'] ?? null;
    $transactions = $data['transactions'] ?? [];
    $hasRevenueBreakdown = $breakdown && isset($breakdown['total_revenue']);
    $backUrl = route('accounting.income-statement', ['start_date' => $startDate, 'end_date' => $endDate]);
    $formParams = array_filter([
        'account_type' => $accountType,
        'account_name' => $accountName,
        'financial_account_id' => $financialAccountId ?? null,
    ]);
@endphp

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $accountName }} — Details</h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }}
                    –
                    {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                </p>
            </div>
            <a href="{{ $backUrl }}"
               class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm">
                <i class="fas fa-arrow-left mr-2"></i>Back to Income Statement
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <form method="GET" action="{{ route('accounting.income-statement.details') }}" class="flex flex-wrap items-end gap-3">
                @foreach($formParams as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label for="start_date" class="block text-xs font-medium text-gray-600 mb-1">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                           class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-medium text-gray-600 mb-1">End Date</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                           class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                    <i class="fas fa-search mr-1"></i>Search
                </button>
                <a href="{{ route('accounting.income-statement.details', array_merge($formParams, ['start_date' => $startDate, 'end_date' => $endDate])) }}"
                   class="px-4 py-1.5 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">Reset</a>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                @if($hasRevenueBreakdown)
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Code</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Discount</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unpaid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Partial</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr class="bg-blue-50 font-semibold border-b-2 border-blue-300">
                                <td colspan="3" class="px-6 py-3 text-sm text-blue-800 font-bold">
                                    {{ $accountName }} Revenue Breakdown (Accrual Basis)
                                </td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-red-600 font-bold">${{ number_format($breakdown['total_debit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-green-600 font-bold">${{ number_format($breakdown['total_credit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-blue-800 font-bold">${{ number_format($breakdown['total_revenue'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-purple-600 font-bold">${{ number_format($breakdown['total_discount'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-green-600 font-bold">${{ number_format($breakdown['total_paid'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-red-600 font-bold">${{ number_format($breakdown['total_unpaid'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-orange-600 font-bold">${{ number_format($breakdown['total_partial'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-gray-700 font-bold">${{ number_format($breakdown['total_balance'] ?? 0, 2) }}</td>
                            </tr>
                            @forelse($breakdown['details'] ?? [] as $detail)
                                @php
                                    $status = $detail['payment_status'] ?? 'Unpaid';
                                    $badgeClass = match ($status) {
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Partial' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-red-100 text-red-800',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 text-sm text-gray-900">{{ $detail['date'] ?? '—' }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900">
                                        {{ $detail['patient_name'] ?? '—' }}
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 text-xs rounded-full {{ $badgeClass }}">{{ $status }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-500">{{ $detail['service_code'] ?? '—' }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-red-600">${{ number_format($detail['debit'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-green-600">${{ number_format($detail['credit'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono">${{ number_format($detail['total'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-purple-600">${{ number_format($detail['discount'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-green-600">${{ number_format($detail['paid'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-red-600">${{ number_format($detail['unpaid'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-orange-600">${{ number_format($detail['partial'] ?? 0, 2) }}</td>
                                    <td class="px-6 py-3 text-sm text-right font-mono text-gray-700">${{ number_format($detail['balance'] ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-6 py-8 text-center text-sm text-gray-500">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right font-bold">Totals:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-red-600">${{ number_format($breakdown['total_debit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-green-600">${{ number_format($breakdown['total_credit'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono">${{ number_format($breakdown['total_revenue'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-purple-600">${{ number_format($breakdown['total_discount'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-green-600">${{ number_format($breakdown['total_paid'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-red-600">${{ number_format($breakdown['total_unpaid'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-orange-600">${{ number_format($breakdown['total_partial'] ?? 0, 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-gray-700">${{ number_format($breakdown['total_balance'] ?? 0, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($transactions as $transaction)
                                @php
                                    $reference = (string) ($transaction['reference'] ?? '');
                                    $saleId = $transaction['sale_id'] ?? (str_starts_with($reference, 'SALE-') ? str_replace('SALE-', '', $reference) : null);
                                    $expenseId = $transaction['expense_id'] ?? $transaction['source_id'] ?? null;
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $transaction['date'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $transaction['description'] ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        @if(!empty($transaction['journal_entry_id']))
                                            <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                               class="text-blue-600 hover:underline">{{ $reference ?: '—' }}</a>
                                        @elseif($saleId)
                                            <a href="{{ url('/inventory/sales/' . $saleId) }}" target="_blank"
                                               class="text-blue-600 hover:underline">{{ $reference }}</a>
                                        @elseif($reference && str_starts_with($reference, 'EXP-') && $expenseId)
                                            <a href="{{ url('/finance/expenses/' . $expenseId) }}"
                                               class="text-blue-600 hover:underline">{{ $reference }}</a>
                                        @else
                                            {{ $reference ?: '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-red-600">
                                        @if(($transaction['debit'] ?? 0) > 0)
                                            @if(!empty($transaction['journal_entry_id']))
                                                <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                                   class="hover:underline">${{ number_format($transaction['debit'], 2) }}</a>
                                            @else
                                                ${{ number_format($transaction['debit'], 2) }}
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-mono text-green-600">
                                        @if(($transaction['credit'] ?? 0) > 0)
                                            @if(!empty($transaction['journal_entry_id']))
                                                <a href="{{ route('accounting.journal-entries.show', $transaction['journal_entry_id']) }}"
                                                   class="hover:underline">${{ number_format($transaction['credit'], 2) }}</a>
                                            @else
                                                ${{ number_format($transaction['credit'], 2) }}
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">No transactions found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-red-600">${{ number_format($data['total_debit'] ?? collect($transactions)->sum('debit'), 2) }}</td>
                                <td class="px-6 py-3 text-right font-bold font-mono text-green-600">${{ number_format($data['total_credit'] ?? collect($transactions)->sum('credit'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
