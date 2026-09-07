@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🏥 Hospital Payable Invoices</h1>
                <p class="text-gray-600 mt-1">Manage invoices the hospital owes to suppliers and service providers</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('payable-invoices.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i>Create Invoice
                </a>
                <a href="{{ route('payable-invoices.reports') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-chart-bar mr-2"></i>Reports
                </a>
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Liabilities</p>
                        <p class="text-2xl font-bold text-red-600">₹{{ number_format($summary['total_liabilities'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-red-500">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Unpaid Total</p>
                        <p class="text-2xl font-bold text-orange-600">₹{{ number_format($summary['unpaid_total'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-orange-500">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Partial Total</p>
                        <p class="text-2xl font-bold text-yellow-600">₹{{ number_format($summary['partial_total'], 2) }}</p>
                    </div>
                    <div class="text-3xl text-yellow-500">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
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
        </div>

        <!-- Quick Links -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="flex gap-2">
                @php
                    $currentStatus = request('payment_status');
                    $isArray = is_array($currentStatus);
                    $hasUnpaid = $isArray ? in_array('Unpaid', $currentStatus) : ($currentStatus == 'Unpaid');
                    $hasPartial = $isArray ? in_array('Partial', $currentStatus) : ($currentStatus == 'Partial');
                    $hasPaid = $isArray ? in_array('Paid', $currentStatus) : ($currentStatus == 'Paid');
                    $hasAll = !$currentStatus || (empty($currentStatus) && !$hasUnpaid && !$hasPartial && !$hasPaid);
                @endphp
                <a href="{{ route('payable-invoices.index') }}" class="px-4 py-2 rounded {{ $hasAll ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                    All
                </a>
                <a href="{{ route('payable-invoices.index', ['payment_status' => 'Unpaid']) }}" class="px-4 py-2 rounded {{ $hasUnpaid ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                    Unpaid
                </a>
                <a href="{{ route('payable-invoices.index', ['payment_status' => 'Partial']) }}" class="px-4 py-2 rounded {{ $hasPartial ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                    Partial
                </a>
                <a href="{{ route('payable-invoices.index', ['payment_status' => 'Paid']) }}" class="px-4 py-2 rounded {{ $hasPaid ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                    Paid
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('payable-invoices.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Company, Service..." class="w-full px-4 py-2 border border-gray-300 rounded-md">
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
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Company/Supplier</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Service</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Due Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Paid</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $invoice->invoice_number }}</td>
                            <td class="px-6 py-4">{{ $invoice->company_supplier_name }}</td>
                            <td class="px-6 py-4">{{ \Illuminate\Support\Str::limit($invoice->service_description, 30) }}</td>
                            <td class="px-6 py-4">
                                @if(isset($invoice->destination_account))
                                    <span class="text-blue-600 font-medium">{{ $invoice->destination_account->account_name }}</span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $invoice->invoice_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 {{ $invoice->due_date->isPast() && !$invoice->isFullyPaid() ? 'text-red-600 font-semibold' : '' }}">
                                {{ $invoice->due_date->format('M d, Y') }}
                            </td>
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
                            <td class="px-6 py-4">
                                @include('accounting.partials.journal-ref', ['model' => $invoice])
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('payable-invoices.show', $invoice) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if(!$invoice->isFullyPaid())
                                    <a href="{{ route('payable-invoices.payment', $invoice) }}" class="text-green-600 hover:text-green-800" title="Record Payment">
                                        <i class="fas fa-money-check-alt"></i>
                                    </a>
                                    @endif
                                    <a href="{{ route('payable-invoices.edit', $invoice) }}" class="text-yellow-600 hover:text-yellow-800" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p>No payable invoices found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

