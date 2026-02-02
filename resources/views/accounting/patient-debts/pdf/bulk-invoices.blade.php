@extends('layouts.pdf')

@section('title', 'Bulk Invoices - ' . date('Y-m-d'))

@section('styles')
<style>
@page {
    margin: 10mm;
}

/* Hide global header image to avoid blank first page in bulk PDF */
.pdf-header {
    display: none;
}
.pdf-content {
    padding-top: 0 !important;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: DejaVu Sans, Arial, sans-serif;
    font-size: 10.5px;
    line-height: 1.35;
    color: #111;
}

/* ================= HEADER ================= */
.invoice-header {
    text-align: center;
    padding: 10px;
    background: #1e40af;
    color: #fff;
    margin-bottom: 10px;
    border-radius: 4px;
}
.invoice-header h1 {
    font-size: 16px;
}
.invoice-header p {
    font-size: 10px;
    margin-top: 3px;
}

================= INVOICE =================
/* .invoice-page {
    page-break-after: always;
} */

.invoice-page:last-child {
    page-break-after: auto;
}

.invoice-title {
    background: #e5e7eb;
    padding: 6px;
    margin-bottom: 8px;
    border-radius: 4px;
    font-size: 14px;
    font-weight: bold;
}

/* ================= INFO ================= */
.info-table {
    width: 100%;
    margin-bottom: 6px;
}
.info-table td {
    vertical-align: top;
    font-size: 10px;
}

