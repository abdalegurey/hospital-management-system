@extends('layouts.pdf')

@section('title', 'Cash Flow Statement - ' . \Carbon\Carbon::parse($cashFlow['start_date'])->format('F d, Y') . ' to ' . \Carbon\Carbon::parse($cashFlow['end_date'])->format('F d, Y'))

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 11px;
        color: #333;
    }
    .header {
        text-align: center;
        border-bottom: 3px solid #4F46E5;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }
    .header h1 {
        margin: 0;
        font-size: 20px;
        font-weight: bold;
        color: #4F46E5;
    }
    .header .subtitle {
        font-size: 12px;
        color: #666;
        margin-top: 5px;
    }
    .section {
        margin-bottom: 20px;
        page-break-inside: avoid;
    }
    .section-title {
        font-size: 14px;
        font-weight: bold;
        color: #4F46E5;
        border-bottom: 2px solid #4F46E5;
        padding-bottom: 5px;
        margin-bottom: 10px;
    }
    .item-row {
        display: flex;
        justify-content: space-between;
        padding: 5px 0;
        border-bottom: 1px solid #e5e7eb;
    }
    .item-label {
        flex: 1;
        padding-left: 20px;
    }
    .item-value {
        text-align: right;
        font-weight: normal;
        font-family: 'Courier New', monospace;
    }
    .total-row {
        font-weight: bold;
        background-color: #f3f4f6;
        padding: 8px 0;
        border-top: 2px solid #4F46E5;
        border-bottom: 2px solid #4F46E5;
    }
    .positive {
        color: #059669;
    }
    .negative {
        color: #dc2626;
    }
    .footer {
        margin-top: 30px;
        padding-top: 15px;
        border-top: 2px solid #e5e7eb;
        font-size: 10px;
        color: #666;
    }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Cash Flow Statement</h1>
    <div class="subtitle">
        Period: {{ \Carbon\Carbon::parse($cashFlow['start_date'])->format('M d, Y') }} 
        to {{ \Carbon\Carbon::parse($cashFlow['end_date'])->format('M d, Y') }}
    </div>
    <div class="subtitle">
        Generated: {{ now()->format('M d, Y h:i A') }} | Prepared by: {{ auth()->user()->name ?? 'System' }}
    </div>
</div>

<!-- Beginning Cash Balance -->
<div class="section">
    <div class="item-row">
        <div class="item-label"><strong>Cash and cash equivalents, beginning of period</strong></div>
        <div class="item-value">{{ number_format($cashFlow['beginning_cash'], 2) }}</div>
    </div>
</div>

<!-- Net Increase in Cash -->
<div class="section">
    <div class="item-row total-row">
        <div class="item-label"><strong>Net increase in cash and cash equivalents</strong></div>
        <div class="item-value {{ ($cashFlow['net_increase_in_cash'] ?? $cashFlow['net_change_in_cash'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
            {{ ($cashFlow['net_increase_in_cash'] ?? $cashFlow['net_change_in_cash'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cashFlow['net_increase_in_cash'] ?? $cashFlow['net_change_in_cash'] ?? 0, 2) }}
        </div>
    </div>
</div>

<!-- Operating Activities -->
<div class="section">
    <div class="section-title">Cash flows from operating activities</div>
    @if(isset($cashFlow['operating_activities']['advance_payments_received']))
        <div class="item-row">
            <div class="item-label">Advance Payments received from customers</div>
            <div class="item-value">{{ number_format($cashFlow['operating_activities']['advance_payments_received'], 2) }}</div>
        </div>
        <div class="item-row">
            <div class="item-label">Cash received from operating activities</div>
            <div class="item-value">{{ number_format($cashFlow['operating_activities']['cash_received_from_operations'], 2) }}</div>
        </div>
        <div class="item-row">
            <div class="item-label">Advance payments made to suppliers</div>
            <div class="item-value">{{ number_format($cashFlow['operating_activities']['advance_payments_to_suppliers'], 2) }}</div>
        </div>
        <div class="item-row">
            <div class="item-label">Cash paid for operating activities</div>
            <div class="item-value">{{ number_format($cashFlow['operating_activities']['cash_paid_for_operations'], 2) }}</div>
        </div>
    @elseif(isset($cashFlow['operating_activities']['breakdown']))
        @foreach($cashFlow['operating_activities']['breakdown'] as $key => $value)
        <div class="item-row">
            <div class="item-label">{{ ucwords(str_replace('_', ' ', $key)) }}</div>
            <div class="item-value">{{ number_format($value, 2) }}</div>
        </div>
        @endforeach
    @endif
    <div class="item-row total-row">
        <div class="item-label"><strong>Net cash from operating activities</strong></div>
        <div class="item-value"><strong>{{ number_format($cashFlow['operating_activities']['net'] ?? 0, 2) }}</strong></div>
    </div>
</div>

<!-- Investing & Extraordinary Activities -->
<div class="section">
    <div class="section-title">Cash flows from investing & extraordinary activities</div>
    @if(isset($cashFlow['investing_activities']['cash_in']))
        <div class="item-row">
            <div class="item-label">Cash in</div>
            <div class="item-value">{{ number_format($cashFlow['investing_activities']['cash_in'], 2) }}</div>
        </div>
        <div class="item-row">
            <div class="item-label">Cash out</div>
            <div class="item-value">{{ number_format($cashFlow['investing_activities']['cash_out'], 2) }}</div>
        </div>
    @elseif(isset($cashFlow['investing_activities']['breakdown']))
        @foreach($cashFlow['investing_activities']['breakdown'] as $key => $value)
        <div class="item-row">
            <div class="item-label">{{ ucwords(str_replace('_', ' ', $key)) }}</div>
            <div class="item-value">{{ number_format($value, 2) }}</div>
        </div>
        @endforeach
    @endif
    <div class="item-row total-row">
        <div class="item-label"><strong>Net cash from investing activities</strong></div>
        <div class="item-value"><strong>{{ number_format($cashFlow['investing_activities']['net'] ?? 0, 2) }}</strong></div>
    </div>
</div>

<!-- Financing Activities -->
<div class="section">
    <div class="section-title">Cash flows from financing activities</div>
    @if(isset($cashFlow['financing_activities']['cash_in']))
        <div class="item-row">
            <div class="item-label">Cash in</div>
            <div class="item-value">{{ number_format($cashFlow['financing_activities']['cash_in'], 2) }}</div>
        </div>
        <div class="item-row">
            <div class="item-label">Cash out</div>
            <div class="item-value">{{ number_format($cashFlow['financing_activities']['cash_out'], 2) }}</div>
        </div>
    @elseif(isset($cashFlow['financing_activities']['breakdown']))
        @foreach($cashFlow['financing_activities']['breakdown'] as $key => $value)
        <div class="item-row">
            <div class="item-label">{{ ucwords(str_replace('_', ' ', $key)) }}</div>
            <div class="item-value">{{ number_format($value, 2) }}</div>
        </div>
        @endforeach
    @endif
    <div class="item-row total-row">
        <div class="item-label"><strong>Net cash from financing activities</strong></div>
        <div class="item-value"><strong>{{ number_format($cashFlow['financing_activities']['net'] ?? 0, 2) }}</strong></div>
    </div>
</div>

@if(isset($cashFlow['unclassified_activities']))
<!-- Unclassified Activities -->
<div class="section">
    <div class="section-title">Cash flows from unclassified activities</div>
    <div class="item-row">
        <div class="item-label">Cash in</div>
        <div class="item-value">{{ number_format($cashFlow['unclassified_activities']['cash_in'] ?? 0, 2) }}</div>
    </div>
    <div class="item-row">
        <div class="item-label">Cash out</div>
        <div class="item-value">{{ number_format($cashFlow['unclassified_activities']['cash_out'] ?? 0, 2) }}</div>
    </div>
    <div class="item-row total-row">
        <div class="item-label"><strong>Net cash from unclassified activities</strong></div>
        <div class="item-value"><strong>{{ number_format($cashFlow['unclassified_activities']['net'] ?? 0, 2) }}</strong></div>
    </div>
</div>
@endif

<!-- Closing Cash Balance -->
<div class="section">
    <div class="item-row total-row">
        <div class="item-label"><strong>Cash and cash equivalents, closing balance</strong></div>
        <div class="item-value"><strong>{{ number_format($cashFlow['closing_cash'] ?? $cashFlow['ending_cash'] ?? 0, 2) }}</strong></div>
    </div>
</div>

<div class="footer">
    <p><strong>Note:</strong> This statement shows the movement of cash and cash equivalents for the specified period.</p>
    <p>Beginning balance: {{ number_format($cashFlow['beginning_cash'], 2) }} | 
       Net increase: {{ number_format($cashFlow['net_increase_in_cash'] ?? $cashFlow['net_change_in_cash'] ?? 0, 2) }} | 
       Closing balance: {{ number_format($cashFlow['closing_cash'] ?? $cashFlow['ending_cash'] ?? 0, 2) }}</p>
    @if(isset($cashFlow['actual_closing_cash']) && abs(($cashFlow['closing_cash'] ?? $cashFlow['ending_cash'] ?? 0) - $cashFlow['actual_closing_cash']) > 0.01)
    <p style="color: #dc2626;"><strong>Reconciliation Note:</strong> Calculated closing balance ({{ number_format($cashFlow['closing_cash'] ?? $cashFlow['ending_cash'] ?? 0, 2) }}) differs from actual account balances ({{ number_format($cashFlow['actual_closing_cash'], 2) }}) by {{ number_format(abs(($cashFlow['closing_cash'] ?? $cashFlow['ending_cash'] ?? 0) - $cashFlow['actual_closing_cash']), 2) }}.</p>
    @elseif(isset($cashFlow['reconciliation_difference']) && $cashFlow['reconciliation_difference'] > 0.01)
    <p style="color: #dc2626;"><strong>Reconciliation Note:</strong> Reconciliation difference: {{ number_format($cashFlow['reconciliation_difference'], 2) }}.</p>
    @endif
</div>
@endsection

