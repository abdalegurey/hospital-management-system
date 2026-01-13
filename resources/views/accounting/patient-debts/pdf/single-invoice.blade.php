@extends('layouts.pdf')

@section('title', 'Invoice - ' . $debt['reference_id'])

@section('styles')
<style>
    @page {
        margin: 10mm;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 11px;
        line-height: 1.3;
        color: #333;
    }

    /* ===== HEADER ===== */
    .invoice-header {
        text-align: center;
        padding: 8px;
        background: #2563eb;
        color: #fff;
        margin-bottom: 10px;
        border-radius: 4px;
    }

    .invoice-header h1 {
        font-size: 16px;
        margin-bottom: 2px;
    }

    .invoice-header p {
        font-size: 10px;
    }

    /* ===== INFO ===== */
    .invoice-info {
        display: table;
        width: 100%;
        margin-bottom: 8px;
    }

    .invoice-info-left,
    .invoice-info-right {
        display: table-cell;
        width: 50%;
        vertical-align: top;
        font-size: 10px;
    }

    .invoice-info-right {
        text-align: right;
    }

    /* ===== PATIENT ===== */
    .patient-info {
        background: #f3f4f6;
        padding: 8px;
        margin-bottom: 8px;
        border-radius: 4px;
    }

    .patient-info h3 {
        font-size: 12px;
        margin-bottom: 4px;
    }

    .detail-row {
        display: table;
        width: 100%;
        margin-bottom: 3px;
    }

    .detail-label {
        display: table-cell;
        width: 40%;
        font-size: 9.5px;
        font-weight: bold;
        color: #555;
    }

    .detail-value {
        display: table-cell;
        width: 60%;
        font-size: 10px;
    }

    /* ===== AMOUNT ===== */
    .amount-summary {
        border: 1.5px solid #2563eb;
        padding: 8px;
        border-radius: 4px;
        margin: 8px 0;
    }

    .amount-row {
        display: table;
        width: 100%;
        margin-bottom: 4px;
    }

    .amount-label {
        display: table-cell;
        width: 70%;
        font-size: 10px;
        font-weight: bold;
    }

    .amount-value {
        display: table-cell;
        width: 30%;
        text-align: right;
        font-size: 10px;
        font-weight: bold;
    }

    .total-row {
        border-top: 1px solid #2563eb;
        padding-top: 4px;
        margin-top: 4px;
    }

    /* ===== STATUS ===== */
    .status-badge {
        padding: 3px 6px;
        border-radius: 3px;
        font-size: 9px;
        font-weight: bold;
        display: inline-block;
    }

    .status-unpaid { background: #fee2e2; color: #991b1b; }
    .status-partial { background: #fef3c7; color: #92400e; }

    /* ===== ALERT ===== */
    .alert-box {
        margin-top: 8px;
        padding: 8px;
        text-align: center;
        border-radius: 4px;
        font-size: 11px;
        font-weight: bold;
    }

    /* ===== SERVICES TABLE ===== */
    .services-table {
        width: 100%;
        border-collapse: collapse;
        margin: 12px 0;
        font-size: 10px;
    }

    .services-table th {
        background: #2563eb;
        color: white;
        padding: 8px 6px;
        text-align: left;
        font-weight: bold;
        font-size: 9.5px;
    }

    .services-table th.text-right {
        text-align: right;
    }

    .services-table td {
        padding: 6px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 9.5px;
    }

    .services-table tr:last-child td {
        border-bottom: none;
    }

    .services-table .text-right {
        text-align: right;
    }

    .services-table .text-bold {
        font-weight: bold;
    }

    .services-summary-row {
        background: #f3f4f6;
        font-weight: bold;
    }

    .services-total-row {
        background: #dbeafe;
        font-weight: bold;
        font-size: 10px;
    }
</style>
@endsection

@section('content')

<div class="invoice-header">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>{{ $debt['type'] }} Invoice</p>
</div>

<div class="invoice-info">
    <div class="invoice-info-left">
        <strong>Reference ID:</strong> {{ $debt['reference_id'] }}<br>
        <strong>Service:</strong> {{ $debt['service_type'] }}<br>
        <strong>Date:</strong> {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}
    </div>
    <div class="invoice-info-right">
        <strong>Status:</strong><br>
        @php
            $statusClass = $debt['payment_status'] === 'Unpaid' ? 'status-unpaid' : 'status-partial';
        @endphp
        <span class="status-badge {{ $statusClass }}">{{ strtoupper($debt['payment_status']) }}</span>
    </div>
</div>

<div class="patient-info">
    <h3>Patient Information</h3>
    <div class="detail-row">
        <div class="detail-label">Name:</div>
        <div class="detail-value">{{ $debt['patient_name'] }}</div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Patient ID:</div>
        <div class="detail-value">#{{ $debt['patient_id'] }}</div>
    </div>
</div>

@if(isset($emergencyBilling) && $emergencyBilling && $emergencyBilling->services->count() > 0)
<!-- Emergency Services Table -->
<div style="margin: 12px 0;">
    <h3 style="font-size: 12px; font-weight: bold; margin-bottom: 6px; color: #1f2937;">Emergency Services Rendered</h3>
    <table class="services-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Service Name</th>
                <th class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($emergencyBilling->services as $index => $service)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $service->service_name }}</td>
                <td class="text-right">₹{{ number_format($service->pivot->service_price ?? $service->price ?? 0, 2) }}</td>
            </tr>
            @endforeach
            <tr class="services-summary-row">
                <td colspan="2" class="text-bold">Subtotal</td>
                <td class="text-right text-bold">₹{{ number_format($emergencyBilling->subtotal ?? 0, 2) }}</td>
            </tr>
            @if(($emergencyBilling->discount ?? 0) > 0)
            <tr>
                <td colspan="2" class="text-bold" style="color: #dc2626;">Discount</td>
                <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($emergencyBilling->discount ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr class="services-total-row">
                <td colspan="2">Total Amount</td>
                <td class="text-right">₹{{ number_format($emergencyBilling->total_amount ?? 0, 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif

@if(isset($pharmacyInvoice) && $pharmacyInvoice)
@php 
    // Get items from items array or from sales relationship
    $items = $pharmacyInvoice->items ?? [];
    // If items is empty, try to get from sales
    if (empty($items) && $pharmacyInvoice->sales && $pharmacyInvoice->sales->count() > 0) {
        $items = $pharmacyInvoice->sales->map(function($sale) {
            return [
                'medicine_name' => $sale->medicine_name ?? 'N/A',
                'quantity' => $sale->quantity ?? 1,
                'unit_price' => $sale->unit_price ?? 0,
                'total' => $sale->total_amount ?? ($sale->unit_price ?? 0) * ($sale->quantity ?? 1),
            ];
        })->toArray();
    }
@endphp
@if(!empty($items) && count($items) > 0)
<!-- Pharmacy Medicines Table -->
<div style="margin: 12px 0;">
    <h3 style="font-size: 12px; font-weight: bold; margin-bottom: 6px; color: #1f2937;">Medicines/Items</h3>
    <table class="services-table">
        <thead>
            <tr>
                <th style="width: 8%;">#</th>
                <th style="width: 47%;">Medicine Name</th>
                <th style="width: 15%;" class="text-right">Qty</th>
                <th style="width: 15%;" class="text-right">Unit Price</th>
                <th style="width: 15%;" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item['medicine_name'] ?? $item['item_name'] ?? 'N/A' }}</td>
                <td class="text-right">{{ $item['quantity'] ?? 1 }}</td>
                <td class="text-right">₹{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                <td class="text-right">₹{{ number_format($item['total'] ?? ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1), 2) }}</td>
            </tr>
            @endforeach
            <tr class="services-summary-row">
                <td colspan="4" class="text-bold">Subtotal</td>
                <td class="text-right text-bold">₹{{ number_format($pharmacyInvoice->subtotal ?? 0, 2) }}</td>
            </tr>
            @if(($pharmacyInvoice->tax ?? 0) > 0)
            <tr>
                <td colspan="4" class="text-bold">Tax</td>
                <td class="text-right text-bold">₹{{ number_format($pharmacyInvoice->tax ?? 0, 2) }}</td>
            </tr>
            @endif
            @if(($pharmacyInvoice->discount ?? 0) > 0)
            <tr>
                <td colspan="4" class="text-bold" style="color: #dc2626;">Discount</td>
                <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($pharmacyInvoice->discount ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr class="services-total-row">
                <td colspan="4">Total Amount</td>
                <td class="text-right">₹{{ number_format($pharmacyInvoice->grand_total ?? 0, 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif
@endif

@if(isset($labRequest) && $labRequest)
@php 
    $testDetails = $labRequest->testDetails ?? collect();
    // If testDetails is empty, try to get from selected_tests
    if ($testDetails->isEmpty() && $labRequest->selected_tests) {
        $testDetails = \App\Models\LabTestManagement::whereIn('id', $labRequest->selected_tests)->get();
    }
@endphp
@if($testDetails->isNotEmpty())
<!-- Lab Tests Table -->
<div style="margin: 12px 0;">
    <h3 style="font-size: 12px; font-weight: bold; margin-bottom: 6px; color: #1f2937;">Lab Tests</h3>
    <table class="services-table">
        <thead>
            <tr>
                <th style="width: 8%;">#</th>
                <th style="width: 67%;">Test Name</th>
                <th style="width: 25%;" class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($testDetails as $index => $test)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $test->test_name ?? 'N/A' }}</td>
                <td class="text-right">₹{{ number_format($test->price ?? 0, 2) }}</td>
            </tr>
            @endforeach
            <tr class="services-summary-row">
                <td colspan="2" class="text-bold">Subtotal</td>
                <td class="text-right text-bold">₹{{ number_format($labRequest->total_amount ?? 0, 2) }}</td>
            </tr>
            @if(($labRequest->discount ?? 0) > 0)
            <tr>
                <td colspan="2" class="text-bold" style="color: #dc2626;">Discount</td>
                <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($labRequest->discount ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr class="services-total-row">
                <td colspan="2">Total Amount</td>
                <td class="text-right">₹{{ number_format(($labRequest->total_amount ?? 0) - ($labRequest->discount ?? 0), 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif
@endif

@if(isset($radiologyRequest) && $radiologyRequest)
@php 
    // Get tests from many-to-many relationship or single test
    $tests = $radiologyRequest->radiologyTests ?? collect();
    if ($tests->isEmpty() && $radiologyRequest->radiologyTest) {
        $tests = collect([$radiologyRequest->radiologyTest]);
    }
@endphp
@if($tests->isNotEmpty())
<!-- Radiology Tests Table -->
<div style="margin: 12px 0;">
    <h3 style="font-size: 12px; font-weight: bold; margin-bottom: 6px; color: #1f2937;">Radiology Tests</h3>
    <table class="services-table">
        <thead>
            <tr>
                <th style="width: 8%;">#</th>
                <th style="width: 67%;">Test Name</th>
                <th style="width: 25%;" class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tests as $index => $test)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $test->test_name ?? $test->name ?? 'N/A' }}</td>
                <td class="text-right">₹{{ number_format($test->pivot->test_price ?? $test->price ?? $radiologyRequest->test_price ?? 0, 2) }}</td>
            </tr>
            @endforeach
            <tr class="services-summary-row">
                <td colspan="2" class="text-bold">Subtotal</td>
                <td class="text-right text-bold">₹{{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</td>
            </tr>
            @if(($radiologyRequest->discount ?? 0) > 0)
            <tr>
                <td colspan="2" class="text-bold" style="color: #dc2626;">Discount</td>
                <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($radiologyRequest->discount ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr class="services-total-row">
                <td colspan="2">Total Amount</td>
                <td class="text-right">₹{{ number_format(($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->discount ?? 0), 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif
@endif

@if(isset($surgery) && $surgery)
<!-- Surgery Details Table -->
<div style="margin: 12px 0;">
    <h3 style="font-size: 12px; font-weight: bold; margin-bottom: 6px; color: #1f2937;">Surgery Details</h3>
    <table class="services-table">
        <thead>
            <tr>
                <th style="width: 30%;">Surgery Type</th>
                <th style="width: 45%;">Description</th>
                <th style="width: 25%;" class="text-right">Cost</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $surgery->surgery_type ?? 'N/A' }}</td>
                <td>{{ $surgery->surgery_description ?? $surgery->description ?? 'N/A' }}</td>
                <td class="text-right">₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</td>
            </tr>
            <tr class="services-summary-row">
                <td colspan="2" class="text-bold">Subtotal</td>
                <td class="text-right text-bold">₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</td>
            </tr>
            @if(($surgery->discount ?? 0) > 0)
            <tr>
                <td colspan="2" class="text-bold" style="color: #dc2626;">Discount</td>
                <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($surgery->discount ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr class="services-total-row">
                <td colspan="2">Total Amount</td>
                <td class="text-right">₹{{ number_format(($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0), 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif

<div class="amount-summary">
    <div class="amount-row">
        <div class="amount-label">Total Amount:</div>
        <div class="amount-value">₹{{ number_format($debt['total_amount'], 2) }}</div>
    </div>

    @if($debt['paid_amount'] > 0)
    <div class="amount-row">
        <div class="amount-label">Paid:</div>
        <div class="amount-value" style="color:#059669;">₹{{ number_format($debt['paid_amount'], 2) }}</div>
    </div>
    @endif

    <div class="amount-row total-row">
        <div class="amount-label">Balance Due:</div>
        <div class="amount-value" style="color:#dc2626; font-size:14px;">
            ₹{{ number_format($debt['balance'], 2) }}
        </div>
    </div>
</div>

<div class="alert-box {{ $debt['payment_status'] === 'Unpaid' ? 'status-unpaid' : 'status-partial' }}">
    ⚠️ {{ strtoupper($debt['payment_status']) }} — Balance: ₹{{ number_format($debt['balance'], 2) }}
</div>

@endsection
