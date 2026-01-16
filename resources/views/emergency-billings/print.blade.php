<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Emergency Invoice - #{{ $emergencyBilling->id }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        /* =====================
           PRINT SETTINGS
        ===================== */
        @page {
            margin: 1cm;
        }

        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }

        /* =====================
           GLOBAL
        ===================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10px; /* FONT YAR */
            line-height: 1.35;
            color: #111827;
            background: #fff;
        }

        /* =====================
           HEADER IMAGE
        ===================== */
        .pdf-header-image {
            width: 100%;
            display: block;
            border-bottom: 2px solid #dc2626;
        }

        /* =====================
           CONTAINER
        ===================== */
        .content-wrapper {
            padding: 12px 15px;
        }

        /* =====================
           PRINT BUTTONS
        ===================== */
        .print-header {
            text-align: center;
            margin-bottom: 12px;
        }

        .print-header button {
            background: #dc2626;
            color: #fff;
            border: none;
            padding: 6px 14px;
            font-size: 11px;
            border-radius: 4px;
            cursor: pointer;
        }

        /* =====================
           TITLE
        ===================== */
        .header {
            text-align: center;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 2px solid #dc2626;
        }

        .header h1 {
            font-size: 16px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 0.5px;
        }

        .header p {
            font-size: 11px;
            color: #374151;
        }

        /* =====================
           INFO SECTIONS
        ===================== */
        .invoice-info {
            display: table;
            width: 100%;
            margin-bottom: 12px;
        }

        .invoice-info-left,
        .invoice-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .invoice-info-right {
            text-align: right;
        }

        .box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .box h3 {
            font-size: 11px;
            margin-bottom: 6px;
            color: #dc2626;
            border-bottom: 1px solid #dc2626;
            padding-bottom: 3px;
        }

        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 3px;
        }

        .detail-label {
            display: table-cell;
            width: 42%;
            font-weight: bold;
            font-size: 9px;
            color: #374151;
        }

        .detail-value {
            display: table-cell;
            width: 58%;
            font-size: 9.5px;
        }

        /* =====================
           SERVICES TABLE
        ===================== */
        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        .services-table th {
            background: #dc2626;
            color: #fff;
            font-size: 9.5px;
            padding: 6px;
            text-align: left;
        }

        .services-table td {
            padding: 6px;
            font-size: 9.5px;
            border-bottom: 1px solid #e5e7eb;
        }

        .text-right { text-align: right; }

        .summary-row {
            font-weight: bold;
            background: #f3f4f6;
        }

        .total-row {
            font-weight: bold;
            font-size: 11px;
            background: #fee2e2;
            color: #dc2626;
        }

        /* =====================
           PAYMENT STATUS
        ===================== */
        .badge {
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            display: inline-block;
        }

        .paid { background: #d1fae5; color: #065f46; }
        .partial { background: #fef3c7; color: #92400e; }
        .unpaid { background: #fee2e2; color: #991b1b; }

        /* =====================
           FOOTER
        ===================== */
        .footer {
            margin-top: 12px;
            text-align: center;
            font-size: 8.5px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
        }
    </style>
</head>

<body>

<img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" class="pdf-header-image">

<div class="content-wrapper">

    <div class="print-header no-print">
        <a href="{{ route('emergency-billings.pdf', $emergencyBilling) }}" target="_blank" style="background: #2563eb; color: #fff; border: none; padding: 6px 14px; font-size: 11px; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 8px;">
            <i class="fas fa-file-pdf"></i> View PDF
        </a>
        <button onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    </div>

    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Emergency Services Invoice</p>
    </div>

    <div class="invoice-info">
        <div class="invoice-info-left">
            <div class="box">
                <h3>Patient Information</h3>
                <div class="detail-row">
                    <div class="detail-label">Patient Name:</div>
                    <div class="detail-value">
                        {{ $emergencyBilling->patient->first_name ?? '' }}
                        {{ $emergencyBilling->patient->last_name ?? '' }}
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Patient ID:</div>
                    <div class="detail-value">#{{ $emergencyBilling->patient_id }}</div>
                </div>
            </div>
        </div>

        <div class="invoice-info-right">
            <div class="box">
                <h3>Billing Information</h3>
                <div class="detail-row">
                    <div class="detail-label">Invoice #:</div>
                    <div class="detail-value">EMG-{{ $emergencyBilling->id }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Date:</div>
                    <div class="detail-value">
                        {{ $emergencyBilling->created_at?->format('M d, Y h:i A') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <table class="services-table">
        <thead>
            <tr>
                <th>Service</th>
                <th class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($emergencyBilling->services as $service)
            <tr>
                <td>{{ $service->service_name }}</td>
                <td class="text-right">${{ number_format($service->pivot->service_price ?? $service->price, 2) }}</td>
            </tr>
            @endforeach

            <tr class="summary-row">
                <td>Subtotal</td>
                <td class="text-right">${{ number_format($emergencyBilling->subtotal, 2) }}</td>
            </tr>

            <tr class="total-row">
                <td>Total</td>
                <td class="text-right">${{ number_format($emergencyBilling->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="box">
        <h3>Payment Status</h3>
        @if($emergencyBilling->payment_status === 'Paid')
            <span class="badge paid">PAID</span>
        @elseif($emergencyBilling->payment_status === 'Partial')
            <span class="badge partial">PARTIAL</span>
        @else
            <span class="badge unpaid">UNPAID</span>
        @endif
    </div>

    <div class="footer">
        Generated on {{ now()->format('F d, Y h:i A') }} | HMS
    </div>

</div>
</body>
</html>
