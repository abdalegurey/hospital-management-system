@extends('layouts.pdf')

@section('title', 'Finance Dashboard Report')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #1f2937; padding-bottom: 10px; }
    .header h1 { font-size: 18px; margin: 0 0 4px; color: #111827; }
    .header p { margin: 2px 0; color: #4b5563; font-size: 10px; }
    .filters { margin-bottom: 12px; padding: 8px 10px; background: #f3f4f6; border: 1px solid #d1d5db; font-size: 9px; }
    .filters strong { color: #374151; }
    .summary-grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .summary-grid td { width: 33.33%; vertical-align: top; padding: 8px; border: 1px solid #d1d5db; }
    .summary-label { font-size: 8px; text-transform: uppercase; color: #6b7280; font-weight: bold; margin-bottom: 4px; }
    .summary-value { font-size: 16px; font-weight: bold; }
    .summary-value.revenue { color: #047857; }
    .summary-value.expense { color: #b91c1c; }
    .summary-value.profit { color: #047857; }
    .summary-value.loss { color: #b91c1c; }
    .summary-sub { font-size: 8px; color: #6b7280; margin-top: 4px; }
    h2 { font-size: 12px; margin: 14px 0 6px; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
    table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
    table.data th { background: #e5e7eb; font-size: 8px; text-transform: uppercase; }
    table.data td.amount { text-align: right; font-weight: bold; white-space: nowrap; }
    table.data tfoot td { font-weight: bold; background: #f9fafb; }
    .empty { text-align: center; padding: 12px; color: #6b7280; font-style: italic; }
    .note { font-size: 8px; color: #6b7280; margin-top: 10px; }
</style>
@endsection

@section('content')
@php
    $unpaidRevenue = max(0, ($stats['total_revenue'] ?? 0) - ($cashCollected ?? 0));
    $margin = ($stats['total_revenue'] ?? 0) > 0
        ? round((($stats['profit'] ?? 0) / $stats['total_revenue']) * 100, 1)
        : 0;
    $operatingExpenses = ($stats['total_expenses'] ?? 0) - ($stats['salary_payments'] ?? 0);
@endphp

<div class="header">
    <h1>Finance Dashboard Report</h1>
    <p>Hospital Management System</p>
    <p>{{ $revenuePeriodLabel }}</p>
    <p>Generated {{ now()->format('M d, Y h:i A') }}</p>
</div>

<div class="filters">
    <strong>Applied filters:</strong>
    @foreach($filterSummary as $label => $value)
        {{ $label }}: {{ $value }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
</div>

<table class="summary-grid">
    <tr>
        <td>
            <div class="summary-label">Total Revenue (Accrual)</div>
            <div class="summary-value revenue">${{ number_format($stats['total_revenue'], 2) }}</div>
            <div class="summary-sub">
                Cash collected: ${{ number_format($cashCollected, 2) }}<br>
                Unpaid / on-account: ${{ number_format($unpaidRevenue, 2) }}
            </div>
        </td>
        <td>
            <div class="summary-label">Total Expenses</div>
            <div class="summary-value expense">${{ number_format($stats['total_expenses'], 2) }}</div>
            <div class="summary-sub">
                Operating: ${{ number_format($operatingExpenses, 2) }}<br>
                Salaries: ${{ number_format($stats['salary_payments'], 2) }}
            </div>
        </td>
        <td>
            <div class="summary-label">Net Profit</div>
            <div class="summary-value {{ $stats['profit'] >= 0 ? 'profit' : 'loss' }}">${{ number_format($stats['profit'], 2) }}</div>
            <div class="summary-sub">
                Margin: {{ number_format($margin, 1) }}%<br>
                Pending approvals: {{ $stats['pending_approvals'] }}
            </div>
        </td>
    </tr>
</table>

<h2>Revenue by Service — {{ $revenuePeriodLabel }}</h2>
@if($revenueStreams->isNotEmpty())
<table class="data">
    <thead>
        <tr>
            <th>Service</th>
            <th style="text-align:right">Amount</th>
            <th style="text-align:right">Share</th>
        </tr>
    </thead>
    <tbody>
        @foreach($revenueStreams as $stream)
        <tr>
            <td>{{ $stream['label'] }}</td>
            <td class="amount">${{ number_format($stream['amount'], 2) }}</td>
            <td class="amount">{{ number_format($stream['percentage'], 1) }}%</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>Total Revenue</td>
            <td class="amount">${{ number_format($stats['total_revenue'], 2) }}</td>
            <td class="amount">100%</td>
        </tr>
    </tfoot>
</table>
@else
<div class="empty">No revenue recorded for this period.</div>
@endif

<h2>Monthly Revenue vs Expense (Last 12 Months)</h2>
<table class="data">
    <thead>
        <tr>
            <th>Month</th>
            <th style="text-align:right">Revenue</th>
            <th style="text-align:right">Expenses</th>
            <th style="text-align:right">Net</th>
        </tr>
    </thead>
    <tbody>
        @foreach($monthlyData as $row)
        <tr>
            <td>{{ $row['month'] }}</td>
            <td class="amount">${{ number_format($row['revenue'], 2) }}</td>
            <td class="amount">${{ number_format($row['expense'], 2) }}</td>
            <td class="amount">${{ number_format($row['revenue'] - $row['expense'], 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<h2>Expense Breakdown — {{ $revenuePeriodLabel }}</h2>
@if($expenseBreakdown->isNotEmpty())
<table class="data">
    <thead>
        <tr>
            <th>Expense Type</th>
            <th style="text-align:right">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($expenseBreakdown as $type => $amount)
        <tr>
            <td>{{ str_replace('_', ' ', ucfirst($type)) }}</td>
            <td class="amount">${{ number_format($amount, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>Total Approved Expenses</td>
            <td class="amount">${{ number_format($expenseBreakdown->sum(), 2) }}</td>
        </tr>
    </tfoot>
</table>
@else
<div class="empty">No approved expenses in this period.</div>
@endif

<h2>Active Staff by Role</h2>
@if($staffByRole->isNotEmpty())
<table class="data">
    <thead>
        <tr>
            <th>Role</th>
            <th style="text-align:right">Count</th>
        </tr>
    </thead>
    <tbody>
        @foreach($staffByRole as $role => $count)
        <tr>
            <td>{{ str_replace('_', ' ', $role) }}</td>
            <td class="amount">{{ $count }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>Total Active Staff</td>
            <td class="amount">{{ $stats['active_staff_count'] }}</td>
        </tr>
    </tfoot>
</table>
@else
<div class="empty">No active staff records.</div>
@endif

<p class="note">
    Revenue is accrual basis (paid + unpaid services) and matches the Accounting Income Statement for the same period.
    Cash collected reflects payments received in the selected date range.
</p>
@endsection
