@if(!empty($manualJournalInvoices) && $manualJournalInvoices->count() > 0)
<div class="bg-amber-50 border border-amber-200 rounded-lg shadow mb-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-amber-200 bg-amber-100/80">
        <h2 class="text-lg font-bold text-amber-900">
            <i class="fas fa-book mr-2"></i>Manual Journal Entry Invoices
        </h2>
        <p class="text-sm text-amber-800 mt-1">
            On-account sales posted via Accounting → Journal Entry (not linked to a service record below).
        </p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-amber-200">
            <thead class="bg-amber-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase">Journal #</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase">Patient</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase">Income Account</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-amber-900 uppercase">Total</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-amber-900 uppercase">Paid</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-amber-900 uppercase">Balance</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-amber-900 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase">Date</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-amber-900 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-amber-100">
                @foreach($manualJournalInvoices as $invoice)
                @php
                    $entry = $invoice['model'] ?? null;
                    $status = $invoice['payment_status'] ?? 'Unpaid';
                    $statusClass = match($status) {
                        'Paid' => 'bg-green-100 text-green-800',
                        'Partial' => 'bg-yellow-100 text-yellow-800',
                        default => 'bg-red-100 text-red-800',
                    };
                    $date = $invoice['date'] ?? null;
                    $dateLabel = $date instanceof \Carbon\CarbonInterface
                        ? $date->format('M d, Y')
                        : ($date ? \Carbon\Carbon::parse($date)->format('M d, Y') : '—');
                    $balance = (float) ($invoice['balance'] ?? 0);
                    $role = strtolower(trim(auth()->user()->role ?? ''));
                    $canPayManualJe = in_array($role, ['receptionist', 'admin', 'receptionalist'], true);
                @endphp
                <tr class="hover:bg-amber-50/50">
                    <td class="px-4 py-3 text-sm font-mono font-semibold text-indigo-700">
                        {{ $invoice['reference_id'] ?? '—' }}
                    </td>
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">
                        {{ $invoice['patient_name'] ?? 'N/A' }}
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700">
                        {{ $invoice['service_label'] ?? ($invoice['service_type'] ?? 'Journal Entry') }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right font-semibold">
                        ${{ number_format((float) ($invoice['total_amount'] ?? 0), 2) }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-green-700">
                        ${{ number_format((float) ($invoice['paid_amount'] ?? 0), 2) }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right font-bold text-red-600">
                        ${{ number_format((float) ($invoice['balance'] ?? 0), 2) }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-1 rounded text-xs font-bold {{ $statusClass }}">{{ $status }}</span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">{{ $dateLabel }}</td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex flex-col items-center gap-1">
                            @if($entry)
                                <a href="{{ route('accounting.journal-entries.show', $entry) }}"
                                   target="_blank"
                                   class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-700 bg-red-50 border border-red-200 rounded hover:bg-red-100"
                                   title="View journal entry invoice">
                                    <i class="fas fa-file-invoice mr-1"></i> JE Invoice
                                </a>
                            @endif
                            @if($canPayManualJe && $balance > 0.009 && $entry)
                                <a href="{{ route('manual-journal-invoices.pay', ['journalEntry' => $entry->id, 'return' => $invoice['service_type'] ?? '']) }}"
                                   class="inline-flex items-center px-2 py-1 text-xs font-semibold text-white bg-green-600 border border-green-700 rounded hover:bg-green-700"
                                   title="Collect payment">
                                    <i class="fas fa-credit-card mr-1"></i> Pay
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-amber-50">
                <tr>
                    <td colspan="5" class="px-4 py-3 text-sm font-bold text-right text-amber-900">Total balance</td>
                    <td class="px-4 py-3 text-sm font-bold text-right text-red-700">
                        ${{ number_format($manualJournalInvoices->sum('balance'), 2) }}
                    </td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif
