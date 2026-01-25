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
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <p class="text-sm text-gray-600">Reference</p>
                    <p class="font-semibold">{{ $journalEntry->reference ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Journal Type</p>
                    <p class="font-semibold">{{ $journalEntry->journal_type }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Status</p>
                    @if($journalEntry->status === 'posted')
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                            Posted
                        </span>
                    @else
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                            Draft
                        </span>
                    @endif
                </div>
            </div>
            @if($journalEntry->notes)
                <div class="mt-4">
                    <p class="text-sm text-gray-600">Notes</p>
                    <p class="text-gray-900">{{ $journalEntry->notes }}</p>
                </div>
            @endif
        </div>

        <!-- Journal Items -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Journal Items</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Partner</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Label</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($journalEntry->items as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <span class="font-semibold">{{ $item->account->account_name }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $item->partner ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $item->label }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($item->debit > 0)
                                    <span class="font-semibold text-blue-600">${{ number_format($item->debit, 2) }}</span>
                                @else
                                    <span class="text-gray-400">$0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($item->credit > 0)
                                    <span class="font-semibold text-red-600">${{ number_format($item->credit, 2) }}</span>
                                @else
                                    <span class="text-gray-400">$0.00</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right font-bold">Total:</td>
                            <td class="px-6 py-4 text-right font-bold text-blue-600">
                                ${{ number_format($journalEntry->total_debit, 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">
                                ${{ number_format($journalEntry->total_credit, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

