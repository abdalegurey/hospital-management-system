@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Payable Invoices Reports</h1>
                <p class="text-gray-600 mt-1">Financial reports and summaries</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('payable-invoices.reports.pdf', request()->query()) }}"
                   target="_blank"
                   class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                    <i class="fas fa-file-pdf mr-2"></i>PDF View
                </a>
                <a href="{{ route('payable-invoices.reports.pdf', array_merge(request()->query(), ['download' => 1])) }}"
                   class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-download mr-2"></i>PDF Download
                </a>
                <a href="{{ route('payable-invoices.reports.print', request()->query()) }}"
                   target="_blank"
                   class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-print mr-2"></i>Print
                </a>
                <a href="{{ route('payable-invoices.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Date Range Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('payable-invoices.reports') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="Unpaid" {{ request('payment_status') == 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="Partial" {{ request('payment_status') == 'Partial' ? 'selected' : '' }}>Partial</option>
                        <option value="Paid" {{ request('payment_status') == 'Paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Invoices</p>
                        <p class="text-2xl font-bold text-blue-600">{{ $summary['total_invoices'] }}</p>
                    </div>
                    <div class="text-3xl text-blue-500">
                        <i class="fas fa-list"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Amount</p>
                        <p class="text-2xl font-bold text-gray-600">₹{{ number_format($summary['total_amount'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-gray-500">
                        <i class="fas fa-money-bill"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Paid</p>
                        <p class="text-2xl font-bold text-green-600">₹{{ number_format($summary['total_paid'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-green-500">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Remaining</p>
                        <p class="text-2xl font-bold text-red-600">₹{{ number_format($summary['total_remaining'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-red-500">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hospital Liabilities Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Hospital Liabilities Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="border rounded p-4">
                    <p class="text-sm text-gray-600">Unpaid Invoices</p>
                    <p class="text-2xl font-bold text-orange-600">₹{{ number_format($liabilities['unpaid'], 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $summary['unpaid_count'] }} invoices</p>
                </div>
                <div class="border rounded p-4">
                    <p class="text-sm text-gray-600">Partial Invoices</p>
                    <p class="text-2xl font-bold text-yellow-600">₹{{ number_format($liabilities['partial'], 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $summary['partial_count'] }} invoices</p>
                </div>
                <div class="border rounded p-4 bg-red-50">
                    <p class="text-sm text-gray-600 font-bold">Total Liabilities</p>
                    <p class="text-2xl font-bold text-red-600">₹{{ number_format($liabilities['total'], 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $summary['unpaid_count'] + $summary['partial_count'] }} invoices</p>
                </div>
            </div>
        </div>

        <!-- Invoices List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold">Invoices ({{ $invoices->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Company/Supplier</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Paid</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $invoice->invoice_number }}</td>
                            <td class="px-6 py-4">{{ $invoice->company_supplier_name }}</td>
                            <td class="px-6 py-4">{{ $invoice->invoice_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">₹{{ number_format($invoice->total_amount, 2) }}</td>
                            <td class="px-6 py-4 text-green-600">₹{{ number_format($invoice->amount_paid, 2) }}</td>
                            <td class="px-6 py-4 text-red-600 font-semibold">₹{{ number_format($invoice->remaining_balance, 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Unpaid' => 'bg-red-100 text-red-800',
                                        'Partial' => 'bg-yellow-100 text-yellow-800',
                                        'Paid' => 'bg-green-100 text-green-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$invoice->payment_status] ?? 'bg-gray-100' }}">
                                    {{ $invoice->payment_status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p>No invoices found for the selected period</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection





































