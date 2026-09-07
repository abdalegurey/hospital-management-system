@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">{{ $journalEntry->entry_number }}</h1>
                <p class="text-gray-600 mt-1">
                    {{ $journalEntry->status === 'posted' ? 'Posted' : 'Draft' }} - 
                    {{ $journalEntry->accounting_date->format('F d, Y') }}
                </p>
            </div>
            <div class="flex gap-3">
                @if($journalEntry->status === 'draft')
                    <form action="{{ route('accounting.journal-entries.post', $journalEntry) }}" 
                          method="POST" 
                          class="inline"
                          onsubmit="return confirm('Post this journal entry? This will update the Balance Sheet and Income Statement.');">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                            <i class="fas fa-check-circle mr-2"></i>Post Entry
                        </button>
                    </form>
                @endif
                <a href="{{ route('accounting.journal-entries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {!! session('success') !!}
            </div>
        @endif

        <!-- Entry Details -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-blue-500">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-4">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Reference</p>
                    <p class="text-lg font-bold text-gray-900">{{ $journalEntry->reference ?? '—' }}</p>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Journal Type</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $journalEntry->journal_type }}</p>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Status</p>
                    @if($journalEntry->status === 'posted')
                        <span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-1"></i>Posted
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800">
                            <i class="fas fa-clock mr-1"></i>Draft
                        </span>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Accounting Date</p>
                    <p class="text-base font-semibold text-gray-900">
                        <i class="fas fa-calendar mr-2 text-gray-400"></i>
                        {{ $journalEntry->accounting_date->format('F d, Y') }}
                    </p>
                </div>
                @if($journalEntry->created_by)
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Created By</p>
                    <p class="text-base font-semibold text-gray-900">
                        <i class="fas fa-user mr-2 text-gray-400"></i>
                        {{ $journalEntry->creator->name ?? 'System' }}
                    </p>
                </div>
                @endif
            </div>
            @if($journalEntry->notes)
                <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-lg">
                    <p class="text-xs font-medium text-blue-700 uppercase tracking-wide mb-2">Notes</p>
                    <p class="text-gray-900">{{ $journalEntry->notes }}</p>
                </div>
            @endif
        </div>

        <!-- Journal Items -->
        <div class="bg-white rounded-lg shadow-lg p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-list-alt mr-2 text-purple-600"></i>Journal Items
                </h2>
                <div class="text-sm text-gray-600">
                    <span class="font-semibold">{{ $journalEntry->items->count() }}</span> items
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Account</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Partner</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Label</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Debit</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($journalEntry->items as $item)
                        <tr class="hover:bg-blue-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <span class="font-semibold text-gray-900">{{ $item->account->account_name }}</span>
                                    @if($item->account->account_code)
                                    <span class="ml-2 text-xs text-gray-500">({{ $item->account->account_code }})</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                {{ $item->partner ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $item->label ?? '—' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($item->debit > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                                        <i class="fas fa-arrow-up mr-1"></i>${{ number_format($item->debit, 3) }}
                                    </span>
                                @else
                                    <span class="text-gray-400">$0.000</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($item->credit > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                                        <i class="fas fa-arrow-down mr-1"></i>${{ number_format($item->credit, 3) }}
                                    </span>
                                @else
                                    <span class="text-gray-400">$0.000</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gradient-to-r from-gray-100 to-gray-200 border-t-2 border-gray-300">
                        @php
                            $lineDebitTotal = (float) $journalEntry->items->sum('debit');
                            $lineCreditTotal = (float) $journalEntry->items->sum('credit');
                        @endphp
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right font-bold text-gray-800">Total:</td>
                            <td class="px-6 py-4 text-right">
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-blue-200 text-blue-900">
                                    ${{ number_format($lineDebitTotal, 3) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-red-200 text-red-900">
                                    ${{ number_format($lineCreditTotal, 3) }}
                                </span>
                            </td>
                        </tr>
                        @if(abs($lineDebitTotal - $lineCreditTotal) > 0.0005)
                        <tr>
                            <td colspan="5" class="px-6 py-2 text-center">
                                <span class="text-xs text-red-600 font-semibold">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>Entry is not balanced!
                                </span>
                            </td>
                        </tr>
                        @else
                        <tr>
                            <td colspan="5" class="px-6 py-2 text-center">
                                <span class="text-xs text-green-600 font-semibold">
                                    <i class="fas fa-check-circle mr-1"></i>Entry is balanced
                                </span>
                            </td>
                        </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

