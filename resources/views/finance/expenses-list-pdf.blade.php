@extends('layouts.pdf')

@section('title', 'Expenses Report')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 16px; border-bottom: 2px solid #333; padding-bottom: 12px; }
    .header h1 { font-size: 18px; margin: 0 0 4px; }
    .header p { margin: 2px 0; color: #555; font-size: 10px; }
    .filters { margin-bottom: 12px; padding: 8px 10px; background: #f3f4f6; border: 1px solid #d1d5db; }
    .filters strong { color: #374151; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 5px; text-align: left; vertical-align: top; }
    th { background: #e5e7eb; font-weight: bold; font-size: 9px; text-transform: uppercase; }
    td.amount { text-align: right; font-weight: bold; color: #b91c1c; white-space: nowrap; }
    td.center { text-align: center; }
    .status-pending { color: #92400e; }
    .status-approved { color: #065f46; }
    .status-rejected { color: #991b1b; }
    tfoot td { font-weight: bold; background: #f9fafb; }
    .empty { text-align: center; padding: 24px; color: #6b7280; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Expenses Report</h1>
    <p>Hospital Management System</p>
    <p>Generated {{ now()->format('M d, Y h:i A') }}</p>
</div>

<div class="filters">
    <strong>Filters:</strong>
    @foreach($filterSummary as $label => $value)
        {{ $label }}: {{ $value }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
    &nbsp;|&nbsp; Records: {{ $expenses->count() }}
</div>

@if($expenses->isEmpty())
    <div class="empty">No expenses match the selected filters.</div>
@else
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Date</th>
            <th>Description</th>
            <th>Account</th>
            <th>Type</th>
            <th>Employee</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Journal</th>
            <th>Created By</th>
            <th>Approved By</th>
        </tr>
    </thead>
    <tbody>
        @foreach($expenses as $index => $expense)
        <tr>
            <td class="center">{{ $index + 1 }}</td>
            <td>{{ $expense->expense_date?->format('Y-m-d') ?? '—' }}</td>
            <td>{{ $expense->description }}</td>
            <td>{{ $expense->financialAccount->account_name ?? 'N/A' }}</td>
            <td>
                {{ $expense->expenseType->expense_name ?? ($expense->expense_type_label ?? 'N/A') }}
            </td>
            <td>
                @if($expense->employee)
                    {{ $expense->employee->name ?? 'N/A' }}
                @else
                    —
                @endif
            </td>
            <td class="amount">${{ number_format((float) $expense->amount, 2) }}</td>
            <td class="status-{{ $expense->status }}">{{ ucfirst($expense->status) }}</td>
            <td>{{ $expense->journalEntry->entry_number ?? '—' }}</td>
            <td>{{ $expense->createdBy->name ?? 'N/A' }}</td>
            <td>{{ $expense->approvedBy->name ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="6" style="text-align: right;">Total</td>
            <td class="amount">${{ number_format($totalAmount, 2) }}</td>
            <td colspan="4"></td>
        </tr>
    </tfoot>
</table>
@endif
@endsection

@section('footer')
    <p>Hospital Management System | Expenses Report</p>
@endsection
