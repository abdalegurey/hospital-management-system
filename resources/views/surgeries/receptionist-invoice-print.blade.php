<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery Invoice #{{ $surgery->id }}</title>

    <style>
        @page {
            margin: 0.5cm;
            size: A5 portrait;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* HEADER */
        .header-img {
            width: 100%;
            border-bottom: 2px solid #0ea5e9;
            margin-bottom: 6px;
        }

        .title {
            text-align: center;
            border-bottom: 2px solid #0ea5e9;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }

        .title h1 {
            margin: 0;
            font-size: 22px;
            color: #0ea5e9;
            letter-spacing: 1px;
        }

        .subtitle {
            font-size: 10px;
            color: #6b7280;
        }

        /* SECTION */
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #0ea5e9;
            border-bottom: 2px solid #0ea5e9;
            margin: 10px 0 5px;
            padding-bottom: 2px;
        }

        /* INFO TABLE */
        .info-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .label {
            width: 25%;
            font-size: 9px;
            color: #6b7280;
            font-weight: bold;
            text-transform: uppercase;
        }

        .value {
            width: 25%;
            font-size: 10.5px;
            font-weight: 500;
        }

        /* APPOINTMENT CODES (NO BORDER, NO BG) */
        .apt-code {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 1.5px;
            padding: 6px;
        }

        .daily-code {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            color: #065f46;
            padding: 6px;
        }

        /* STATUS */
        .status {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .paid { color:#065f46; }
        .unpaid { color:#991b1b; }
        .partial { color:#92400e; }
        .scheduled { color:#1e40af; }

        /* PAYMENT */
        .payment-table td {
            padding: 6px;
            font-size: 11px;
        }

        .payment-label {
            text-align: right;
            font-weight: 600;
            width: 60%;
        }

        .payment-value {
            text-align: right;
            font-weight: bold;
            width: 40%;
        }

        .payment-row-subtotal {
            border-top: 1px dashed #d1d5db;
            padding-top: 4px;
        }

        .payment-row-total {
            border-top: 2px solid #0ea5e9;
            padding-top: 6px;
            font-size: 12px;
        }

        .payment-value.total {
            color: #0ea5e9;
            font-size: 13px;
        }

        .payment-value.discount {
            color: #f59e0b;
        }

        .payment-value.paid {
            color: #059669;
        }

        .payment-value.balance {
            color: #dc2626;
            font-weight: bold;
        }

        .payment-row-balance {
            border-top: 2px solid #dc2626;
            padding-top: 6px;
            background: #fef2f2;
        }

        .payment-info-row {
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            margin-top: 4px;
        }

        .payment-info-label {
            text-align: right;
            font-weight: 600;
            width: 60%;
            font-size: 10px;
            color: #6b7280;
        }

        .payment-info-value {
            text-align: right;
            width: 40%;
            font-size: 10px;
        }

        .payment-status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-paid-badge {
            background: #d1fae5;
            color: #065f46;
        }

        .status-unpaid-badge {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-partial-badge {
            background: #fef3c7;
            color: #92400e;
        }

        /* FOOTER */
        .footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8.5px;
            color: #6b7280;
        }
    </style>
</head>

<body>

<img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" class="header-img">

<div class="title">
    <h1>SURGERY INVOICE</h1>
    <div class="subtitle">Invoice #{{ $surgery->id }}</div>
</div>

{{-- ================= PATIENT INFO + APPOINTMENT ================= --}}
<div class="section-title">Patient Information</div>

<table class="info-table">
    @php
        $appointment = $surgery->appointment;
        $globalCode = $surgery->global_appointment_code;
        $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
    @endphp

    @if($globalCode || $dailyNumber)
    <tr>
        <td class="apt-code" colspan="2">
            {{ $globalCode }}
        </td>
        <td class="daily-code" colspan="2">
            @if($dailyNumber)
                Daily #{{ $dailyNumber }}
                @if($appointment && $appointment->doctor)
                    (Dr. {{ $appointment->doctor->first_name ?? '' }}
                    {{ $appointment->doctor->last_name ?? '' }})
                @endif
            @endif
        </td>
    </tr>
    @endif

    <tr>
        <td class="label">Full Name</td>
        <td class="value">
            {{ $surgery->patient->first_name ?? '' }}
            {{ $surgery->patient->last_name ?? '' }}
        </td>
        
    </tr>

    <tr>
        <td class="label">Gender</td>
        <td class="value">{{ ucfirst($surgery->patient->gender ?? 'N/A') }}</td>
        <td class="label">Phone</td>
        <td class="value">{{ $surgery->patient->phone ?? 'N/A' }}</td>
    </tr>
</table>

{{-- ================= SURGERY DETAILS ================= --}}
<div class="section-title">Surgery Details</div>

<table class="info-table">
    <tr>
        <td class="label">Surgery Type</td>
        <td class="value">{{ $surgery->surgery_type }}</td>
        <td class="label">Status</td>
        <td class="value">
            <span class="status {{ strtolower($surgery->status) }}">
                {{ ucfirst($surgery->status) }}
            </span>
        </td>
    </tr>

    <tr>
        <td class="label">Date</td>
        <td class="value">
            @if($surgery->surgery_date)
                {{ \Carbon\Carbon::parse($surgery->surgery_date)->format('M d, Y') }}
            @elseif($surgery->scheduled_date)
                {{ \Carbon\Carbon::parse($surgery->scheduled_date)->format('M d, Y') }}
            @else
                N/A
            @endif
        </td>
        <td class="label">Time</td>
        <td class="value">
            @if($surgery->scheduled_time)
                {{ \Carbon\Carbon::parse($surgery->scheduled_time)->format('h:i A') }}
            @elseif($surgery->scheduled_date)
                {{ \Carbon\Carbon::parse($surgery->scheduled_date)->format('h:i A') }}
            @else
                N/A
            @endif
        </td>
    </tr>
</table>

{{-- ================= PAYMENT ================= --}}
@php
    $userRole = auth()->user()->role ?? null;
    $allowedRoles = ['Receptionist', 'Accountant', 'Admin', 'admin'];
    $showPaymentSummary = in_array($userRole, $allowedRoles);
@endphp

@if($showPaymentSummary)
<div class="section-title">Payment Summary</div>

@php
    $subtotal = $surgery->surgery_cost ?? 0;
    $discount = $surgery->discount ?? 0;
    $total = max(0, $subtotal - $discount);
    $amountPaid = $surgery->amount_paid ?? 0;
    $balance = max(0, $total - $amountPaid);
@endphp

<table class="payment-table">
    <tr>
        <td class="payment-label">Subtotal:</td>
        <td class="payment-value">₹{{ number_format($subtotal, 2) }}</td>
    </tr>
    
    @if($discount > 0)
    <tr>
        <td class="payment-label">Discount:</td>
        <td class="payment-value discount">-₹{{ number_format($discount, 2) }}</td>
    </tr>
    @endif
    
    <tr class="payment-row-subtotal">
        <td class="payment-label">Total Amount:</td>
        <td class="payment-value total">₹{{ number_format($total, 2) }}</td>
    </tr>
    
    <tr class="payment-row-total">
        <td class="payment-label">Amount Paid:</td>
        <td class="payment-value paid">₹{{ number_format($amountPaid, 2) }}</td>
    </tr>
    
    @if($balance > 0)
    <tr class="payment-row-balance">
        <td class="payment-label">Balance Due:</td>
        <td class="payment-value balance">₹{{ number_format($balance, 2) }}</td>
    </tr>
    @endif
    
    <tr class="payment-info-row">
        <td class="payment-info-label">Payment Status:</td>
        <td class="payment-info-value">
            @php
                $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                $statusClass = 'status-unpaid-badge';
                if ($paymentStatus === 'paid') {
                    $statusClass = 'status-paid-badge';
                } elseif ($paymentStatus === 'partially_paid' || $paymentStatus === 'partial') {
                    $statusClass = 'status-partial-badge';
                }
            @endphp
            <span class="payment-status-badge {{ $statusClass }}">
                {{ ucfirst(str_replace('_', ' ', $surgery->payment_status ?? 'Pending')) }}
            </span>
        </td>
    </tr>
    
    @if($surgery->payment_method)
    <tr class="payment-info-row">
        <td class="payment-info-label">Payment Method:</td>
        <td class="payment-info-value">{{ ucfirst($surgery->payment_method) }}</td>
    </tr>
    @endif
    
    @if($surgery->payment_date)
    <tr class="payment-info-row">
        <td class="payment-info-label">Payment Date:</td>
        <td class="payment-info-value">
            {{ \Carbon\Carbon::parse($surgery->payment_date)->format('M d, Y h:i A') }}
        </td>
    </tr>
    @endif
    
    @if($surgery->paymentReceivedBy)
    <tr class="payment-info-row">
        <td class="payment-info-label">Received By:</td>
        <td class="payment-info-value">{{ $surgery->paymentReceivedBy->name ?? 'N/A' }}</td>
    </tr>
    @endif
</table>
@endif

<div class="footer">
    Hospital Management System<br>
    Generated on {{ now()->format('M d, Y h:i A') }}
</div>

</body>
</html>
