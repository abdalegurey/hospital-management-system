@extends('layouts.pdf')

@section('title', 'Radiology Statistics Report')

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 11px;
        color: #333;
        line-height: 1.4;
        margin: 0;
        padding: 0;
    }

    /* Header */
    .header {
        text-align: center;
        margin-bottom: 15px;
        border-bottom: 2px solid #1F2937;
        padding-bottom: 8px;
    }
    .header h1 {
        margin: 0;
        font-size: 16px;
        color: #1F2937;
    }
    .header p {
        margin: 2px 0;
        font-size: 9.5px;
        color: #6B7280;
    }

    /* Sections */
    .info-section {
        margin-bottom: 14px;
    }
    .info-section h2 {
        font-size: 13px;
        color: #111827;
        border-bottom: 1px solid #D1D5DB;
        padding-bottom: 3px;
        margin-bottom: 8px;
    }

    /* Stats */
    .stat-box {
        display: inline-block;
        width: 48%;
        margin: 1%;
        padding: 8px;
        background-color: #F9FAFB;
        border-left: 3px solid #2563EB;
        vertical-align: top;
    }
    .stat-box h3 {
        margin: 0 0 4px 0;
        font-size: 10px;
        color: #374151;
        font-weight: bold;
    }
    .stat-box .value {
        font-size: 18px;
        font-weight: bold;
        color: #111827;
    }

    .stat-box.full {
        width: 98%;
    }

    /* Tables */
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5px;
    }
    table th {
        background-color: #1F2937;
        color: #fff;
        padding: 6px;
        text-align: left;
        font-size: 9.5px;
    }
    table td {
        padding: 5px;
        border-bottom: 1px solid #E5E7EB;
    }
    table tr:nth-child(even) {
        background-color: #F9FAFB;
    }
    tfoot td {
        background-color: #E5E7EB;
        font-weight: bold;
    }

    /* Footer */
    .footer {
        position: fixed;
        bottom: 0;
        width: 100%;
        text-align: center;
        font-size: 8.5px;
        color: #9CA3AF;
        border-top: 1px solid #E5E7EB;
        padding-top: 4px;
    }
</style>
@endsection

@section('content')

{{-- Header --}}
<div class="header">
    <h1>Radiology Statistics Report</h1>
    <p>Hospital Management System</p>
    <p>
        Period: {{ $filterStartDate->format('M d, Y') }}
        – {{ $filterEndDate->format('M d, Y') }}
    </p>
    <p>Generated on: {{ now()->format('M d, Y h:i A') }}</p>
    @if($user->role === 'Radiologist')
        <p>Radiologist: {{ $user->name }}</p>
    @endif
</div>

{{-- Summary --}}
<div class="info-section">
    <h2>Summary Statistics</h2>

    <div class="stat-box">
        <h3>Total Requests</h3>
        <div class="value">{{ $totalRequests }}</div>
    </div>

    <div class="stat-box">
        <h3>Completed Requests</h3>
        <div class="value">{{ $completedRequests }}</div>
    </div>

    <div class="stat-box">
        <h3>Total Results</h3>
        <div class="value">{{ $totalResults }}</div>
    </div>

    <div class="stat-box">
        <h3>Final Results</h3>
        <div class="value">{{ $finalResults }}</div>
    </div>

    <div class="stat-box full">
        <h3>Total Revenue</h3>
        <div class="value">${{ number_format($totalRevenue, 2) }}</div>
    </div>
</div>

{{-- Monthly Breakdown --}}
<div class="info-section">
    <h2>Monthly Breakdown</h2>

    <table>
        <thead>
            <tr>
                <th>Month</th>
                <th style="text-align:center;">Requests</th>
                <th style="text-align:center;">Results</th>
                <th style="text-align:right;">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyBreakdown as $month)
            <tr>
                <td>{{ $month['month'] }}</td>
                <td style="text-align:center;">{{ $month['requests'] }}</td>
                <td style="text-align:center;">{{ $month['results'] }}</td>
                <td style="text-align:right;">
                    ${{ number_format($month['revenue'], 2) }}
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>Total</td>
                <td style="text-align:center;">
                    {{ collect($monthlyBreakdown)->sum('requests') }}
                </td>
                <td style="text-align:center;">
                    {{ collect($monthlyBreakdown)->sum('results') }}
                </td>
                <td style="text-align:right;">
                    ${{ number_format(collect($monthlyBreakdown)->sum('revenue'), 2) }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>

@endsection

@section('footer')
<div class="footer">
    This report was generated automatically by the Hospital Management System.<br>
    No signature is required.
</div>
@endsection
