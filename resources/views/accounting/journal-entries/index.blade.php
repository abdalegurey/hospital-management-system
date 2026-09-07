@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.partials.journal-entry-tabs')

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Journal Entries</h1>
                <p class="text-sm text-gray-500 mt-1">Create and manage accounting journal entries</p>
            </div>
            <a href="{{ route('accounting.journal-entries.create') }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm font-medium">
                <i class="fas fa-plus mr-2"></i>New Journal Entry
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {!! session('success') !!}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6">
            <form method="GET" action="{{ route('accounting.journal-entries.index') }}" class="flex items-end gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Search by entry number, reference, partner, label..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="all" @selected(!request('status') || request('status') === 'all')>All</option>
                        <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Journal Entries Table -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Number</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Partner</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($entries as $entry)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $entry->accounting_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-semibold text-gray-900">{{ $entry->entry_number }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @php
                                    $partners = $entry->items->pluck('partner')->filter()->unique()->take(3);
                                @endphp
                                @if($partners->count() > 0)
                                    {{ $partners->implode(', ') }}
                                    @if($entry->items->pluck('partner')->filter()->unique()->count() > 3)
                                        <span class="text-gray-400">...</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $entry->reference ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $entry->journal_type }}
                            </td>
                            <td class="px-6 py-4 text-right text-sm font-semibold text-gray-900">
                                ${{ number_format($entry->total_debit, 2) }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($entry->status === 'posted')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        Posted
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @php
                                    $deletionService = app(\App\Services\ManualJournalEntryDeletionService::class);
                                    [$canDelete, $deleteReason] = $deletionService->canDelete($entry);
                                @endphp
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('accounting.journal-entries.show', $entry) }}" 
                                       class="text-blue-600 hover:text-blue-800" 
                                       title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('accounting.journal-entries.edit', $entry) }}" 
                                       class="text-yellow-600 hover:text-yellow-800" 
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if($entry->status === 'draft')
                                        <form action="{{ route('accounting.journal-entries.post', $entry) }}" 
                                              method="POST" 
                                              class="inline"
                                              onsubmit="return confirm('Post this journal entry? This will update the Balance Sheet and Income Statement.');">
                                            @csrf
                                            <button type="submit" 
                                                    class="text-green-600 hover:text-green-800" 
                                                    title="Post">
                                                <i class="fas fa-check-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if($canDelete)
                                        <button type="button"
                                                class="text-red-600 hover:text-red-800"
                                                title="Delete manual entry"
                                                data-delete-url="{{ route('accounting.journal-entries.destroy', $entry) }}"
                                                data-entry-number="{{ $entry->entry_number }}"
                                                data-is-posted="{{ $entry->status === 'posted' ? '1' : '0' }}"
                                                data-entry-total="${{ number_format($entry->total_debit, 2) }}"
                                                onclick="openJournalEntryDeleteModal(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @elseif($deletionService->isUserManualEntry($entry))
                                        <span class="text-gray-300 cursor-not-allowed" title="{{ $deleteReason }}">
                                            <i class="fas fa-trash"></i>
                                        </span>
                                    @else
                                        <span class="text-gray-300 cursor-not-allowed" title="System-generated entries cannot be deleted">
                                            <i class="fas fa-trash"></i>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p>No journal entries found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($entries->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $entries->links() }}</div>
            @endif
        </div>
    </div>
</div>

{{-- Delete confirmation modal --}}
<div id="jeDeleteModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50" role="dialog" aria-modal="true" aria-labelledby="jeDeleteModalTitle">
    <div class="relative w-full max-w-lg rounded-xl bg-white shadow-2xl border border-gray-200 overflow-hidden" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                <i class="fas fa-exclamation-triangle text-white text-lg"></i>
            </div>
            <div class="text-left">
                <h3 id="jeDeleteModalTitle" class="text-lg font-bold text-white">Warning — Delete Journal Entry</h3>
                <p class="text-red-100 text-sm">Please confirm before continuing</p>
            </div>
            <button type="button" onclick="closeJournalEntryDeleteModal()" class="ml-auto text-white/80 hover:text-white text-xl leading-none" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="px-6 py-5">
            <div class="rounded-lg border-2 border-red-200 bg-red-50 p-4 mb-4">
                <p class="text-sm font-semibold text-red-800 mb-2">
                    <i class="fas fa-exclamation-circle mr-1"></i> Are you sure you want to delete this journal entry?
                </p>
                <ul class="text-sm text-red-700 space-y-1.5 list-disc list-inside">
                    <li>Entry: <strong id="jeDeleteEntryNumber" class="font-mono"></strong></li>
                    <li>Amount: <strong id="jeDeleteEntryTotal"></strong></li>
                </ul>
            </div>

            <div id="jeDeletePostedWarning" class="hidden rounded-lg border border-amber-300 bg-amber-50 p-4 mb-4">
                <p class="text-sm font-semibold text-amber-900 mb-1">
                    <i class="fas fa-balance-scale mr-1"></i> Accounting impact
                </p>
                <p class="text-sm text-amber-800">
                    This entry is <strong>Posted</strong>. Deleting it will reverse all related account balances,
                    ledger lines, and transactions. Your <strong>Balance Sheet</strong> and
                    <strong>Income Statement</strong> will be updated.
                </p>
            </div>

            <div id="jeDeleteDraftWarning" class="hidden rounded-lg border border-gray-300 bg-gray-50 p-4 mb-4">
                <p class="text-sm text-gray-700">
                    This is a <strong>draft</strong> entry. It will be permanently removed and cannot be recovered.
                </p>
            </div>

            <p class="text-xs text-gray-500 text-center">
                <i class="fas fa-lock mr-1"></i> This action cannot be undone.
            </p>
        </div>

        <div class="flex gap-3 border-t border-gray-200 px-6 py-4 bg-gray-50">
            <button type="button"
                    onclick="closeJournalEntryDeleteModal()"
                    class="flex-1 px-4 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 font-medium text-sm">
                <i class="fas fa-times mr-1"></i> Cancel
            </button>
            <form id="jeDeleteForm" method="POST" class="flex-1">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm shadow-sm">
                    <i class="fas fa-trash mr-1"></i> Yes, Delete Entry
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openJournalEntryDeleteModal(button) {
    const modal = document.getElementById('jeDeleteModal');
    const form = document.getElementById('jeDeleteForm');
    const isPosted = button.dataset.isPosted === '1';

    form.action = button.dataset.deleteUrl;
    document.getElementById('jeDeleteEntryNumber').textContent = button.dataset.entryNumber || '';
    document.getElementById('jeDeleteEntryTotal').textContent = button.dataset.entryTotal || '';
    document.getElementById('jeDeletePostedWarning').classList.toggle('hidden', !isPosted);
    document.getElementById('jeDeleteDraftWarning').classList.toggle('hidden', isPosted);

    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeJournalEntryDeleteModal() {
    document.getElementById('jeDeleteModal').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

document.getElementById('jeDeleteModal').addEventListener('click', function (e) {
    if (e.target === this) {
        closeJournalEntryDeleteModal();
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !document.getElementById('jeDeleteModal').classList.contains('hidden')) {
        closeJournalEntryDeleteModal();
    }
});
</script>
@endsection

