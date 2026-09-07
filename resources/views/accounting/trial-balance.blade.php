@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">Trial Balance</h1>
                <p class="text-gray-600 mt-1">As of {{ \Carbon\Carbon::parse($asOfDate)->format('F d, Y') }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.trial-balance') }}" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate }}"
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        @if(!$isBalanced)
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4 mb-4 rounded">
                <p class="text-sm text-amber-900">
                    <strong>Trial balance is out of balance by ${{ number_format(abs($totalDebit - $totalCredit), 2) }}.</strong>
                    Review journal entries and account mappings.
                </p>
            </div>
        @else
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-4 rounded">
                <p class="text-sm text-green-900">
                    <strong>Debits and credits are in balance.</strong>
                </p>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Code</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($rows as $row)
                            @php $account = $row['account']; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 whitespace-nowrap text-sm font-mono text-gray-600">
                                    {{ $account->account_number ?? '—' }}
                                </td>
                                <td class="px-6 py-3 text-sm font-medium text-gray-900">
                                    <a href="{{ route('accounting.account-transactions', ['account_id' => $account->id, 'as_of_date' => $asOfDate, 'return_to' => 'chart-of-accounts']) }}"
                                       class="text-blue-600 hover:text-blue-800 hover:underline">
                                        {{ $account->account_name }}
                                    </a>
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-500">
                                    {{ $account->account_category }}
                                </td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-gray-900">
                                    @if($row['debit'] > 0)
                                        ${{ number_format($row['debit'], 2) }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-right font-mono text-gray-900">
                                    @if($row['credit'] > 0)
                                        ${{ number_format($row['credit'], 2) }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    No accounts with balances for this date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-100 font-bold">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right text-sm text-gray-800 uppercase">Totals</td>
                            <td class="px-6 py-4 text-right text-sm text-gray-900">${{ number_format($totalDebit, 2) }}</td>
                            <td class="px-6 py-4 text-right text-sm text-gray-900">${{ number_format($totalCredit, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
