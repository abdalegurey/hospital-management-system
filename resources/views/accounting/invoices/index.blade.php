@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📄 Invoice Management</h1>
                <p class="text-gray-600 mt-1">Manage invoices, payments, and outstanding balances</p>
            </div>
            <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('accounting.invoices.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Invoice #, Patient name...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="Unpaid" @selected(($filters['status'] ?? '') === 'Unpaid')>Unpaid</option>
                        <option value="Partially Paid" @selected(($filters['status'] ?? '') === 'Partially Paid')>Partially Paid</option>
                        <option value="Paid" @selected(($filters['status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Cancelled" @selected(($filters['status'] ?? '') === 'Cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Invoices Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $invoice->invoice_number ?? 'INV-' . $invoice->id }}</td>
                            <td class="px-6 py-4">{{ $invoice->patient->first_name ?? 'N/A' }} {{ $invoice->patient->last_name ?? '' }}</td>
                            <td class="px-6 py-4">${{ number_format($invoice->total_amount ?? $invoice->final_amount ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-green-600">${{ number_format($invoice->amount_paid ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-red-600 font-semibold">${{ number_format($invoice->remaining_balance ?? ($invoice->total_amount ?? $invoice->final_amount ?? 0) - ($invoice->amount_paid ?? 0), 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Unpaid' => 'bg-red-100 text-red-800',
                                        'Partially Paid' => 'bg-yellow-100 text-yellow-800',
                                        'Cancelled' => 'bg-gray-100 text-gray-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$invoice->status] ?? 'bg-gray-100' }}">
                                    {{ $invoice->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $invoice->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="text-blue-600 hover:text-blue-800 mr-3" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('accounting.invoices.pdf', $invoice) }}" class="text-green-600 hover:text-green-800" title="PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No invoices found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection




