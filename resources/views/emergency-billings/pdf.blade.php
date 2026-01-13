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
            font-size: 11px;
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
            font-size: 22px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 16px;
            color: #666;
            margin-top: 5px;
        }
        .invoice-info {
            display: table;
            width: 100%;
            margin-bottom: 25px;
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
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .patient-info h3, .payment-info h3 {
            font-size: 12px;
            margin-bottom: 8px;
            color: #1f2937;
            font-weight: bold;
            border-bottom: 2px solid #dc2626;
            padding-bottom: 4px;
        }
        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 4px;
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
            font-size: 10px;
        }
        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            margin-top: 15px;
        }
        .services-table th {
            background: #dc2626;
            color: white;
            padding: 10px 8px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
        }
        .services-table th.text-right {
            text-align: right;
        }
        .services-table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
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
            font-size: 11px;
            color: #dc2626;
        }
        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 10px;
            display: inline-block;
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
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
        .billing-info-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
        }
        .billing-info-box strong {
            color: #856404;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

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
                        <div class="detail-label">Reference ID:</div>
                        <div class="detail-value">EMG-{{ $emergencyBilling->id }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Service:</div>
                        <div class="detail-value">Emergency</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Date:</div>
                        <div class="detail-value">{{ $emergencyBilling->created_at ? $emergencyBilling->created_at->format('M d, Y') : 'N/A' }}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Status:</div>
                        <div class="detail-value">
                            @if($emergencyBilling->payment_status === 'Paid')
                                <span class="status-badge status-paid">PAID</span>
                            @elseif($emergencyBilling->payment_status === 'Partial')
                                <span class="status-badge status-partial">PARTIAL</span>
                            @else
                                <span class="status-badge status-unpaid">UNPAID</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emergency Services Table -->
        <h3 style="font-size: 13px; font-weight: bold; margin-bottom: 10px; color: #1f2937;">Emergency Services Rendered</h3>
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
                <tr class="summary-row">
                    <td colspan="2" class="text-bold">Subtotal</td>
                    <td class="text-right text-bold">₹{{ number_format($emergencyBilling->subtotal ?? 0, 2) }}</td>
                </tr>
                @if(($emergencyBilling->discount ?? 0) > 0)
                <tr>
                    <td colspan="2" class="text-bold" style="color: #dc2626;">Discount</td>
                    <td class="text-right text-bold" style="color: #dc2626;">-₹{{ number_format($emergencyBilling->discount ?? 0, 2) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td colspan="2">Total Amount</td>
                    <td class="text-right">₹{{ number_format($emergencyBilling->total_amount ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Payment Summary -->
        <div class="payment-info">
            <h3>Payment Summary</h3>
            <div class="detail-row">
                <div class="detail-label">Total Amount:</div>
                <div class="detail-value" style="font-weight: bold; font-size: 11px;">₹{{ number_format($emergencyBilling->total_amount ?? 0, 2) }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Amount Paid:</div>
                <div class="detail-value" style="font-weight: bold; font-size: 11px; color: #059669;">₹{{ number_format($emergencyBilling->amount_paid ?? 0, 2) }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Balance Due:</div>
                <div class="detail-value" style="font-weight: bold; font-size: 11px; color: {{ ($emergencyBilling->remaining_balance ?? 0) > 0 ? '#dc2626' : '#059669' }};">
                    ₹{{ number_format($emergencyBilling->remaining_balance ?? 0, 2) }}
                </div>
            </div>
            @if($emergencyBilling->financialAccount)
            <div class="detail-row">
                <div class="detail-label">Account Used:</div>
                <div class="detail-value">{{ $emergencyBilling->financialAccount->account_name }}</div>
            </div>
            @endif
            @if($emergencyBilling->collectedBy)
            <div class="detail-row">
                <div class="detail-label">Collected By:</div>
                <div class="detail-value">{{ $emergencyBilling->collectedBy->name ?? 'N/A' }}</div>
            </div>
            @endif
            @if($emergencyBilling->payment_date)
            <div class="detail-row">
                <div class="detail-label">Payment Date:</div>
                <div class="detail-value">{{ \Carbon\Carbon::parse($emergencyBilling->payment_date)->format('M d, Y h:i A') }}</div>
            </div>
            @endif
            @if($emergencyBilling->notes)
            <div class="detail-row" style="margin-top: 8px;">
                <div class="detail-label">Notes:</div>
                <div class="detail-value">{{ $emergencyBilling->notes }}</div>
            </div>
            @endif
        </div>

        @if($emergencyBilling->payment_status === 'Partial')
        <div class="billing-info-box">
            <strong>⚠ PARTIAL</strong> — Balance: ₹{{ number_format($emergencyBilling->remaining_balance ?? 0, 2) }}
        </div>
        @endif

        <div class="footer">
            <p>Generated on {{ now()->format('M d, Y h:i A') }} | Hospital Management System</p>
            <p>This is a computer-generated invoice. No signature required.</p>
        </div>
    </div>
</body>
</html>



