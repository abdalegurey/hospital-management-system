<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Emergency Invoice - #{{ $emergencyBilling->id }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1cm;
            }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        /* MANDATORY: Header Image - Full-width (100%), auto height, no margins */
        .pdf-header-image {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            border-bottom: 2px solid #e5e7eb;
        }
        .print-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
        }
        .print-header button {
            background: #4F46E5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .print-header button:hover {
            background: #4338CA;
        }
        .content-wrapper {
            padding: 20px;
        }
        .header {
            text-align: center;
            padding: 15px;
            margin-bottom: 20px;
            border-bottom: 3px solid #dc2626;
        }
        .header h1 {
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
            color: #666;
        }
        .invoice-info {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .invoice-info-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .invoice-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .patient-info, .payment-info {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .patient-info h3, .payment-info h3 {
            font-size: 14px;
            margin-bottom: 10px;
            color: #1f2937;
            font-weight: bold;
            border-bottom: 2px solid #dc2626;
            padding-bottom: 5px;
        }
        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 5px;
        }
        .detail-label {
            display: table-cell;
            width: 40%;
            font-weight: bold;
            color: #666;
            font-size: 10px;
        }
        .detail-value {
            display: table-cell;
            width: 60%;
            color: #111;
            font-size: 11px;
        }
        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .services-table th {
            background: #dc2626;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 11px;
            font-weight: bold;
        }
        .services-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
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
        .summary-row {
            background: #f9fafb;
            font-weight: bold;
        }
        .total-row {
            background: #fef2f2;
            font-weight: bold;
            font-size: 13px;
            color: #dc2626;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <div class="header">
            <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
            <p>Emergency Services Invoice</p>
        </div>

        <div class="invoice-info">
            <div class="invoice-info-left">
                <div class="patient-info">
                    <h3>Patient Information</h3>
                    <div class="detail-row">
                        <div class="detail-label">Patient Name:</div>
                        <div class="detail-value">{{ $emergencyBilling->patient->first_name ?? '' }} {{ $emergencyBilling->patient->last_name ?? '' }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Patient ID:</div>
                        <div class="detail-value">#{{ $emergencyBilling->patient_id }}</div>
                    </div>
                    @if($emergencyBilling->patient->phone)
                    <div class="detail-row">
                        <div class="detail-label">Phone:</div>
                        <div class="detail-value">{{ $emergencyBilling->patient->phone }}</div>
                    </div>
                    @endif
                    @if($emergencyBilling->patient->email)
                    <div class="detail-row">
                        <div class="detail-label">Email:</div>
                        <div class="detail-value">{{ $emergencyBilling->patient->email }}</div>
                    </div>
                    @endif
                </div>
            </div>
            <div class="invoice-info-right">
                <div class="payment-info">
                    <h3>Billing Information</h3>
                    <div class="detail-row">
                        <div class="detail-label">Invoice #:</div>
                        <div class="detail-value">EMG-{{ $emergencyBilling->id }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Date & Time:</div>
                        <div class="detail-value">{{ $emergencyBilling->created_at ? $emergencyBilling->created_at->format('M d, Y h:i A') : 'N/A' }}</div>
                    </div>
                    @if($emergencyBilling->payment_date)
                    <div class="detail-row">
                        <div class="detail-label">Payment Date:</div>
                        <div class="detail-value">{{ \Carbon\Carbon::parse($emergencyBilling->payment_date)->format('M d, Y') }}</div>
                    </div>
                    @endif
                    @if($emergencyBilling->collectedBy)
                    <div class="detail-row">
                        <div class="detail-label">Collected By:</div>
                        <div class="detail-value">{{ $emergencyBilling->collectedBy->name ?? 'N/A' }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Emergency Services -->
        <table class="services-table">
            <thead>
                <tr>
                    <th>Service Name</th>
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
                    <td class="text-bold">Subtotal</td>
                    <td class="text-right text-bold">${{ number_format($emergencyBilling->subtotal ?? 0, 2) }}</td>
                </tr>
                @if($emergencyBilling->discount > 0)
                <tr>
                    <td class="text-bold" style="color: #dc2626;">Discount</td>
                    <td class="text-right text-bold" style="color: #dc2626;">-${{ number_format($emergencyBilling->discount ?? 0, 2) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td>Total Amount</td>
                    <td class="text-right">${{ number_format($emergencyBilling->total_amount ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Payment Summary -->
        <div class="payment-info">
            <h3>Payment Summary</h3>
            <div class="detail-row">
                <div class="detail-label">Payment Status:</div>
                <div class="detail-value">
                    @if($emergencyBilling->payment_status === 'Paid')
                        <span style="background: #d1fae5; color: #065f46; padding: 4px 12px; border-radius: 12px; font-weight: bold;">✓ Paid</span>
                    @elseif($emergencyBilling->payment_status === 'Partial')
                        <span style="background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 12px; font-weight: bold;">⚠ Partial</span>
                    @else
                        <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 12px; font-weight: bold;">✗ Unpaid</span>
                    @endif
                </div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Amount Paid:</div>
                <div class="detail-value" style="font-weight: bold; font-size: 13px;">${{ number_format($emergencyBilling->amount_paid ?? 0, 2) }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Remaining Balance:</div>
                <div class="detail-value" style="font-weight: bold; font-size: 13px; color: {{ $emergencyBilling->remaining_balance > 0 ? '#dc2626' : '#059669' }};">
                    ${{ number_format($emergencyBilling->remaining_balance ?? 0, 2) }}
                </div>
            </div>
            @if($emergencyBilling->financialAccount)
            <div class="detail-row">
                <div class="detail-label">Account Used:</div>
                <div class="detail-value">{{ $emergencyBilling->financialAccount->account_name }} ({{ $emergencyBilling->financialAccount->account_type }})</div>
            </div>
            @endif
            @if($emergencyBilling->notes)
            <div class="detail-row" style="margin-top: 10px;">
                <div class="detail-label">Notes:</div>
                <div class="detail-value">{{ $emergencyBilling->notes }}</div>
            </div>
            @endif
        </div>

        <div class="footer">
            <p>Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System</p>
        </div>
    </div>
</body>
</html>



