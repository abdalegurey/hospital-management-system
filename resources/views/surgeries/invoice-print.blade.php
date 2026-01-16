<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery Invoice - #{{ $surgery->id }}</title>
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
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            opacity: 0.9;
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
            color: #1f2937;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: white;
        }
        .table th {
            background-color: #1f2937;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .table .right {
            text-align: right;
        }
        .table tfoot {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .table tfoot td {
            border-top: 2px solid #1f2937;
            padding: 10px;
        }
        .amount-summary {
            background: white;
            border: 2px solid #0ea5e9;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .amount-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .amount-label {
            display: table-cell;
            width: 70%;
            font-weight: bold;
            color: #666;
        }
        .amount-value {
            display: table-cell;
            width: 30%;
            text-align: right;
            font-weight: bold;
            color: #1f2937;
        }
        .total-row {
            border-top: 2px solid #0ea5e9;
            padding-top: 8px;
            margin-top: 8px;
        }
        .total-row .amount-label,
        .total-row .amount-value {
            font-size: 14px;
            color: #0ea5e9;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            display: inline-block;
        }
        .status-paid { background-color: #d1fae5; color: #065f46; }
        .status-unpaid { background-color: #fee2e2; color: #991b1b; }
        .status-partial { background-color: #fef3c7; color: #92400e; }
        .global-code {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 10px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .daily-number {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #059669;
            margin: 10px 0;
            padding: 8px;
            background: #d1fae5;
            border: 2px solid #059669;
            border-radius: 5px;
        }
        .appointment-codes {
            margin: 15px 0;
            text-align: center;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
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
            <p>Surgery Invoice</p>
        </div>

        <!-- Global Code and Daily # -->
        <div class="appointment-codes">
            @php
                $appointment = $surgery->appointment;
                $globalCode = $surgery->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            
            @if($globalCode)
            <div class="global-code">
                Global Appointment Code: {{ $globalCode }}
            </div>
            @endif
            
            @if($dailyNumber && $appointment)
            <div class="daily-number">
                Daily Appointment #{{ $dailyNumber }} (Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }})
            </div>
            @endif
        </div>

    <div class="invoice-info">
        <div class="invoice-info-left">
            <h3>Invoice Information</h3>
            <p>
                <strong>Invoice #:</strong><br>
                <strong>Surgery ID:</strong> #{{ $surgery->id }}<br>
                <strong>Date:</strong> {{ $surgery->created_at->format('M d, Y H:i') }}<br>
                @if($surgery->surgery_date)
                <strong>Surgery Date:</strong> {{ $surgery->surgery_date->format('M d, Y') }}<br>
                @endif
                @if($surgery->scheduled_date)
                <strong>Scheduled Date:</strong> {{ $surgery->scheduled_date->format('M d, Y H:i') }}<br>
                @endif
                @if($surgery->payment_date)
                <strong>Payment Date:</strong> {{ $surgery->payment_date->format('M d, Y H:i') }}
                @endif
            </p>
        </div>
        <div class="invoice-info-right">
            <p>
                <strong>Payment Status:</strong><br>
                @php
                    $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                    $statusClass = match($paymentStatus) {
                        'paid' => 'status-paid',
                        'partially_paid' => 'status-partial',
                        default => 'status-unpaid',
                    };
                    $statusLabel = match($paymentStatus) {
                        'paid' => 'Paid',
                        'partially_paid' => 'Partial',
                        default => 'Unpaid',
                    };
                @endphp
                <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
            </p>
        </div>
    </div>

    <div class="patient-info">
        <h3>Patient Information</h3>
        <div class="detail-row">
            <div class="detail-label">Patient Name:</div>
            <div class="detail-value">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Patient ID:</div>
            <div class="detail-value">#{{ $surgery->patient_id }}</div>
        </div>
        @php
            $appointment = $surgery->appointment;
            $globalCode = $surgery->global_appointment_code;
            $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
        @endphp
        @if($globalCode)
        <div class="detail-row">
            <div class="detail-label">Global Code:</div>
            <div class="detail-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
        </div>
        @endif
        @if($dailyNumber && $appointment)
        <div class="detail-row">
            <div class="detail-label">Daily #:</div>
            <div class="detail-value"><strong style="color: #059669;">#{{ $dailyNumber }}</strong></div>
        </div>
        @endif
        @if($surgery->patient->phone)
        <div class="detail-row">
            <div class="detail-label">Phone:</div>
            <div class="detail-value">{{ $surgery->patient->phone }}</div>
        </div>
        @endif
        @if($surgery->doctor)
        <div class="detail-row">
            <div class="detail-label">Surgeon:</div>
            <div class="detail-value">Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</div>
        </div>
        @endif
        @if($surgery->receptionist)
        <div class="detail-row">
            <div class="detail-label">Created By:</div>
            <div class="detail-value">{{ $surgery->receptionist->name }} (Receptionist)</div>
        </div>
        @endif
        @if($surgery->operation_room)
        <div class="detail-row">
            <div class="detail-label">Operation Room:</div>
            <div class="detail-value">{{ $surgery->operation_room }}</div>
        </div>
        @endif
    </div>

    <!-- Surgery Details Table -->
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Surgery Type</th>
                <th>Description</th>
                <th class="right">Price</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $surgery->surgery_type ?? 'N/A' }}</td>
                <td>{{ $surgery->description ?? ($surgery->surgery_description ?? 'N/A') }}</td>
                <td class="right">₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="right"><strong>Subtotal:</strong></td>
                <td class="right"><strong>₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</strong></td>
            </tr>
            @if(($surgery->discount ?? 0) > 0)
            <tr>
                <td colspan="3" class="right"><strong>Discount:</strong></td>
                <td class="right"><strong>-₹{{ number_format($surgery->discount ?? 0, 2) }}</strong></td>
            </tr>
            @endif
            <tr>
                <td colspan="3" class="right"><strong>Total Amount:</strong></td>
                <td class="right"><strong>₹{{ number_format($surgery->final_amount ?? (($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0)), 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- Payment Summary -->
    @php
        $userRole = auth()->user()->role ?? null;
        $allowedRoles = ['Receptionist', 'Accountant', 'Admin', 'admin'];
        $showPaymentSummary = in_array($userRole, $allowedRoles);
    @endphp
    
    @if($showPaymentSummary)
    @php
        $finalAmount = $surgery->final_amount ?? (($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0));
        $amountPaid = $surgery->amount_paid ?? 0;
        $remainingBalance = max(0, $finalAmount - $amountPaid);
    @endphp
    <div class="amount-summary">
        <div class="amount-row">
            <div class="amount-label">Total Amount:</div>
            <div class="amount-value">₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</div>
        </div>
        @if(($surgery->discount ?? 0) > 0)
        <div class="amount-row">
            <div class="amount-label">Discount:</div>
            <div class="amount-value">-₹{{ number_format($surgery->discount ?? 0, 2) }}</div>
        </div>
        @endif
        <div class="amount-row">
            <div class="amount-label">Amount After Discount:</div>
            <div class="amount-value">₹{{ number_format($finalAmount, 2) }}</div>
        </div>
        <div class="amount-row">
            <div class="amount-label">Amount Paid:</div>
            <div class="amount-value" style="color: #059669;">₹{{ number_format($amountPaid, 2) }}</div>
        </div>
        @if($remainingBalance > 0.01)
        <div class="amount-row">
            <div class="amount-label">Balance Due:</div>
            <div class="amount-value" style="color: #dc2626;">₹{{ number_format($remainingBalance, 2) }}</div>
        </div>
        @endif
        @if($surgery->payment_method)
        <div class="amount-row">
            <div class="amount-label">Payment Method:</div>
            <div class="amount-value">{{ ucfirst(str_replace('_', ' ', $surgery->payment_method)) }}</div>
        </div>
        @endif
    </div>
    @endif

    @if($surgery->notes)
    <div class="payment-info">
        <h3>Notes</h3>
        <p>{{ $surgery->notes }}</p>
    </div>
    @endif

    <!-- Payment Status Note -->
    @if($showPaymentSummary)
    @php
        $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
    @endphp
    @if($paymentStatus === 'paid')
    <div class="payment-info" style="background-color: #d1fae5; border-left: 4px solid #059669;">
        <h3 style="color: #065f46;">✅ Payment Complete</h3>
        <p style="color: #065f46;">Full payment has been received. Surgery is cleared for scheduling.</p>
    </div>
    @elseif($paymentStatus === 'partially_paid')
    <div class="payment-info" style="background-color: #fef3c7; border-left: 4px solid #f59e0b;">
        <h3 style="color: #92400e;">⚠️ Partial Payment Received</h3>
        <p style="color: #92400e;">A partial payment of ₹{{ number_format($amountPaid, 2) }} has been received. Remaining balance of ₹{{ number_format($remainingBalance, 2) }} is due before surgery.</p>
    </div>
    @else
    <div class="payment-info" style="background-color: #fee2e2; border-left: 4px solid #dc2626;">
        <h3 style="color: #991b1b;">❌ Payment Pending</h3>
        <p style="color: #991b1b;">Payment has not been received. Please collect payment of ₹{{ number_format($finalAmount, 2) }} before confirming surgery.</p>
    </div>
    @endif
    @endif

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>Invoice Generated on {{ now()->format('M d, Y H:i:s') }}</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
        @if($surgery->paymentReceivedBy)
        <p>Processed by: {{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}</p>
        @endif
    </div>
    </div>
</body>
</html>

