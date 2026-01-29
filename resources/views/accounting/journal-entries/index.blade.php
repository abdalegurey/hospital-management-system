@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📝 Journal Entries</h1>
                <p class="text-gray-600 mt-1">Create and manage accounting journal entries</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.journal-entries.create') }}" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                    <i class="fas fa-plus mr-2"></i>New
                </a>
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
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
        <div class="bg-white rounded-lg shadow p-4 mb-6">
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
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Journal Entries Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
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
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('accounting.journal-entries.show', $entry) }}" 
                                       class="text-blue-600 hover:text-blue-800" 
                                       title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($entry->status === 'draft')
                                        <a href="{{ route('accounting.journal-entries.edit', $entry) }}" 
                                           class="text-yellow-600 hover:text-yellow-800" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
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
                                        <form action="{{ route('accounting.journal-entries.destroy', $entry) }}" 
                                              method="POST" 
                                              class="inline"
                                              onsubmit="return confirm('Are you sure you want to delete this journal entry?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="text-red-600 hover:text-red-800" 
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('accounting.journal-entries.edit', $entry) }}" 
                                           class="text-yellow-600 hover:text-yellow-800" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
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
@endsection

