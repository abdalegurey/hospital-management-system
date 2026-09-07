@extends('layouts.pdf')

@section('title', 'Account Transfers Report')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #333; padding-bottom: 10px; }
    .header h1 { font-size: 18px; margin: 0 0 4px; }
    .header p { margin: 2px 0; color: #555; font-size: 10px; }
    .filters { margin-bottom: 12px; padding: 8px 10px; background: #f3f4f6; border: 1px solid #d1d5db; }
    .filters strong { color: #374151; }
    .summary { margin-bottom: 10px; font-size: 10px; color: #374151; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 4px; text-align: left; vertical-align: top; }
    th { background: #e5e7eb; font-weight: bold; font-size: 8px; text-transform: uppercase; }
    td.amount { text-align: right; font-weight: bold; color: #1d4ed8; white-space: nowrap; }
    td.center { text-align: center; }
    .status-completed { color: #065f46; font-weight: bold; }
    .status-pending { color: #92400e; font-weight: bold; }
    .status-cancelled { color: #991b1b; font-weight: bold; }
    tfoot td { font-weight: bold; background: #f9fafb; }
    .empty { text-align: center; padding: 24px; color: #6b7280; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Account Transfers Report</h1>
    <p>Hospital Management System</p>
    <p>Generated {{ now()->format('M d, Y h:i A') }}</p>
</div>

<div class="filters">
    <strong>Filters:</strong>
    @foreach($filterSummary as $label => $value)
        {{ $label }}: {{ $value }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
    &nbsp;|&nbsp; Records: {{ $transfers->count() }}
</div>

<div class="summary">
  Total transfer amount: <strong>${{ number_format($totalAmount, 2) }}</strong>
  &nbsp;|&nbsp;
  Completed amount: <strong>${{ number_format($completedAmount, 2) }}</strong>
</div>

@if($transfers->isEmpty())
    <div class="empty">No transfers match the selected filters.</div>
@else
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Transfer #</th>
            <th>From Account</th>
            <th>To Account</th>
            <th>Amount</th>
            <th>Date</th>
            <th>Status</th>
            <th>Journal Entry</th>
            <th>Reason</th>
            <th>Transferred By</th>
        </tr>
    </thead>
    <tbody>
        @foreach($transfers as $index => $transfer)
        <tr>
            <td class="center">{{ $index + 1 }}</td>
            <td>{{ $transfer->transfer_number }}</td>
            <td>{{ $transfer->fromAccount->account_name ?? 'N/A' }}</td>
            <td>{{ $transfer->toAccount->account_name ?? 'N/A' }}</td>
            <td class="amount">${{ number_format((float) $transfer->amount, 2) }}</td>
            <td>{{ $transfer->transfer_date?->format('M d, Y H:i') ?? '—' }}</td>
            <td class="status-{{ $transfer->status }}">{{ ucfirst($transfer->status) }}</td>
            <td>
                @if($transfer->journalEntry)
                    {{ $transfer->journalEntry->entry_number }}
                    @if($transfer->journalEntry->status !== 'posted')
                        (Draft)
                    @endif
                @else
                    —
                @endif
            </td>
            <td>{{ $transfer->reason }}</td>
            <td>{{ $transfer->transferredBy->name ?? 'N/A' }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right;">Totals</td>
            <td class="amount">${{ number_format($totalAmount, 2) }}</td>
            <td colspan="5">{{ $transfers->count() }} transfer(s)</td>
        </tr>
    </tfoot>
</table>
@endif
@endsection