.status {
    font-size: 9px;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: bold;
}
.unpaid { background:#fee2e2;color:#991b1b; }
.partial { background:#fef3c7;color:#92400e; }

/* ================= PATIENT ================= */
.patient-box {
    background: #f3f4f6;
    padding: 6px;
    margin-bottom: 6px;
    border-radius: 4px;
}
.patient-box strong {
    display: inline-block;
    width: 40%;
}

/* ================= AMOUNT ================= */
.amount-box {
    border: 1.5px solid #2563eb;
    padding: 6px;
    border-radius: 4px;
}
.amount-row {
    width: 100%;
}
.amount-row td {
    font-size: 10px;
}
.balance {
    font-size: 14px;
    color: #dc2626;
    font-weight: bold;
}

/* ================= ALERT ================= */
.alert {
    margin-top: 6px;
    padding: 8px;
    border-radius: 4px;
    text-align: center;
    font-weight: bold;
}
.alert.unpaid { background:#fee2e2; color:#991b1b; }
.alert.partial { background:#fef3c7; color:#92400e; }

/* ================= SUMMARY ================= */
.summary-page {
    page-break-before: always;
}

.summary-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
    font-size: 10px;
}
.summary-table th {
    background: #1f2937;
    color: #fff;
    padding: 5px;
}
.summary-table td {
    padding: 5px;
    border-bottom: 1px solid #e5e7eb;
}

/* ================= SERVICES TABLE ================= */
.services-table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0;
    font-size: 9.5px;
}
.services-table th {
    background: #2563eb;
    color: white;
    padding: 6px 5px;
    text-align: left;
    font-weight: bold;
    font-size: 9px;
}
.services-table th.text-right {
    text-align: right;
}
.services-table td {
    padding: 5px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 9px;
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
    font-size: 9.5px;
}
</style>
@endsection

@section('content')

<div class="invoice-header">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>Bulk Invoice Collection ({{ $debts->count() }})</p>
    <p>Generated: {{ now()->format('M d, Y H:i') }}</p>
</div>

@php
$index = 1;
@endphp

@foreach($debts as $debt)
@php
$total = (float)$debt['total_amount'];
$paid  = (float)$debt['paid_amount'];
$bal   = max(0, $total - $paid);
@endphp

<div class="invoice-page">

    <div class="invoice-title">
        Invoice {{ $index }} of {{ $debts->count() }}
    </div>

    <table class="info-table">
        <tr>
            <td width="70%">
                <strong>Ref:</strong> {{ $debt['reference_id'] }}<br>
                <strong>Service:</strong> {{ $debt['service_type'] }}<br>
                <strong>Date:</strong> {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}
            </td>
            <td width="30%" align="right">
                <span class="status {{ $debt['payment_status']=='Unpaid'?'unpaid':'partial' }}">
                    {{ $debt['payment_status'] }}
                </span>
            </td>
        </tr>
    </table>

    <div class="patient-box">
        <strong>Name:</strong> {{ $debt['patient_name'] }}<br>
        <strong>ID:</strong> #{{ $debt['patient_id'] }}
    </div>

    @if(isset($emergencyBillings[$debt['id']]) && $emergencyBillings[$debt['id']] && $emergencyBillings[$debt['id']]->services->count() > 0)
    @php $emergencyBilling = $emergencyBillings[$debt['id']]; @endphp
    <!-- Emergency Services Table -->
    <div style="margin: 8px 0;">
        <h3 style="font-size: 11px; font-weight: bold; margin-bottom: 5px; color: #1f2937;">Emergency Services Rendered</h3>
        <table class="services-table">
            <thead>
                <tr>
                    <th style="width: 8%;">#</th>
                    <th style="width: 67%;">Service Name</th>
                    <th style="width: 25%;" class="text-right">Price</th>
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

    @if(isset($pharmacyInvoices[$debt['id']]) && $pharmacyInvoices[$debt['id']])
    @php 
        $pharmacyInvoice = $pharmacyInvoices[$debt['id']];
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
    <div style="margin: 8px 0;">
        <h3 style="font-size: 11px; font-weight: bold; margin-bottom: 5px; color: #1f2937;">Medicines/Items</h3>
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

    @if(isset($labRequests[$debt['id']]) && $labRequests[$debt['id']])
    @php 
        $labRequest = $labRequests[$debt['id']];
        $testDetails = $labRequest->testDetails ?? collect();
        // If testDetails is empty, try to get from selected_tests
        if ($testDetails->isEmpty() && $labRequest->selected_tests) {
            $testDetails = \App\Models\LabTestManagement::whereIn('id', $labRequest->selected_tests)->get();
        }
    @endphp
    @if($testDetails->isNotEmpty())
    <!-- Lab Tests Table -->
    <div style="margin: 8px 0;">
        <h3 style="font-size: 11px; font-weight: bold; margin-bottom: 5px; color: #1f2937;">Lab Tests</h3>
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

    @if(isset($radiologyRequests[$debt['id']]) && $radiologyRequests[$debt['id']])
    @php 
        $radiologyRequest = $radiologyRequests[$debt['id']];
        // Get tests from many-to-many relationship or single test
        $tests = $radiologyRequest->radiologyTests ?? collect();
        if ($tests->isEmpty() && $radiologyRequest->radiologyTest) {
            $tests = collect([$radiologyRequest->radiologyTest]);
        }
    @endphp
    @if($tests->isNotEmpty())
    <!-- Radiology Tests Table -->
    <div style="margin: 8px 0;">
        <h3 style="font-size: 11px; font-weight: bold; margin-bottom: 5px; color: #1f2937;">Radiology Tests</h3>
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

    @if(isset($surgeries[$debt['id']]) && $surgeries[$debt['id']])
    @php $surgery = $surgeries[$debt['id']]; @endphp
    <!-- Surgery Details Table -->
    <div style="margin: 8px 0;">
        <h3 style="font-size: 11px; font-weight: bold; margin-bottom: 5px; color: #1f2937;">Surgery Details</h3>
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

    <table class="amount-box" width="100%">
        <tr>
            <td>Total</td>
            <td align="right">₹{{ number_format($total,2) }}</td>
        </tr>
        @if($paid>0)
        <tr>
            <td>Paid</td>
            <td align="right" style="color:#059669;">₹{{ number_format($paid,2) }}</td>
        </tr>
        @endif
        <tr>
            <td><strong>Balance</strong></td>
            <td align="right" class="balance">₹{{ number_format($bal,2) }}</td>
        </tr>
    </table>

    <div class="alert {{ $debt['payment_status']=='Unpaid'?'unpaid':'partial' }}">
        {{ strtoupper($debt['payment_status']) }} — ₹{{ number_format($bal,2) }}
    </div>

</div>

@php $index++; @endphp
@endforeach

{{-- ================= SUMMARY PAGE ================= --}}
<div class="summary-page">
    <h2>Grand Summary</h2>

    <table class="summary-table">
        <thead>
            <tr>
                <th>Service</th>
                <th>Count</th>
                <th align="right">Total</th>
                <th align="right">Paid</th>
                <th align="right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($debts->groupBy('service_type') as $type=>$rows)
            <tr>
                <td>{{ $type }}</td>
                <td>{{ $rows->count() }}</td>
                <td align="right">₹{{ number_format($rows->sum('total_amount'),2) }}</td>
                <td align="right">₹{{ number_format($rows->sum('paid_amount'),2) }}</td>
                <td align="right">₹{{ number_format($rows->sum('balance'),2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="alert unpaid" style="margin-top:10px;">
        TOTAL OUTSTANDING: ₹{{ number_format($debts->sum('balance'),2) }}
    </div>
</div>

@endsection
