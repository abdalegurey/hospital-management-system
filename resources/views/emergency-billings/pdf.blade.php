<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Emergency Billing Invoice - EMG-{{ $emergencyBilling->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9.5px; /* YAR */
            line-height: 1.3;
            color: #111827;
            background: #fff;
        }

        .pdf-header-image {
            width: 100%;
            display: block;
            border-bottom: 2px solid #e5e7eb;
        }

        .content-wrapper {
            padding: 14px;
        }

        .header {
            text-align: center;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 2px solid #dc2626;
        }

        .header h1 {
            font-size: 15px;
            font-weight: bold;
            color: #1e40af;
            letter-spacing: 0.4px;
        }

        .header h2 {
            font-size: 12px;
            color: #4b5563;
            margin-top: 3px;
        }

        .invoice-info {
            display: table;
            width: 100%;
            margin-bottom: 10px;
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

        .patient-info,
        .payment-info {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            border-radius: 4px;
            margin-bottom: 8px;
        }

        .patient-info h3,
        .payment-info h3 {
            font-size: 10px;
            color: #dc2626;
            margin-bottom: 5px;
            border-bottom: 1px solid #dc2626;
            padding-bottom: 3px;
        }

        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 2px;
        }

        .detail-label {
            display: table-cell;
            width: 42%;
            font-weight: bold;
            font-size: 8.5px;
            color: #374151;
        }

        .detail-value {
            display: table-cell;
            width: 58%;
            font-size: 8.8px;
        }

        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 10px;
        }

        .services-table th {
            background: #dc2626;
            color: #fff;
            font-size: 8.8px;
            padding: 5px;
            text-align: left;
        }

        .services-table th.text-right {
            text-align: right;
        }

        .services-table td {
            padding: 5px;
            font-size: 8.8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .text-right {
            text-align: right;
        }

        .summary-row {
            background: #f3f4f6;
            font-weight: bold;
        }

        .total-row {
            background: #fee2e2;
            font-weight: bold;
            font-size: 9.5px;
            color: #dc2626;
        }

        .status-badge {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .status-partial {
            background: #fef3c7;
            color: #92400e;
        }

        .status-unpaid {
            background: #fee2e2;
            color: #991b1b;
        }

        .billing-info-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 8px;
            margin-top: 8px;
            border-radius: 4px;
            font-size: 8.8px;
        }

        .footer {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8px;
            color: #6b7280;
        }
    </style>
</head>

<body>

<img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" class="pdf-header-image">

<div class="content-wrapper">

    <div class="header">
        <h1>HOREEYE MULTISPECIALITY HOSPITAL</h1>
        <h2>Emergency Billing Invoice</h2>
    </div>

    <div class="invoice-info">
        <div class="invoice-info-left">
            <div class="patient-info">
                <h3>Patient Information</h3>
                <div class="detail-row">
                    <div class="detail-label">Patient:</div>
                    <div class="detail-value">
                        {{ $emergencyBilling->patient->first_name ?? '' }}
                        {{ $emergencyBilling->patient->last_name ?? '' }}
                    </div>
                </div>
                
            </div>
        </div>

        <div class="invoice-info-right">
            <div class="payment-info">
                <h3>Billing Info</h3>
                <div class="detail-row">
                    <div class="detail-label">Invoice:</div>
                    <div class="detail-value">EMG-{{ $emergencyBilling->id }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Date:</div>
                    <div class="detail-value">
                        {{ $emergencyBilling->created_at?->format('M d, Y') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <table class="services-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Service</th>
                <th class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($emergencyBilling->services as $i => $service)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $service->service_name }}</td>
                <td class="text-right">₹{{ number_format($service->pivot->service_price ?? $service->price, 2) }}</td>
            </tr>
            @endforeach

            <tr class="summary-row">
                <td colspan="2">Subtotal</td>
                <td class="text-right">₹{{ number_format($emergencyBilling->subtotal, 2) }}</td>
            </tr>

            <tr class="total-row">
                <td colspan="2">Total</td>
                <td class="text-right">₹{{ number_format($emergencyBilling->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ now()->format('M d, Y h:i A') }} <br>
        Computer generated invoice – no signature required
    </div>

</div>
</body>
</html>













