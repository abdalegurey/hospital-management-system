@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Transplant Service Records</h1>
                <p class="text-sm text-gray-500">Service records created for transplant patients.</p>
            </div>
            @php
                $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
                $canSeeMoney = in_array($normalizedRole, ['receptionist', 'admin'], true);
                $canCreate = in_array($normalizedRole, ['transplant_hear_doctor', 'receptionist', 'admin'], true);
                $summary = $summary ?? ['total' => 0, 'paid' => 0, 'partial' => 0, 'unpaid' => 0, 'cancelled' => 0, 'total_collected' => 0];
                $filters = $filters ?? [];
            @endphp

            @if($canCreate)
                <a href="{{ route('transplant-service-records.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>New Record
                </a>
            @endif
        </div>

        <!-- Filters -->
        <div class="bg-white shadow rounded-xl p-4 mb-4">
            <form method="GET" action="{{ route('transplant-service-records.index') }}"
                  class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? request('date_from') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? request('date_to') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Patient (Name/Phone)</label>
                    <input type="text" name="patient" value="{{ $filters['patient'] ?? request('patient') }}"
                           placeholder="e.g. Ahmed / 090..."
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Service Name</label>
                    <input type="text" name="service" value="{{ $filters['service'] ?? request('service') }}"
                           placeholder="e.g. PRP"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        @php $ps = $filters['payment_status'] ?? request('payment_status'); @endphp
                        <option value="" @selected(empty($ps))>All</option>
                        <option value="Unpaid,Partial" @selected($ps === 'Unpaid,Partial')>Unpaid & Partial</option>
                        <option value="Paid" @selected($ps === 'Paid')>Paid</option>
                        <option value="Partial" @selected($ps === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected($ps === 'Unpaid')>Unpaid</option>
                        <option value="Cancelled" @selected($ps === 'Cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                        Filter
                    </button>
                    <a href="{{ route('transplant-service-records.index') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Boxes -->
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3 mb-4">
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Results</div>
                <div class="text-2xl font-bold text-gray-900">{{ $summary['total'] ?? 0 }}</div>
                <div class="text-xs text-gray-500 mt-1">Filtered</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Paid</div>
                <div class="text-2xl font-bold text-green-600">{{ $summary['paid'] ?? 0 }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Partial</div>
                <div class="text-2xl font-bold text-yellow-600">{{ $summary['partial'] ?? 0 }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Unpaid</div>
                <div class="text-2xl font-bold text-red-600">{{ $summary['unpaid'] ?? 0 }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Cancelled</div>
                <div class="text-2xl font-bold text-gray-600">{{ $summary['cancelled'] ?? 0 }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Collected</div>
                @if($canSeeMoney)
                    <div class="text-2xl font-bold text-emerald-700">${{ number_format((float)($summary['total_collected'] ?? 0), 2) }}</div>
                    <div class="text-xs text-gray-500 mt-1">Sum of Paid Amounts</div>
                @else
                    <div class="text-sm text-gray-400 mt-2">—</div>
                    <div class="text-xs text-gray-400">Hidden</div>
                @endif
            </div>
        </div>

        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <div class="bg-white shadow rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            @if($canSeeMoney)
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Services</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Financial Account</th>
                            @else
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Services</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Journal Entry</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($serviceRecords as $record)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $record->patient->first_name ?? '' }} {{ $record->patient->last_name ?? '' }}
                                    </div>
                                    <div class="text-xs text-gray-500">Record #{{ $record->id }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $record->transplantDoctor->name ?? '-' }}
                                </td>
                                @if($canSeeMoney)
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        @if($record->services && $record->services->count() > 0)
                                            <div class="flex flex-col gap-1">
                                                @foreach($record->services->take(2) as $service)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                                        {{ $service->service_name ?? 'N/A' }}
                                                    </span>
                                                @endforeach
                                                @if($record->services->count() > 2)
                                                    <span class="text-xs text-gray-500">
                                                        +{{ $record->services->count() - 2 }} more
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">No services</span>
                                        @endif
                                    </td>
                                    @php
                                        $st = (float)($record->subtotal ?? 0);
                                        $disc = (float)($record->discount ?? 0);
                                        $ttl = max(0, $st - $disc);
                                        $pd = (float)($record->amount_paid ?? 0);
                                        $bal = max(0, $ttl - $pd);
                                        $status = $record->payment_status ?? 'Unpaid';
                                        // If status is Cancelled, ensure totals are 0 for display
                                        if (strtolower(trim($status)) === 'cancelled') {
                                            $ttl = 0;
                                            $bal = 0;
                                        }
                                        // Data consistency check: if total is 0 and paid is 0, and status is "Paid", it's likely cancelled
                                        // This handles cases where the database has inconsistent data
                                        if (strtolower(trim($status)) === 'paid' && $ttl < 0.01 && $pd < 0.01) {
                                            // This record should be Cancelled, not Paid
                                            $status = 'Cancelled';
                                            $ttl = 0;
                                            $bal = 0;
                                        }
                                    @endphp
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        ${{ number_format($ttl, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        ${{ number_format($pd, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        ${{ number_format($bal, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                                            {{ strtolower(trim($status)) === 'paid' ? 'bg-green-100 text-green-800' :
                                               (strtolower(trim($status)) === 'partial' ? 'bg-yellow-100 text-yellow-800' :
                                               (strtolower(trim($status)) === 'cancelled' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800')) }}">
                                            {{ $status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        @if(in_array($record->payment_status ?? 'Unpaid', ['Paid', 'Partial'], true) && $record->financialAccount)
                                            <div class="text-sm font-medium text-gray-900">
                                                {{ $record->financialAccount->account_name ?? '-' }}
                                            </div>
                                            @if($record->financialAccount->account_number)
                                                <div class="text-xs text-gray-500">
                                                    #{{ $record->financialAccount->account_number }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                @else
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        {{ $record->services?->count() ?? 0 }} service(s)
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ optional($record->created_at)->format('M d, Y H:i') ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $record])
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('transplant-service-records.show', $record) }}"
                                           class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                            View
                                        </a>
                                        @if($canSeeMoney)
                                            <a href="{{ route('transplant-service-records.edit', $record) }}"
                                               class="px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                                Edit
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canSeeMoney ? 10 : 6 }}" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No service records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $serviceRecords->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


