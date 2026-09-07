@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🚑 Emergency Billing</h1>
                <p class="text-gray-600 mt-1">Manage emergency service billings and payments</p>
            </div>
            <div>
                <a href="{{ route('emergency-billings.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Create Emergency Billing
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('emergency-billings.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search Patient</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" placeholder="Patient name...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') === 'Unpaid')>Unpaid</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <div class="flex-1 mr-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                        <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <!-- Emergency Billings Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Services</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Subtotal</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($billings as $billing)
                        @php
                            $statusBadge = match($billing->payment_status) {
                                'Paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                'Partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                            };
                            $servicesSummary = $billing->services->pluck('service_name')->join(', ');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold">
                                    {{ $billing->patient->first_name }} {{ $billing->patient->last_name }}
                                </div>
                                <div class="text-sm text-gray-500">{{ $billing->patient->phone ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">{{ Str::limit($servicesSummary, 50) }}</div>
                                <div class="text-xs text-gray-500">{{ $billing->services->count() }} service(s)</div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-gray-900">${{ number_format($billing->subtotal, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-gray-900">${{ number_format($billing->discount ?? 0, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="font-semibold text-gray-900">${{ number_format($billing->total_amount, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-gray-900">${{ number_format($billing->amount_paid ?? 0, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="font-semibold {{ $billing->remaining_balance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                    ${{ number_format($billing->remaining_balance ?? 0, 2) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusBadge[0] }}">
                                    <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if(in_array($billing->payment_status, ['Paid', 'Partial']) && $billing->financialAccount)
                                    <div class="font-medium text-gray-900">{{ $billing->financialAccount->account_name }}</div>
                                    @if($billing->financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $billing->financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $billing])
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">{{ $billing->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $billing->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="flex justify-center space-x-2">
                                        @if(in_array($billing->payment_status, ['Unpaid', 'Partial']) && in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                                        <a href="{{ route('emergency-billings.show', $billing) }}" 
                                           class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 font-semibold text-sm whitespace-nowrap"
                                           title="Collect Payment">
                                            <i class="fas fa-money-bill-wave mr-1"></i>Collect Payment
                                        </a>
                                        @else
                                        <a href="{{ route('emergency-billings.show', $billing) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @endif
                                        @can('update', $billing)
                                        <a href="{{ route('emergency-billings.edit', $billing) }}" class="text-yellow-600 hover:text-yellow-800" title="Edit Payment">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @endcan
                                        <a href="{{ route('emergency-billings.pdf', $billing) }}" class="text-purple-600 hover:text-purple-800" title="Download PDF">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="{{ route('emergency-billings.print', $billing) }}" class="text-green-600 hover:text-green-800" title="Print" target="_blank">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        @can('delete', $billing)
                                        <form action="{{ route('emergency-billings.destroy', $billing) }}" 
                                              method="POST" 
                                              class="inline-block"
                                              onsubmit="return confirm('⚠️ DELETE CONFIRMATION\n\nAre you sure you want to delete Emergency Billing #{{ $billing->id }}?\n\n✗ This will permanently remove:\n  • Patient: {{ $billing->patient->first_name }} {{ $billing->patient->last_name }}\n  • All emergency services\n  • Payment records\n  • Financial transactions will be reversed\n\n❗ This action CANNOT be undone!\n\nClick OK to confirm deletion.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="text-red-600 hover:text-red-800" 
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="px-6 py-4 text-center text-gray-500">
                                No emergency billings found. <a href="{{ route('emergency-billings.create') }}" class="text-blue-600 hover:underline">Create one</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                {{ $billings->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

